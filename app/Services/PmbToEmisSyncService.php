<?php

namespace App\Services;

use App\Models\PmbRegistration;
use App\Models\Rombel;
use App\Models\Student;
use App\Services\ActivityNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PmbToEmisSyncService
{
    /**
     * Sinkronisasi massal calon siswa (yang sudah Daftar Ulang & punya Rombel) ke tabel `students` EMIS.
     *
     * @param  array<int, int>  $registrationIds
     * @return array{synced: int, skipped: int, reasons: array<int, string>}
     */
    public function syncMany(array $registrationIds): array
    {
        $registrations = PmbRegistration::query()
            ->with(['registrationType', 'targetRombel', 'masterSchool'])
            ->whereIn('id', $registrationIds)
            ->orderBy('nama')
            ->get();

        $synced = 0;
        $skipped = 0;
        $reasons = [];

        $hasFotoColumn = Schema::hasColumn('students', 'foto');

        foreach ($registrations as $reg) {
            if ($reg->status_pendaftaran === 'Sudah Masuk EMIS' || $reg->student_id !== null) {
                $skipped++;
                $reasons[] = "{$reg->nama}: sudah tersinkron ke EMIS sebelumnya.";
                continue;
            }

            if (! $reg->sudah_daftar_ulang && $reg->status_pendaftaran !== 'Daftar Ulang') {
                $skipped++;
                $reasons[] = "{$reg->nama}: belum berstatus Daftar Ulang (berkas fisik belum diverifikasi).";
                continue;
            }

            $rombel = $reg->targetRombel;
            if (! $rombel instanceof Rombel) {
                $skipped++;
                $reasons[] = "{$reg->nama}: belum dipetakan ke Rombel tujuan pada menu Sorting Perkelas.";
                continue;
            }

            $nik = $this->digits($reg->nik, 16);
            if (strlen($nik) !== 16) {
                $skipped++;
                $reasons[] = "{$reg->nama}: NIK tidak valid (harus 16 digit).";
                continue;
            }

            if (Student::where('nik', $nik)->exists()) {
                $skipped++;
                $reasons[] = "{$reg->nama}: NIK {$nik} sudah ada di Buku Induk EMIS.";
                continue;
            }

            $nisn = $this->resolveSafeNisn($reg);

            $ayahStatus = $reg->ayah_status === 'Hidup' ? 'Masih Hidup' : ($reg->ayah_status === 'Meninggal' ? 'Sudah Meninggal' : ($reg->ayah_status ?: 'Masih Hidup'));
            $ibuStatus = $reg->ibu_status === 'Hidup' ? 'Masih Hidup' : ($reg->ibu_status === 'Meninggal' ? 'Sudah Meninggal' : ($reg->ibu_status ?: 'Masih Hidup'));
            $alamatGabung = trim(implode(' ', array_filter([$reg->dusun, $reg->alamat_jalan])));

            $payload = [
                'nis_lokal' => $this->cut($reg->nis_lokal, 30),
                'nisn' => $nisn,
                'nik' => $nik,
                'no_kk' => $this->nullableDigits($reg->no_kk, 16),
                'nama' => mb_substr(strtoupper(trim((string) $reg->nama)), 0, 255),
                'tempat_lahir' => $this->cut($reg->tempat_lahir, 100),
                'tgl_lahir' => $reg->tgl_lahir?->format('Y-m-d'),
                'jk' => $reg->jk === 'P' ? 'P' : 'L',
                'agama' => $this->cut($reg->agama ?: 'Islam', 30),
                'kewarganegaraan' => $this->cut($reg->kewarganegaraan ?: 'WNI', 10),
                'asal_negara' => $reg->kewarganegaraan === 'WNA' ? $this->cut($reg->asal_negara, 80) : null,
                'anak_ke' => min(99, max(1, (int) ($reg->anak_ke ?? 1))),
                'jml_saudara' => min(99, max(0, (int) ($reg->jml_saudara ?? 0))),
                'hp_siswa' => $this->cut($reg->hp_siswa, 30),
                'hobi' => $this->cut($reg->hobi, 255),
                'cita_cita' => $this->cut($reg->cita_cita, 255),
                'rombel_id' => $rombel->id,
                'tingkat' => (string) $rombel->tingkat,
                'rombel' => mb_substr((string) $rombel->kode, 0, 20),
                'rombel_masuk' => mb_substr((string) $rombel->kode, 0, 20),
                'status_siswa' => 'Aktif',
                'tgl_masuk' => $reg->tgl_daftar_ulang?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'jenis_pendaftaran' => $this->cut($reg->registrationType?->emis_mapping ?: 'Siswa Baru', 30),
                'master_school_id' => $reg->master_school_id,
                'asal_sekolah' => $this->cut($reg->asal_sekolah ?: $reg->masterSchool?->nama_sekolah, 255),
                'npsn_asal' => $this->cut($reg->npsn_asal ?: $reg->masterSchool?->npsn, 20),
                'no_ijazah_asal' => $this->cut($reg->no_ijazah_asal, 60),
                'no_un_sebelumnya' => $this->cut($reg->no_akta_lahir, 60),
                'tempat_tinggal' => $this->cut($reg->tempat_tinggal ?: 'Bersama Orang Tua', 50),
                'nsp_pesantren' => $this->cut($reg->nsp_pesantren, 30),
                'nama_pondok' => $this->cut($reg->nama_tempat_tinggal, 255),
                'alamat_jalan' => $this->cut($reg->alamat_jalan ?: ($alamatGabung !== '' ? $alamatGabung : $reg->tinggal_alamat), 255),
                'rt' => $this->cut($reg->rt ?: $reg->tinggal_rt, 10),
                'rw' => $this->cut($reg->rw ?: $reg->tinggal_rw, 10),
                'dusun' => $this->cut($reg->dusun, 100),
                'desa' => $this->cut($reg->desa ?: $reg->tinggal_desa, 100),
                'kecamatan' => $this->cut($reg->kecamatan ?: $reg->tinggal_kecamatan, 100),
                'kabupaten' => $this->cut($reg->kabupaten ?: $reg->tinggal_kabupaten, 100),
                'provinsi' => $this->cut($reg->provinsi ?: $reg->tinggal_provinsi, 100),
                'tinggal_provinsi' => $this->cut($reg->tinggal_provinsi, 100),
                'tinggal_kabupaten' => $this->cut($reg->tinggal_kabupaten, 100),
                'tinggal_kecamatan' => $this->cut($reg->tinggal_kecamatan, 100),
                'tinggal_desa' => $this->cut($reg->tinggal_desa, 100),
                'tinggal_dusun' => $this->cut($reg->tinggal_dusun, 100),
                'tinggal_alamat' => $this->cut($reg->tinggal_alamat, 255),
                'tinggal_rt' => $this->cut($reg->tinggal_rt, 10),
                'tinggal_rw' => $this->cut($reg->tinggal_rw, 10),
                'kode_pos' => $this->cut($reg->kode_pos, 10),
                'jarak' => $this->cut($reg->jarak, 60),
                'transportasi' => $this->cut($reg->transportasi, 60),
                'waktu_tempuh' => $this->cut($reg->waktu_tempuh, 60),
                'ayah_nama' => $this->cut($reg->ayah_nama, 255),
                'ayah_hubungan' => $this->cut($reg->ayah_hubungan ?: 'Ayah Kandung', 30),
                'ayah_status' => $this->cut($ayahStatus, 30),
                'ayah_nik' => $this->nullableDigits($reg->ayah_nik, 16),
                'ayah_tempat_lahir' => $this->cut($reg->ayah_tempat_lahir, 100),
                'ayah_tgl_lahir' => $reg->ayah_tgl_lahir?->format('Y-m-d'),
                'ayah_ttl' => $this->cut($reg->ayah_ttl, 100),
                'ayah_pendidikan' => $this->cut($reg->ayah_pendidikan, 60),
                'ayah_pekerjaan' => $this->cut($reg->ayah_pekerjaan, 80),
                'ayah_penghasilan' => $this->cut($reg->ayah_penghasilan, 80),
                'ayah_hp' => $this->cut($reg->ayah_hp, 30),
                'ibu_nama' => $this->cut($reg->ibu_nama, 255),
                'ibu_hubungan' => $this->cut($reg->ibu_hubungan ?: 'Ibu Kandung', 30),
                'ibu_status' => $this->cut($ibuStatus, 30),
                'ibu_nik' => $this->nullableDigits($reg->ibu_nik, 16),
                'ibu_tempat_lahir' => $this->cut($reg->ibu_tempat_lahir, 100),
                'ibu_tgl_lahir' => $reg->ibu_tgl_lahir?->format('Y-m-d'),
                'ibu_ttl' => $this->cut($reg->ibu_ttl, 100),
                'ibu_pendidikan' => $this->cut($reg->ibu_pendidikan, 60),
                'ibu_pekerjaan' => $this->cut($reg->ibu_pekerjaan, 80),
                'ibu_penghasilan' => $this->cut($reg->ibu_penghasilan, 80),
                'ibu_hp' => $this->cut($reg->ibu_hp, 30),
                'ortu_hp' => $this->cut($reg->ortu_hp ?: ($reg->ayah_hp ?: $reg->ibu_hp), 30),
                'wali_nama' => $this->cut($reg->wali_nama, 255),
                'wali_nik' => $this->nullableDigits($reg->wali_nik, 16),
                'wali_tempat_lahir' => $this->cut($reg->wali_tempat_lahir, 100),
                'wali_tgl_lahir' => $reg->wali_tgl_lahir?->format('Y-m-d'),
                'wali_pendidikan' => $this->cut($reg->wali_pendidikan, 60),
                'wali_pekerjaan' => $this->cut($reg->wali_pekerjaan, 80),
                'wali_penghasilan' => $this->cut($reg->wali_penghasilan, 80),
                'wali_hubungan' => $this->cut($reg->wali_hubungan, 50),
                'wali_hp' => $this->cut($reg->wali_hp, 30),
                'status_pip' => $reg->status_pip === 'Ya' ? 'Ya' : 'Tidak',
                'no_kip' => $this->cut($reg->no_kip, 50),
                'bank_pip' => $this->cut($reg->bank_pip, 80),
                'rek_pip' => $this->cut($reg->rek_pip, 80),
                'nama_rek_pip' => $this->cut($reg->nama_rek_pip, 255),
                'status_pkh' => $reg->status_pkh === 'Ya' ? 'Ya' : 'Tidak',
                'no_pkh' => $this->cut($reg->no_pkh, 50),
                'bank_pkh' => $this->cut($reg->bank_pkh, 80),
                'rek_pkh' => $this->cut($reg->rek_pkh, 80),
                'nama_rek_pkh' => $this->cut($reg->nama_rek_pkh, 255),
                'status_kks' => $reg->status_kks === 'Ya' ? 'Ya' : 'Tidak',
                'no_kks' => $this->cut($reg->no_kks, 50),
                'bank_kks' => $this->cut($reg->bank_kks, 80),
                'rek_kks' => $this->cut($reg->rek_kks, 80),
                'nama_rek_kks' => $this->cut($reg->nama_rek_kks, 255),
                'tb' => $reg->tb ? min(300, max(0, (int) $reg->tb)) : null,
                'bb' => $reg->bb ? min(300, max(0, (int) $reg->bb)) : null,
                'lingkar_kepala' => $reg->lingkar_kepala ? min(150, max(0, (int) $reg->lingkar_kepala)) : null,
                'gol_darah' => $this->cut($reg->gol_darah ?: 'Tidak Tahu', 15),
                'status_disabilitas' => $reg->status_disabilitas === 'Ya' ? 'Ya' : 'Tidak',
                'disabilitas' => $this->cut($reg->status_disabilitas === 'Ya' ? ($reg->disabilitas ?: 'Ada') : 'Tidak Ada', 60),
                'disabilitas_keterangan' => $reg->status_disabilitas === 'Ya' ? $this->cut($reg->disabilitas_keterangan, 255) : null,
                'keluar_dari_madrasah' => 'Masih Aktif',
            ];

            if ($hasFotoColumn) {
                $payload['foto'] = $reg->foto;
                foreach (['file_kk', 'file_ijazah_ra', 'file_akta', 'file_kip', 'file_pkh', 'file_kks'] as $docCol) {
                    if (Schema::hasColumn('students', $docCol)) {
                        $payload[$docCol] = $reg->{$docCol};
                    }
                }
            }

            try {
                DB::transaction(function () use ($reg, $payload) {
                    $student = Student::create($payload);

                    $reg->update([
                        'student_id' => $student->id,
                        'status_pendaftaran' => 'Sudah Masuk EMIS',
                        'sudah_daftar_ulang' => true,
                        'tgl_daftar_ulang' => $reg->tgl_daftar_ulang ?? now(),
                        'synced_to_emis_at' => now(),
                    ]);
                });

                $synced++;

                $notif = app(ActivityNotificationService::class);
                $notif->notifyUser(
                    $reg->parent_user_id,
                    'emis_sync',
                    'Resmi Terdaftar di Buku Induk EMIS',
                    "Selamat! Ananda {$reg->nama} telah masuk Kelas {$rombel->kode} pada Buku Induk EMIS Madrasah.",
                    '/pmb/orang-tua/dashboard',
                );
                $notif->notifySchoolAdmins(
                    $reg->master_school_id,
                    'emis_sync',
                    "Siswa Masuk EMIS: {$reg->nama}",
                    "{$reg->nama} ({$reg->no_pendaftaran}) telah ditempatkan di Kelas {$rombel->kode}.",
                    '/pmb/sekolah/dashboard',
                );
            } catch (Throwable $e) {
                $skipped++;
                Log::warning("Gagal sinkron PMB #{$reg->id} ({$reg->nama}) ke EMIS: " . $e->getMessage());
                $reasons[] = "{$reg->nama}: gagal disimpan ({$e->getMessage()}).";
            }
        }

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'reasons' => $reasons,
        ];
    }

    /**
     * Jika siswa baru belum memiliki NISN (10 digit), buat NISN sementara unik 10 digit
     * berawalan "00" agar aman dengan constraint NOT NULL / UNIQUE di tabel students.
     */
    private function resolveSafeNisn(PmbRegistration $reg): string
    {
        $clean = $this->digits($reg->nisn, 10);
        if (strlen($clean) === 10 && ! Student::where('nisn', $clean)->exists()) {
            return $clean;
        }

        // NISN sementara berbasis ID PMB (00 + 8 digit unik) yang bisa diperbarui operator setelah terbit dari VervalPD
        $base = '00' . str_pad((string) $reg->id, 8, '0', STR_PAD_LEFT);
        $candidate = $base;
        $counter = 1;

        while (Student::where('nisn', $candidate)->exists()) {
            $candidate = '00' . str_pad((string) (($reg->id * 10) + $counter), 8, '0', STR_PAD_LEFT);
            $counter++;
        }

        return $candidate;
    }

    private function cut(?string $value, int $maxLength): ?string
    {
        $str = trim((string) $value);

        return $str === '' ? null : mb_substr($str, 0, $maxLength);
    }

    private function digits(?string $value, int $maxLength): string
    {
        $d = preg_replace('/\D/', '', (string) $value) ?? '';

        return substr($d, 0, $maxLength);
    }

    private function nullableDigits(?string $value, int $maxLength): ?string
    {
        $d = $this->digits($value, $maxLength);

        return $d === '' ? null : $d;
    }
}