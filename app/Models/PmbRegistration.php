<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PmbRegistration extends Model
{
    public const STATUSES = [
        'Mendaftar',
        'Diverifikasi',
        'Diterima',
        'Daftar Ulang',
        'Cadangan',
        'Ditolak',
        'Sudah Masuk EMIS',
    ];

    protected $guarded = ['id'];

    protected $appends = [
        'foto_url',
        'file_kk_url',
        'file_akta_url',
        'file_ijazah_ra_url',
        'file_kip_url',
        'file_pkh_url',
        'file_kks_url',
        'emis_completion_percent',
        'emis_missing_fields',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date:Y-m-d',
            'ayah_tgl_lahir' => 'date:Y-m-d',
            'ibu_tgl_lahir' => 'date:Y-m-d',
            'wali_tgl_lahir' => 'date:Y-m-d',
            'tgl_daftar_ulang' => 'datetime',
            'synced_to_emis_at' => 'datetime',
            'sudah_daftar_ulang' => 'boolean',
            'cek_berkas_fisik' => 'array',
            'anak_ke' => 'integer',
            'jml_saudara' => 'integer',
            'tb' => 'integer',
            'bb' => 'integer',
            'lingkar_kepala' => 'integer',
        ];
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::url($this->foto) : null;
    }

    public function getFileKkUrlAttribute(): ?string
    {
        return $this->file_kk ? Storage::url($this->file_kk) : null;
    }

    public function getFileAktaUrlAttribute(): ?string
    {
        return $this->file_akta ? Storage::url($this->file_akta) : null;
    }

    public function getFileIjazahRaUrlAttribute(): ?string
    {
        return $this->file_ijazah_ra ? Storage::url($this->file_ijazah_ra) : null;
    }

    public function getFileKipUrlAttribute(): ?string
    {
        return $this->file_kip ? Storage::url($this->file_kip) : null;
    }

    public function getFilePkhUrlAttribute(): ?string
    {
        return $this->file_pkh ? Storage::url($this->file_pkh) : null;
    }

    public function getFileKksUrlAttribute(): ?string
    {
        return $this->file_kks ? Storage::url($this->file_kks) : null;
    }

    /**
     * @return array<int, string>
     */
    public function getEmisMissingFieldsAttribute(): array
    {
        $missing = [];
        $checks = [
            'Pas Foto 3x4' => $this->foto,
            'No. Kartu Keluarga (16 digit)' => strlen((string) $this->no_kk) === 16 ? $this->no_kk : null,
            'Tempat & Tanggal Lahir' => ($this->tempat_lahir && $this->tgl_lahir) ? 'ok' : null,
            'Alamat Identitas Lengkap' => ($this->provinsi && $this->kabupaten && ($this->desa || $this->alamat_jalan)) ? 'ok' : null,
            'Asal Sekolah (RA/TK/PAUD)' => $this->asal_sekolah,
            'Jenis & Alamat Tempat Tinggal' => $this->tempat_tinggal,
            'Data Ayah (Nama & NIK)' => ($this->ayah_nama && (strlen((string) $this->ayah_nik) === 16 || $this->ayah_status !== 'Hidup')) ? 'ok' : null,
            'Data Ibu (Nama & NIK)' => ($this->ibu_nama && (strlen((string) $this->ibu_nik) === 16 || $this->ibu_status !== 'Hidup')) ? 'ok' : null,
            'No. WhatsApp Orang Tua' => $this->ortu_hp ?: ($this->ayah_hp ?: $this->ibu_hp),
            'Tinggi & Berat Badan' => ($this->tb && $this->bb) ? 'ok' : null,
        ];

        foreach ($checks as $label => $val) {
            if (blank($val)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function getEmisCompletionPercentAttribute(): int
    {
        $totalChecks = 10;
        $filled = $totalChecks - count($this->emis_missing_fields);

        return (int) round(($filled / $totalChecks) * 100);
    }

    public function masterSchool(): BelongsTo
    {
        return $this->belongsTo(MasterSchool::class, 'master_school_id');
    }

    public function registrationType(): BelongsTo
    {
        return $this->belongsTo(PmbRegistrationType::class, 'pmb_registration_type_id');
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetRombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'target_rombel_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public static function generateRegistrationNumber(?string $tahunPelajaran = null): string
    {
        $yearPrefix = substr(
            preg_replace('/\D/', '', (string) ($tahunPelajaran ?? now()->format('Y'))) ?: now()->format('Y'),
            2,
            2
        );
        $prefix = "PMB{$yearPrefix}-";

        $lastNumber = self::query()
            ->where('no_pendaftaran', 'like', "{$prefix}%")
            ->orderByDesc('no_pendaftaran')
            ->lockForUpdate()
            ->value('no_pendaftaran');

        $nextSeq = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Opsi A: Password default Orang Tua = NISN (10 digit) atau Tanggal Lahir (DDMMYYYY).
     *
     * @return array{password: string, source: string, label: string}
     */
    public static function resolveDefaultParentPassword(?string $nisn, ?string $tglLahir): array
    {
        $cleanNisn = preg_replace('/\D/', '', (string) $nisn) ?? '';
        if (strlen($cleanNisn) === 10) {
            return [
                'password' => $cleanNisn,
                'source' => 'nisn',
                'label' => 'NISN (10 Digit)',
            ];
        }

        if ($tglLahir && ($ts = strtotime($tglLahir))) {
            return [
                'password' => date('dmY', $ts),
                'source' => 'tgl_lahir',
                'label' => 'Tanggal Lahir (DDMMYYYY)',
            ];
        }

        return [
            'password' => 'min1ciamis',
            'source' => 'fallback',
            'label' => 'Default (min1ciamis)',
        ];
    }
}