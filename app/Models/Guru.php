<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    protected $fillable = [
        'gelar_depan',
        'nama',
        'gelar_belakang',
        'nik',
        'no_kk',
        'jk',
        'agama',
        'tempat_lahir',
        'tgl_lahir',
        'nama_ibu',
        'status_nikah',
        'hp',
        'email',
        'alamat',
        'pegid',
        'npk',
        'nuptk',
        'nip',
        'status_pegawai',
        'jenis_ptk',
        'golongan',
        'tmt_awal',
        'tmt_madrasah',
        'inpassing',
        'status_aktif',
        'no_sk',
        'pendidikan',
        'prodi',
        'kampus',
        'tahun_lulus',
        'status_sertifikasi',
        'nrg',
        'no_serdik',
        'mapel_sertifikasi',
        'tahun_sertifikasi',
        'satminkal',
        'mapel_utama',
        'jtm',
        'tugas_tambahan',
        'rekening',
        'npwp',
    ];

    protected $appends = ['nama_lengkap_gelar'];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date:Y-m-d',
            'tmt_awal' => 'date:Y-m-d',
            'tmt_madrasah' => 'date:Y-m-d',
            'jtm' => 'integer',
        ];
    }

    public function getNamaLengkapGelarAttribute(): string
    {
        $depan = trim((string) $this->gelar_depan);
        $nama = trim((string) $this->nama);
        $belakang = trim((string) $this->gelar_belakang);

        return ($depan !== '' ? $depan . ' ' : '')
            . $nama
            . ($belakang !== '' ? ', ' . $belakang : '');
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'wali_guru_id');
    }
}