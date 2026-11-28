<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PmbSetting extends Model
{
    protected $fillable = [
        'tahun_pelajaran',
        'is_open',
        'judul_hero',
        'subjudul_hero',
        'tata_cara',
        'persyaratan',
        'kontak_nama',
        'kontak_wa',
        'kontak_email',
        'kontak_alamat',
        'popup_aktif',
        'popup_judul',
        'popup_isi',
        'popup_gambar',
    ];

    protected $appends = ['popup_gambar_url'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'popup_aktif' => 'boolean',
        ];
    }

    public function getPopupGambarUrlAttribute(): ?string
    {
        return $this->popup_gambar ? Storage::url($this->popup_gambar) : null;
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'tahun_pelajaran' => '2026/2027',
            'is_open' => true,
            'judul_hero' => 'Penerimaan Murid Baru Madrasah (PPMBM)',
            'subjudul_hero' => 'MIN 1 Ciamis membuka pendaftaran peserta didik baru dan pindahan secara online terintegrasi EMIS 4.0.',
            'tata_cara' => "1. Pendaftaran dapat dilakukan oleh Operator RA/TK/PAUD mitra atau langsung oleh Orang Tua/Wali.\n2. Isi biodata calon peserta didik dengan NIK 16 digit yang valid.\n3. Simpan Nomor Pendaftaran & Password Awal untuk melengkapi berkas.\n4. Datang ke MIN 1 Ciamis saat jadwal Daftar Ulang dengan membawa berkas fisik.",
            'persyaratan' => "- Fotokopi Kartu Keluarga (KK) 2 lembar\n- Fotokopi Akta Kelahiran 2 lembar\n- Fotokopi Ijazah / SKL RA / TK / PAUD\n- Pas Foto 3x4 latar merah 4 lembar\n- Fotokopi Kartu PIP/PKH/KKS (jika memiliki)",
            'kontak_nama' => 'Panitia PMB MIN 1 Ciamis',
            'kontak_wa' => '081234567890',
            'kontak_alamat' => 'Desa Maparah, Kecamatan Panjalu, Kabupaten Ciamis, Jawa Barat',
            'popup_aktif' => false,
        ]);
    }
}