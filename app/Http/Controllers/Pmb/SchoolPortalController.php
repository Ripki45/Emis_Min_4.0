<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\PmbRegistrationType;
use App\Models\PmbSetting;
use App\Models\User;
use App\Services\ActivityNotificationService;
use App\Services\PmbRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolPortalController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->master_school_id, 403, 'Akun Admin Sekolah belum ditautkan ke Sekolah Asal.');
        $school = MasterSchool::findOrFail($user->master_school_id);
        $setting = PmbSetting::current();

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $typeId = (string) $request->string('type_id', 'all');

        $query = PmbRegistration::query()
            ->with([
                'masterSchool:id,nama_sekolah,jenjang,npsn',
                'registrationType:id,kode,nama,emis_mapping',
                'targetRombel:id,kode,tingkat,wali_nama',
            ])
            ->where('master_school_id', $school->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('ibu_nama', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status_pendaftaran', $status);
        }

        if ($typeId !== '' && $typeId !== 'all') {
            $query->where('pmb_registration_type_id', (int) $typeId);
        }

        $registrations = $query
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $allSchoolRegs = PmbRegistration::where('master_school_id', $school->id)->get();

        return Inertia::render('pmb/School/Dashboard', [
            'profile' => MadrasahProfile::current(),
            'setting' => $setting,
            'school' => $school,
            'registrations' => $registrations,
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping']),
            'statusOptions' => PmbRegistration::STATUSES,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type_id' => $typeId,
            ],
            'stats' => [
                'total' => $allSchoolRegs->count(),
                'l' => $allSchoolRegs->where('jk', 'L')->count(),
                'p' => $allSchoolRegs->where('jk', 'P')->count(),
                'daftar_ulang' => $allSchoolRegs->where('sudah_daftar_ulang', true)->count(),
                'masuk_emis' => $allSchoolRegs->where('status_pendaftaran', 'Sudah Masuk EMIS')->count(),
                'lengkap_80' => $allSchoolRegs->filter(fn ($item) => $item->emis_completion_percent >= 80)->count(),
            ],
            'createdAccountNotice' => $request->session()->get('pmb_school_account_notice'),
        ]);
    }

    public function store(Request $request, PmbRegistrationService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->master_school_id, 403, 'Akun Admin Sekolah belum ditautkan ke Sekolah Asal.');
        $school = MasterSchool::findOrFail($user->master_school_id);

        $data = $request->validate([
            'pmb_registration_type_id' => ['required', 'integer', 'exists:pmb_registration_types,id'],
            'tingkat_tujuan' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => [
                'required',
                'digits:16',
                'unique:pmb_registrations,nik',
                'unique:students,nik',
            ],
            'no_kk' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits:10'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date'],
            'ayah_nama' => ['nullable', 'string', 'max:255'],
            'ibu_nama' => ['required', 'string', 'max:255'],
            'ortu_hp' => ['required', 'string', 'max:30'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
        ], [
            'nik.unique' => 'NIK calon siswa tersebut sudah terdaftar pada PMB atau Buku Induk EMIS.',
            'nik.digits' => 'NIK wajib tepat 16 digit angka.',
            'no_kk.digits' => 'No. KK jika diisi harus tepat 16 digit angka.',
            'nisn.digits' => 'NISN jika diisi harus tepat 10 digit angka.',
            'ibu_nama.required' => 'Nama Ibu Kandung wajib diisi.',
            'ortu_hp.required' => 'No. WhatsApp Orang Tua wajib diisi.',
        ]);

        // Kunci sekolah asal strictly ke sekolah yang sedang login
        $data['master_school_id'] = $school->id;
        $regType = PmbRegistrationType::find($data['pmb_registration_type_id']);
        if ($regType && $regType->emis_mapping !== 'Pindahan') {
            $data['tingkat_tujuan'] = '1';
        }

        $result = $service->createWithParentAccount($data, $user->id);
        $reg = $result['registration'];

        app(ActivityNotificationService::class)->notifySuperadmins(
            'school_registration',
            "Pendaftaran dari {$school->nama_sekolah}",
            "{$reg->nama} ({$reg->no_pendaftaran}) didaftarkan oleh admin sekolah asal.",
            '/pmb/admin/calon-siswa?search=' . urlencode($reg->no_pendaftaran),
        );

        return back()
            ->with('pmb_school_account_notice', [
                'type' => 'created',
                'nama' => $result['registration']->nama,
                'no_pendaftaran' => $result['registration']->no_pendaftaran,
                'password_awal' => $result['plain_password'],
                'password_label' => $result['password_label'],
            ])
            ->with('success', "Calon siswa {$result['registration']->nama} berhasil didaftarkan & akun Orang Tua otomatis dibuat.");
    }

    public function edit(Request $request, PmbRegistration $registration): Response
    {
        $this->ensureOwnsRegistration($request, $registration);
        $school = MasterSchool::findOrFail($request->user()->master_school_id);

        $registration->load([
            'masterSchool:id,nama_sekolah,jenjang,npsn',
            'registrationType:id,kode,nama,emis_mapping',
            'targetRombel:id,kode,tingkat,wali_nama',
        ]);

        return Inertia::render('pmb/School/Edit', [
            'profile' => MadrasahProfile::current(),
            'school' => $school,
            'registration' => $registration,
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping', 'deskripsi']),
        ]);
    }

    public function update(Request $request, PmbRegistration $registration): RedirectResponse
    {
        $this->ensureOwnsRegistration($request, $registration);

        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS') {
            return back()->withErrors([
                'locked' => 'Data siswa ini sudah masuk Buku Induk EMIS dan dikunci.',
            ]);
        }

        $ayahHidup = in_array($request->input('ayah_status'), ['Hidup', 'Masih Hidup'], true);
        $ibuHidup = in_array($request->input('ibu_status'), ['Hidup', 'Masih Hidup'], true);
        $tinggalWali = $request->input('tempat_tinggal') === 'Bersama Wali';
        $butuhNamaTempat = in_array($request->input('tempat_tinggal'), ['Pondok Pesantren', 'Kos/Asrama', 'Panti Asuhan'], true);

        $data = $request->validate([
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'file_kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_ijazah_ra' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_akta' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_kip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_pkh' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'file_kks' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],

            'nama' => ['required', 'string', 'max:255'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('pmb_registrations', 'nik')->ignore($registration->id),
                'unique:students,nik',
            ],
            'no_kk' => ['nullable', 'digits:16'],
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

            'pmb_registration_type_id' => ['required', 'integer', 'exists:pmb_registration_types,id'],
            'tingkat_tujuan' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'no_ijazah_asal' => ['nullable', 'string', 'max:60'],
            'no_akta_lahir' => ['nullable', 'string', 'max:60'],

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

            'ayah_hubungan' => ['nullable', Rule::in(['Ayah Kandung', 'Ayah Tiri'])],
            'ayah_nama' => ['nullable', 'string', 'max:255'],
            'ayah_status' => ['nullable', Rule::in(['Hidup', 'Meninggal', 'Tidak Diketahui'])],
            'ayah_nik' => ['nullable', 'digits:16'],
            'ayah_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'ayah_tgl_lahir' => ['nullable', 'date'],
            'ayah_pendidikan' => ['nullable', 'string', 'max:60'],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:80'],
            'ayah_penghasilan' => ['nullable', 'string', 'max:80'],
            'ayah_hp' => ['nullable', 'string', 'max:30'],

            'ibu_hubungan' => ['nullable', Rule::in(['Ibu Kandung', 'Ibu Tiri'])],
            'ibu_nama' => ['required', 'string', 'max:255'],
            'ibu_status' => ['nullable', Rule::in(['Hidup', 'Meninggal', 'Tidak Diketahui'])],
            'ibu_nik' => [Rule::requiredIf($ibuHidup && filled($request->input('ibu_nik'))), 'nullable', 'digits:16'],
            'ibu_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'ibu_tgl_lahir' => ['nullable', 'date'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:80'],
            'ibu_penghasilan' => ['nullable', 'string', 'max:80'],
            'ibu_hp' => ['nullable', 'string', 'max:30'],

            'wali_nama' => [Rule::requiredIf($tinggalWali), 'nullable', 'string', 'max:255'],
            'wali_nik' => ['nullable', 'digits:16'],
            'wali_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'wali_tgl_lahir' => ['nullable', 'date'],
            'wali_pendidikan' => ['nullable', 'string', 'max:60'],
            'wali_pekerjaan' => ['nullable', 'string', 'max:80'],
            'wali_penghasilan' => ['nullable', 'string', 'max:80'],
            'wali_hp' => ['nullable', 'string', 'max:30'],

            'status_pip' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_kip' => ['nullable', 'string', 'max:50'],
            'bank_pip' => ['nullable', 'string', 'max:80'],
            'rek_pip' => ['nullable', 'string', 'max:80'],
            'nama_rek_pip' => ['nullable', 'string', 'max:255'],

            'status_pkh' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_pkh' => ['nullable', 'string', 'max:50'],
            'bank_pkh' => ['nullable', 'string', 'max:80'],
            'rek_pkh' => ['nullable', 'string', 'max:80'],
            'nama_rek_pkh' => ['nullable', 'string', 'max:255'],

            'status_kks' => ['required', Rule::in(['Ya', 'Tidak'])],
            'no_kks' => ['nullable', 'string', 'max:50'],
            'bank_kks' => ['nullable', 'string', 'max:80'],
            'rek_kks' => ['nullable', 'string', 'max:80'],
            'nama_rek_kks' => ['nullable', 'string', 'max:255'],

            'tb' => ['nullable', 'integer', 'min:0', 'max:250'],
            'bb' => ['nullable', 'integer', 'min:0', 'max:200'],
            'lingkar_kepala' => ['nullable', 'integer', 'min:0', 'max:100'],
            'gol_darah' => ['nullable', 'string', 'max:15'],
            'status_disabilitas' => ['required', Rule::in(['Ya', 'Tidak'])],
            'disabilitas' => ['nullable', 'string', 'max:60'],
            'disabilitas_keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Pastikan variabel ayahHidup terpakai tanpa warning linter
        unset($ayahHidup);

        $payload = collect($data)
            ->except(['foto', 'file_kk', 'file_akta', 'file_ijazah_ra', 'file_kip', 'file_pkh', 'file_kks'])
            ->all();

        $payload['nama'] = strtoupper(trim($payload['nama']));
        if ($payload['kewarganegaraan'] !== 'WNA') {
            $payload['asal_negara'] = null;
        }

        $regType = PmbRegistrationType::find($payload['pmb_registration_type_id']);
        if ($regType && $regType->emis_mapping !== 'Pindahan') {
            $payload['tingkat_tujuan'] = '1';
        }

        $payload['ayah_ttl'] = trim(implode(', ', array_filter([$payload['ayah_tempat_lahir'] ?? null, $payload['ayah_tgl_lahir'] ?? null]))) ?: null;
        $payload['ibu_ttl'] = trim(implode(', ', array_filter([$payload['ibu_tempat_lahir'] ?? null, $payload['ibu_tgl_lahir'] ?? null]))) ?: null;
        $payload['ortu_hp'] = $payload['ayah_hp'] ?: ($payload['ibu_hp'] ?: ($payload['wali_hp'] ?: $registration->ortu_hp));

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

        $schoolName = $registration->masterSchool?->nama_sekolah ?? $registration->asal_sekolah ?? 'Sekolah Asal';
        app(ActivityNotificationService::class)->notifySuperadmins(
            'school_registration',
            "Update Biodata oleh {$schoolName}",
            "{$registration->nama} ({$registration->no_pendaftaran}) · Kelengkapan {$registration->emis_completion_percent}%",
            '/pmb/admin/calon-siswa?search=' . urlencode($registration->no_pendaftaran),
        );

        return redirect()
            ->route('pmb.school.dashboard')
            ->with('success', "Biodata & berkas {$registration->nama} berhasil diperbarui.");
    }

    public function resetParentPassword(Request $request, PmbRegistration $registration): RedirectResponse
    {
        $this->ensureOwnsRegistration($request, $registration);

        if (! $registration->parent_user_id) {
            return back()->withErrors(['account' => 'Calon siswa ini belum memiliki akun Orang Tua tertaut.']);
        }

        $pwdInfo = PmbRegistration::resolveDefaultParentPassword(
            $registration->nisn,
            $registration->tgl_lahir?->format('Y-m-d')
        );

        User::where('id', $registration->parent_user_id)
            ->where('role', User::ROLE_ORANG_TUA)
            ->update([
                'password' => Hash::make($pwdInfo['password']),
                'is_active' => true,
            ]);

        $registration->update(['default_password_source' => $pwdInfo['source']]);

        return back()
            ->with('pmb_school_account_notice', [
                'type' => 'reset',
                'nama' => $registration->nama,
                'no_pendaftaran' => $registration->no_pendaftaran,
                'password_awal' => $pwdInfo['password'],
                'password_label' => $pwdInfo['label'],
            ])
            ->with('success', "Password akun Orang Tua {$registration->nama} berhasil direset ke default.");
    }

    public function destroy(Request $request, PmbRegistration $registration): RedirectResponse
    {
        $this->ensureOwnsRegistration($request, $registration);

        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS') {
            return back()->withErrors(['delete' => 'Siswa yang sudah masuk EMIS tidak dapat dihapus oleh Admin Sekolah.']);
        }

        $nama = $registration->nama;

        DB::transaction(function () use ($registration) {
            $parentUserId = $registration->parent_user_id;
            $registration->delete();

            if ($parentUserId) {
                User::where('id', $parentUserId)
                    ->where('role', User::ROLE_ORANG_TUA)
                    ->delete();
            }
        });

        return back()->with('success', "Data calon siswa {$nama} beserta akun Orang Tuanya berhasil dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $schoolId = (int) $request->user()->master_school_id;

        $targets = PmbRegistration::query()
            ->where('master_school_id', $schoolId)
            ->whereIn('id', $validated['ids'])
            ->where('status_pendaftaran', '!=', 'Sudah Masuk EMIS')
            ->get();

        if ($targets->isEmpty()) {
            return back()->withErrors(['delete' => 'Tidak ada pendaftar valid yang dapat dihapus (siswa yang sudah masuk EMIS dilindungi).']);
        }

        $count = $targets->count();

        DB::transaction(function () use ($targets) {
            $parentIds = $targets->pluck('parent_user_id')->filter()->values()->all();
            PmbRegistration::whereIn('id', $targets->pluck('id')->all())->delete();

            if (count($parentIds) > 0) {
                User::whereIn('id', $parentIds)
                    ->where('role', User::ROLE_ORANG_TUA)
                    ->delete();
            }
        });

        return back()->with('success', "{$count} data calon siswa beserta akun Orang Tua terkait berhasil dihapus.");
    }

    private function ensureOwnsRegistration(Request $request, PmbRegistration $registration): void
    {
        if ((int) $registration->master_school_id !== (int) $request->user()->master_school_id) {
            abort(403, 'Anda hanya berhak mengakses data pendaftar dari sekolah Anda sendiri.');
        }
    }
}