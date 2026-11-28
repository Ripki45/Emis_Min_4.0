<?php

namespace Database\Seeders;

use App\Models\MasterSchool;
use App\Models\PmbRegistrationType;
use App\Models\PmbSetting;
use Illuminate\Database\Seeder;

class PmbSeeder extends Seeder
{
    public function run(): void
    {
        PmbSetting::current();

        $types = [
            [
                'kode' => 'BARU',
                'nama' => 'Murid Baru',
                'emis_mapping' => 'Siswa Baru',
                'deskripsi' => 'Calon peserta didik baru kelas 1 lulusan RA / TK / PAUD atau sederajat.',
                'is_active' => true,
            ],
            [
                'kode' => 'PINDAHAN',
                'nama' => 'Pindahan (Mutasi Masuk)',
                'emis_mapping' => 'Pindahan',
                'deskripsi' => 'Calon peserta didik pindahan dari MI atau SD lain.',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            PmbRegistrationType::updateOrCreate(
                ['kode' => $type['kode']],
                $type
            );
        }

        $schools = [
            [
                'nama_sekolah' => 'RA AL-HUDA MAPARAH',
                'npsn' => '69738001',
                'jenjang' => 'RA',
                'desa' => 'Maparah',
                'kecamatan' => 'Panjalu',
                'is_active' => true,
            ],
            [
                'nama_sekolah' => 'KB SABIILUN NAJAH',
                'npsn' => '70000765',
                'jenjang' => 'PAUD',
                'desa' => 'Maparah',
                'kecamatan' => 'Panjalu',
                'is_active' => true,
            ],
            [
                'nama_sekolah' => 'TK PGRI PANJALU',
                'npsn' => '20263001',
                'jenjang' => 'TK',
                'desa' => 'Panjalu',
                'kecamatan' => 'Panjalu',
                'is_active' => true,
            ],
        ];

        foreach ($schools as $school) {
            MasterSchool::updateOrCreate(
                ['npsn' => $school['npsn']],
                $school
            );
        }
    }
}