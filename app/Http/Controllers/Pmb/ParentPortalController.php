<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\PmbRegistrationType;
use App\Models\PmbSetting;
use App\Services\ActivityNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ParentPortalController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $registration = $this->findUserRegistration($request);

        return Inertia::render('pmb/Parent/Dashboard', [
            'profile' => MadrasahProfile::current(),
            'setting' => PmbSetting::current(),
            'registration' => $registration,
            'newAccountNotice' => $request->session()->get('pmb_new_account'),
        ]);
    }

    public function form(Request $request): Response
    {
        $registration = $this->findUserRegistration($request);

        return Inertia::render('pmb/Parent/Form', [
            'profile' => MadrasahProfile::current(),
            'setting' => PmbSetting::current(),
            'registration' => $registration,
            'schools' => MasterSchool::where('is_active', true)
                ->orderBy('nama_sekolah')
                ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping', 'deskripsi']),
            'initialStep' => max(1, min(6, (int) $request->integer('step', 1))),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $registration = PmbRegistration::where('parent_user_id', $user->id)->firstOrFail();

        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS') {
            return back()->withErrors([
                'locked' => 'Data sudah resmi masuk ke Buku Induk EMIS dan dikunci. Hubungi operator madrasah untuk perubahan.',
            ]);
        }

        $ayahHidup = in_array($request->input('ayah_status'), ['Hidup', 'Masih Hidup'], true);
        $ibuHidup = in_array($request->input('ibu_status'), ['Hidup', 'Masih Hidup'], true);
        $tinggalWali = $request->input('tempat_tinggal') === 'Bersama Wali';
        $butuhNamaTempat = in_array($request->input('tempat_tinggal'), ['Pondok Pesantren', 'Kos/Asrama', 'Panti Asuhan'], true);

        $data = $request->validate([
            // Step 1: Foto & Berkas (opsional kecuali foto jika sudah ada)
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'file_kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_ijazah_ra' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_akta' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_kip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_pkh' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_kks' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],

            // Step 2: Identitas Calon Siswa
            'nama' => ['required', 'string', 'max:255'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('pmb_registrations', 'nik')->ignore($registration->id),
                'unique:students,nik',
            ],
            'no_kk' => ['required', 'digits:16'],
            'nisn' => ['nullable', 'digits:10'],
            'nis_lokal' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['required', 'string', 'max:30'],
            'kewarganegaraan' => ['required', Rule::in(['WNI', 'WNA'])],
            'asal_negara' => ['required_if:kewarganegaraan,WNA', 'nullable', 'string', 'max:80'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:100'],
            'dusun' => ['nullable', 'string', 'max:100'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:30'],
            'jml_saudara' => ['nullable', 'integer', 'min:0', 'max:30'],
            'cita_cita' => ['nullable', 'string', 'max:255'],
            'hobi' => ['nullable', 'string', 'max:255'],

            // Step 3: Jenis Pendaftaran & Asal Sekolah
            'pmb_registration_type_id' => ['required', 'integer', 'exists:pmb_registration_types,id'],
            'tingkat_tujuan' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'master_school_id' => ['nullable', 'integer', 'exists:master_schools,id'],
            'asal_sekolah' => ['required_without:master_school_id', 'nullable', 'string', 'max:255'],
            'no_ijazah_asal' => ['nullable', 'string', 'max:60'],
            'no_akta_lahir' => ['nullable', 'string', 'max:60'],

            // Step 4: Alamat & Pesantren
            'tempat_tinggal' => ['required', 'string', 'max:50'],
            'nama_tempat_tinggal' => [Rule::requiredIf($butuhNamaTempat), 'nullable', 'string', 'max:255'],
            'nsp_pesantren' => ['nullable', 'string', 'max:30'],
            'tinggal_provinsi' => ['nullable', 'string', 'max:100'],
            'tinggal_kabupaten' => ['nullable', 'string', 'max:100'],
            'tinggal_kecamatan' => ['nullable', 'string', 'max:100'],
            'tinggal_desa' => ['nullable', 'string', 'max:100'],
            'tinggal_dusun' => ['nullable', 'string', 'max:100'],
            'tinggal_alamat' => ['nullable', 'string', 'max:255'],
            'tinggal_rt' => ['nullable', 'string', 'max:10'],
            'tinggal_rw' => ['nullable', 'string', 'max:10'],

            // Step 5: Data Orang Tua & Wali
            'ayah_hubungan' => ['required', Rule::in(['Ayah Kandung', 'Ayah Tiri'])],
            'ayah_nama' => ['required', 'string', 'max:255'],
            'ayah_status' => ['required', Rule::in(['Hidup', 'Meninggal', 'Tidak Diketahui'])],
            'ayah_nik' => [Rule::requiredIf($ayahHidup), 'nullable', 'digits:16'],
            'ayah_tempat_lahir' => [Rule::requiredIf($ayahHidup), 'nullable', 'string', 'max:100'],
            'ayah_tgl_lahir' => [Rule::requiredIf($ayahHidup), 'nullable', 'date'],
            'ayah_pendidikan' => [Rule::requiredIf($ayahHidup), 'nullable', 'string', 'max:60'],
            'ayah_pekerjaan' => [Rule::requiredIf($ayahHidup), 'nullable', 'string', 'max:80'],
            'ayah_penghasilan' => [Rule::requiredIf($ayahHidup), 'nullable', 'string', 'max:80'],
            'ayah_hp' => ['nullable', 'string', 'max:30'],

            'ibu_hubungan' => ['required', Rule::in(['Ibu Kandung', 'Ibu Tiri'])],
            'ibu_nama' => ['required', 'string', 'max:255'],
            'ibu_status' => ['required', Rule::in(['Hidup', 'Meninggal', 'Tidak Diketahui'])],
            'ibu_nik' => [Rule::requiredIf($ibuHidup), 'nullable', 'digits:16'],
            'ibu_tempat_lahir' => [Rule::requiredIf($ibuHidup), 'nullable', 'string', 'max:100'],
            'ibu_tgl_lahir' => [Rule::requiredIf($ibuHidup), 'nullable', 'date'],
            'ibu_pendidikan' => [Rule::requiredIf($ibuHidup), 'nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => [Rule::requiredIf($ibuHidup), 'nullable', 'string', 'max:80'],
            'ibu_penghasilan' => [Rule::requiredIf($ibuHidup), 'nullable', 'string', 'max:80'],
            'ibu_hp' => ['nullable', 'string', 'max:30'],

            'wali_nama' => [Rule::requiredIf($tinggalWali), 'nullable', 'string', 'max:255'],
            'wali_nik' => [Rule::requiredIf($tinggalWali), 'nullable', 'digits:16'],
            'wali_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'wali_tgl_lahir' => ['nullable', 'date'],
            'wali_pendidikan' => ['nullable', 'string', 'max:60'],
            'wali_pekerjaan' => [Rule::requiredIf($tinggalWali), 'nullable', 'string', 'max:80'],
            'wali_penghasilan' => [Rule::requiredIf($tinggalWali), 'nullable', 'string', 'max:80'],
            'wali_hp' => ['nullable', 'string', 'max:30'],

            // Step 6: Bantuan Sosial & Kesehatan
            'status_pip' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_kip' => ['required_if:status_pip,Ya', 'nullable', 'string', 'max:50'],
            'bank_pip' => ['required_if:status_pip,Ya', 'nullable', 'string', 'max:80'],
            'rek_pip' => ['required_if:status_pip,Ya', 'nullable', 'string', 'max:80'],
            'nama_rek_pip' => ['required_if:status_pip,Ya', 'nullable', 'string', 'max:255'],

            'status_pkh' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_pkh' => ['required_if:status_pkh,Ya', 'nullable', 'string', 'max:50'],
            'bank_pkh' => ['required_if:status_pkh,Ya', 'nullable', 'string', 'max:80'],
            'rek_pkh' => ['required_if:status_pkh,Ya', 'nullable', 'string', 'max:80'],
            'nama_rek_pkh' => ['required_if:status_pkh,Ya', 'nullable', 'string', 'max:255'],

            'status_kks' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_kks' => ['required_if:status_kks,Ya', 'nullable', 'string', 'max:50'],
            'bank_kks' => ['required_if:status_kks,Ya', 'nullable', 'string', 'max:80'],
            'rek_kks' => ['required_if:status_kks,Ya', 'nullable', 'string', 'max:80'],
            'nama_rek_kks' => ['required_if:status_kks,Ya', 'nullable', 'string', 'max:255'],

            'tb' => ['nullable', 'integer', 'min:0', 'max:250'],
            'bb' => ['nullable', 'integer', 'min:0', 'max:200'],
            'lingkar_kepala' => ['nullable', 'integer', 'min:0', 'max:100'],
            'gol_darah' => ['nullable', 'string', 'max:15'],
            'status_disabilitas' => ['required', Rule::in(['Ya', 'Tidak'])],
            'disabilitas' => ['required_if:status_disabilitas,Ya', 'nullable', 'string', 'max:60'],
            'disabilitas_keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'no_kk.required' => 'Nomor Kartu Keluarga wajib diisi (Step 2).',
            'no_kk.digits' => 'Nomor Kartu Keluarga harus tepat 16 digit (Step 2).',
            'asal_negara.required_if' => 'Asal Negara wajib diisi untuk WNA (Step 2).',
            'asal_sekolah.required_without' => 'Pilih Sekolah Asal atau ketik manual nama sekolah (Step 3).',
            'nama_tempat_tinggal.required' => 'Nama Pondok Pesantren / Kos / Panti Asuhan wajib diisi (Step 4).',
            'ayah_nik.required' => 'NIK Ayah wajib diisi 16 digit jika status Ayah Hidup (Step 5).',
            'ibu_nik.required' => 'NIK Ibu wajib diisi 16 digit jika status Ibu Hidup (Step 5).',
            'wali_nama.required' => 'Data Wali wajib diisi karena jenis tempat tinggal Bersama Wali (Step 5).',
            'no_kip.required_if' => 'Nomor KIP wajib diisi jika penerima PIP = Ya (Step 6).',
            'no_pkh.required_if' => 'Nomor PKH wajib diisi jika penerima PKH = Ya (Step 6).',
            'no_kks.required_if' => 'Nomor KKS wajib diisi jika penerima KKS = Ya (Step 6).',
            'disabilitas.required_if' => 'Pilih atau ketik jenis kebutuhan khusus / disabilitas (Step 6).',
        ]);

        $payload = collect($data)
            ->except(['foto', 'file_kk', 'file_akta', 'file_ijazah_ra', 'file_kip', 'file_pkh', 'file_kks'])
            ->all();

        $payload['nama'] = strtoupper(trim($payload['nama']));
        if ($payload['kewarganegaraan'] !== 'WNA') {
            $payload['asal_negara'] = null;
        }

        // Sinkronisasi jenis pendaftaran & tingkat tujuan
        $regType = PmbRegistrationType::find($payload['pmb_registration_type_id']);
        if ($regType && $regType->emis_mapping !== 'Pindahan') {
            $payload['tingkat_tujuan'] = '1';
        }

        // Sinkronisasi sekolah asal
        if (! empty($payload['master_school_id'])) {
            $school = MasterSchool::find($payload['master_school_id']);
            if ($school) {
                $payload['asal_sekolah'] = $school->nama_sekolah;
                $payload['npsn_asal'] = $school->npsn;
            }
        } else {
            $payload['npsn_asal'] = null;
        }

        // Sinkronisasi TTL & HP Orang Tua agar siap 1-klik ke EMIS
        $payload['ayah_ttl'] = trim(implode(', ', array_filter([$payload['ayah_tempat_lahir'] ?? null, $payload['ayah_tgl_lahir'] ?? null]))) ?: null;
        $payload['ibu_ttl'] = trim(implode(', ', array_filter([$payload['ibu_tempat_lahir'] ?? null, $payload['ibu_tgl_lahir'] ?? null]))) ?: null;
        $payload['ortu_hp'] = $payload['ayah_hp'] ?: ($payload['ibu_hp'] ?: ($payload['wali_hp'] ?: $registration->ortu_hp));

        // Bersihkan kolom bantuan jika Tidak
        if ($payload['status_pip'] !== 'Ya') {
            $payload['no_kip'] = $payload['bank_pip'] = $payload['rek_pip'] = $payload['nama_rek_pip'] = null;
        }
        if ($payload['status_pkh'] !== 'Ya') {
            $payload['no_pkh'] = $payload['bank_pkh'] = $payload['rek_pkh'] = $payload['nama_rek_pkh'] = null;
        }
        if ($payload['status_kks'] !== 'Ya') {
            $payload['no_kks'] = $payload['bank_kks'] = $payload['rek_kks'] = $payload['nama_rek_kks'] = null;
        }
        if ($payload['status_disabilitas'] !== 'Ya') {
            $payload['disabilitas'] = 'Tidak Ada';
            $payload['disabilitas_keterangan'] = null;
        }

        // Proses upload seluruh berkas
        $fileFields = [
            'foto' => 'emis/students',
            'file_kk' => 'pmb/berkas',
            'file_ijazah_ra' => 'pmb/berkas',
            'file_akta' => 'pmb/berkas',
            'file_kip' => 'pmb/berkas',
            'file_pkh' => 'pmb/berkas',
            'file_kks' => 'pmb/berkas',
        ];

        foreach ($fileFields as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($registration->{$field}) {
                    Storage::disk('public')->delete($registration->{$field});
                }
                $payload[$field] = $request->file($field)->store($dir, 'public');
            }
        }

        $registration->update($payload);
        $registration->refresh();

        app(ActivityNotificationService::class)->notifySuperadmins(
            'registration',
            "Orang Tua Update Biodata: {$registration->nama}",
            "No. {$registration->no_pendaftaran} · Kelengkapan EMIS {$registration->emis_completion_percent}%",
            '/pmb/admin/calon-siswa?search=' . urlencode($registration->no_pendaftaran),
        );

        return back()->with('success', 'Formulir 6-Step PMB & berkas persyaratan berhasil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password akun Orang Tua berhasil diperbarui.');
    }

    private function findUserRegistration(Request $request): PmbRegistration
    {
        return PmbRegistration::query()
            ->with([
                'masterSchool:id,nama_sekolah,jenjang,npsn',
                'registrationType:id,kode,nama,emis_mapping',
                'targetRombel:id,kode,tingkat,wali_nama',
            ])
            ->where('parent_user_id', $request->user()->id)
            ->firstOrFail();
    }
}