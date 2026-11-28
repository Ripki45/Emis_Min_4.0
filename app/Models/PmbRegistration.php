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

    protected $appends = ['foto_url'];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date:Y-m-d',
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

    /**
     * Generator Nomor Pendaftaran otomatis: PMB26-0001
     */
    public static function generateRegistrationNumber(?string $tahunPelajaran = null): string
    {
        $yearPrefix = substr(preg_replace('/\D/', '', (string) ($tahunPelajaran ?? now()->format('Y'))) ?: now()->format('Y'), 2, 2);
        $prefix = "PMB{$yearPrefix}-";

        $lastNumber = self::query()
            ->where('no_pendaftaran', 'like', "{$prefix}%")
            ->orderByDesc('no_pendaftaran')
            ->value('no_pendaftaran');

        $nextSeq = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Opsi A: Password default Orang Tua = NISN (jika 10 digit) atau Tanggal Lahir (DDMMYYYY).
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
                'label' => 'NISN 10 Digit',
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