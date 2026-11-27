<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MadrasahProfile extends Model
{
    protected $fillable = [
        'nama_madrasah',
        'tahun_pelajaran',
        'nsm',
        'npsn',
        'kemenag_kab',
        'alamat',
        'tempat_surat',
        'website',
        'email',
        'kepala_nama',
        'kepala_nip',
        'operator_nama',
        'operator_hp',
        'logo_kiri',
        'logo_kanan',
    ];

    protected $appends = [
        'logo_kiri_url',
        'logo_kanan_url',
    ];

    public function getLogoKiriUrlAttribute(): ?string
    {
        return $this->logo_kiri ? Storage::url($this->logo_kiri) : null;
    }

    public function getLogoKananUrlAttribute(): ?string
    {
        return $this->logo_kanan ? Storage::url($this->logo_kanan) : null;
    }

    /**
     * Data default MIN 1 Ciamis untuk inisialisasi & reset.
     *
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'nama_madrasah' => 'MADRASAH IBTIDAIYAH NEGERI 1 CIAMIS',
            'tahun_pelajaran' => '2026/2027 - Ganjil',
            'nsm' => '111132070001',
            'npsn' => '60708447',
            'kemenag_kab' => 'KANTOR KEMENTERIAN AGAMA KABUPATEN CIAMIS',
            'alamat' => 'Jl. Raya Panjalu - Kawali Dusun Sukamaju Desa Maparah Kec. Panjalu Kab. Ciamis',
            'tempat_surat' => 'Ciamis',
            'website' => 'www.min1ciamis.sch.id',
            'email' => 'min1ciamis@kemenag.go.id',
            'kepala_nama' => 'H. Dede Hidayat, S.Ag., M.Pd.I.',
            'kepala_nip' => '197204151998031003',
            'operator_nama' => 'Operator EMIS MIN 1 Ciamis',
            'operator_hp' => '081234567890',
            'logo_kiri' => null,
            'logo_kanan' => null,
        ];
    }

    public static function current(): self
    {
        return self::first() ?? self::create(self::defaultAttributes());
    }
}