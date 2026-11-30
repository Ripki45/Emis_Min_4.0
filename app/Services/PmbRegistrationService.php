<?php

namespace App\Services;

use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\PmbSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PmbRegistrationService
{
    /**
     * Buat data pendaftar baru sekaligus otomatis membuat akun login Orang Tua/Wali.
     *
     * @param  array<string, mixed>  $data
     * @return array{registration: PmbRegistration, parent_user: User, plain_password: string, password_label: string}
     */
    public function createWithParentAccount(array $data, ?int $createdByUserId = null): array
    {
        $setting = PmbSetting::current();

        return DB::transaction(function () use ($data, $createdByUserId, $setting) {
            $noPendaftaran = PmbRegistration::generateRegistrationNumber($setting->tahun_pelajaran);
            $nisn = preg_replace('/\D/', '', (string) ($data['nisn'] ?? '')) ?? '';
            $nik = preg_replace('/\D/', '', (string) ($data['nik'] ?? '')) ?? '';
            $tglLahir = $data['tgl_lahir'] ?? null;

            $pwdInfo = PmbRegistration::resolveDefaultParentPassword(
                $nisn !== '' ? $nisn : null,
                $tglLahir
            );

            $school = ! empty($data['master_school_id'])
                ? MasterSchool::find($data['master_school_id'])
                : null;

            $namaSiswa = strtoupper(trim((string) $data['nama']));
            $syntheticEmail = strtolower($noPendaftaran) . '@ortu.min1ciamis.sch.id';

            $parentUser = User::create([
                'name' => 'Wali ' . $namaSiswa,
                'email' => ! empty($data['email_ortu']) ? strtolower(trim((string) $data['email_ortu'])) : $syntheticEmail,
                'username' => $noPendaftaran,
                'password' => Hash::make($pwdInfo['password']),
                'role' => User::ROLE_ORANG_TUA,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $registration = PmbRegistration::create([
                'no_pendaftaran' => $noPendaftaran,
                'tahun_pelajaran' => $setting->tahun_pelajaran,
                'master_school_id' => $school?->id,
                'pmb_registration_type_id' => $data['pmb_registration_type_id'] ?? null,
                'parent_user_id' => $parentUser->id,
                'created_by' => $createdByUserId ?? $parentUser->id,
                'status_pendaftaran' => 'Mendaftar',
                'default_password_source' => $pwdInfo['source'],
                'nisn' => strlen($nisn) === 10 ? $nisn : null,
                'nik' => $nik,
                'no_kk' => ! empty($data['no_kk']) ? substr(preg_replace('/\D/', '', (string) $data['no_kk']) ?? '', 0, 16) : null,
                'nama' => $namaSiswa,
                'tempat_lahir' => isset($data['tempat_lahir']) ? trim((string) $data['tempat_lahir']) : null,
                'tgl_lahir' => $tglLahir,
                'jk' => ($data['jk'] ?? 'L') === 'P' ? 'P' : 'L',
                'tingkat_tujuan' => (string) ($data['tingkat_tujuan'] ?? '1'),
                'asal_sekolah' => $school ? $school->nama_sekolah : (isset($data['asal_sekolah']) ? strtoupper(trim((string) $data['asal_sekolah'])) : null),
                'npsn_asal' => $school ? $school->npsn : ($data['npsn_asal'] ?? null),
                'alamat_jalan' => $data['alamat_jalan'] ?? null,
                'desa' => $data['desa'] ?? null,
                'kecamatan' => $data['kecamatan'] ?? null,
                'ayah_nama' => $data['ayah_nama'] ?? null,
                'ibu_nama' => $data['ibu_nama'] ?? null,
                'ortu_hp' => $data['ortu_hp'] ?? null,
            ]);

            return [
                'registration' => $registration,
                'parent_user' => $parentUser,
                'plain_password' => $pwdInfo['password'],
                'password_label' => $pwdInfo['label'],
            ];
        });
    }
}