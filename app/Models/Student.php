<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    protected $fillable = [
        'foto',
        'nis_lokal',
        'nisn',
        'nik',
        'no_kk',
        'nama',
        'tempat_lahir',
        'tgl_lahir',
        'jk',
        'agama',
        'kewarganegaraan',
        'anak_ke',
        'jml_saudara',
        'hp_siswa',
        'hobi',
        'cita_cita',
        'rombel_id',
        'tingkat',
        'rombel',
        'rombel_masuk',
        'status_siswa',
        'tgl_masuk',
        'jenis_pendaftaran',
        'asal_sekolah',
        'npsn_asal',
        'no_ijazah_asal',
        'no_un_sebelumnya',
        'tempat_tinggal',
        'nsp_pesantren',
        'nama_pondok',
        'alamat_jalan',
        'rt',
        'rw',
        'desa',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'kode_pos',
        'jarak',
        'transportasi',
        'waktu_tempuh',
        'ayah_nama',
        'ayah_status',
        'ayah_nik',
        'ayah_ttl',
        'ayah_pendidikan',
        'ayah_pekerjaan',
        'ayah_penghasilan',
        'ibu_nama',
        'ibu_status',
        'ibu_nik',
        'ibu_ttl',
        'ibu_pendidikan',
        'ibu_pekerjaan',
        'ibu_penghasilan',
        'ortu_hp',
        'wali_nama',
        'wali_nik',
        'wali_pekerjaan',
        'wali_penghasilan',
        'wali_hubungan',
        'wali_hp',
        'status_pip',
        'no_kip',
        'rek_pip',
        'nama_rek_pip',
        'status_pkh',
        'no_pkh',
        'status_kks',
        'no_kks',
        'tb',
        'bb',
        'lingkar_kepala',
        'gol_darah',
        'disabilitas',
        'keluar_dari_madrasah',
        'tgl_keluar',
        'no_seri_ijazah_madrasah',
        'sekolah_tujuan',
        'keterangan_keluar',
    ];

    protected $appends = [
        'foto_url',
        'emis_valid',
        'emis_missing_fields',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date:Y-m-d',
            'tgl_masuk' => 'date:Y-m-d',
            'tgl_keluar' => 'date:Y-m-d',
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

    /**
     * @return array<int, string>
     */
    public function getEmisMissingFieldsAttribute(): array
    {
        return $this->emisMissingFields();
    }

    public function getEmisValidAttribute(): bool
    {
        return $this->isEmisValid();
    }

    public function rombelRef(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombel_id');
    }

    public function rdmScores(): HasMany
    {
        return $this->hasMany(RdmScore::class);
    }

    /**
     * @param  Builder<Student>  $query
     */
    public function scopeEmisValid(Builder $query): void
    {
        $query->whereNotNull('nama')->where('nama', '!=', '')
            ->whereRaw('LENGTH(nisn) = 10')
            ->whereRaw('LENGTH(nik) = 16')
            ->whereNotNull('tempat_lahir')->where('tempat_lahir', '!=', '')
            ->whereNotNull('tgl_lahir')
            ->whereNotNull('ibu_nama')->where('ibu_nama', '!=', '')
            ->where(function (Builder $q) {
                $q->where(fn (Builder $s) => $s->whereNotNull('alamat_jalan')->where('alamat_jalan', '!=', ''))
                    ->orWhere(fn (Builder $s) => $s->whereNotNull('desa')->where('desa', '!=', ''));
            });
    }

    /**
     * @param  Builder<Student>  $query
     */
    public function scopeEmisIncomplete(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereNull('nama')->orWhere('nama', '')
                ->orWhereNull('nisn')->orWhereRaw('LENGTH(nisn) != 10')
                ->orWhereNull('nik')->orWhereRaw('LENGTH(nik) != 16')
                ->orWhereNull('tempat_lahir')->orWhere('tempat_lahir', '')
                ->orWhereNull('tgl_lahir')
                ->orWhereNull('ibu_nama')->orWhere('ibu_nama', '')
                ->orWhere(function (Builder $addr) {
                    $addr->where(fn (Builder $a) => $a->whereNull('alamat_jalan')->orWhere('alamat_jalan', ''))
                        ->where(fn (Builder $b) => $b->whereNull('desa')->orWhere('desa', ''));
                });
        });
    }

    /**
     * @return array<int, string>
     */
    public function emisMissingFields(): array
    {
        $missing = [];

        if (blank($this->nama)) {
            $missing[] = 'Nama';
        }
        if (strlen((string) $this->nisn) !== 10) {
            $missing[] = 'NISN (10 digit)';
        }
        if (strlen((string) $this->nik) !== 16) {
            $missing[] = 'NIK (16 digit)';
        }
        if (blank($this->tempat_lahir) || blank($this->tgl_lahir)) {
            $missing[] = 'TTL';
        }
        if (blank($this->ibu_nama)) {
            $missing[] = 'Nama Ibu';
        }
        if (blank($this->alamat_jalan) && blank($this->desa)) {
            $missing[] = 'Alamat';
        }

        return $missing;
    }

    public function isEmisValid(): bool
    {
        return count($this->emisMissingFields()) === 0;
    }

    public static function maskLast10Digits(?string $value): string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return '-';
        }
        if (strlen($clean) <= 10) {
            return str_repeat('X', strlen($clean));
        }

        return substr($clean, 0, -10) . 'XXXXXXXXXX';
    }
}