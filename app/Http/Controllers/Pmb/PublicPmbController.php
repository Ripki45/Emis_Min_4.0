<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Emis\PublicPortalController;
use App\Models\MadrasahProfile;
use App\Models\MasterSchool;
use App\Models\PmbBanner;
use App\Models\PmbRegistration;
use App\Models\PmbRegistrationType;
use App\Models\PmbSetting;
use App\Services\ActivityNotificationService;
use App\Services\PmbRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicPmbController extends Controller
{
    public function index(Request $request, PublicPortalController $portal): Response
    {
        $setting = PmbSetting::current();

        return Inertia::render('pmb/Public/Landing', [
            ...$portal->buildLookupPayload($request),
            'setting' => $setting,
            'banners' => PmbBanner::where('is_active', true)->orderBy('urutan')->orderBy('id')->get(),
            'schools' => MasterSchool::where('is_active', true)
                ->orderBy('nama_sekolah')
                ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping', 'deskripsi']),
            'stats' => [
                'total_pendaftar' => PmbRegistration::where('tahun_pelajaran', $setting->tahun_pelajaran)->count(),
                'sekolah_mitra' => MasterSchool::where('is_active', true)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('pmb/Public/Register', [
            'profile' => MadrasahProfile::current(),
            'setting' => PmbSetting::current(),
            'schools' => MasterSchool::where('is_active', true)
                ->orderBy('nama_sekolah')
                ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping', 'deskripsi']),
        ]);
    }

    public function store(Request $request, PmbRegistrationService $service): RedirectResponse
    {
        $setting = PmbSetting::current();
        if (! $setting->is_open) {
            return back()->withErrors([
                'pmb' => 'Pendaftaran PMB Madrasah saat ini sedang ditutup.',
            ]);
        }

        $data = $request->validate([
            'pmb_registration_type_id' => ['required', 'integer', 'exists:pmb_registration_types,id'],
            'master_school_id' => ['nullable', 'integer', 'exists:master_schools,id'],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => [
                'required',
                'digits:16',
                'unique:pmb_registrations,nik',
                'unique:students,nik',
            ],
            'nisn' => ['nullable', 'digits:10'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date'],
            'tingkat_tujuan' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'ayah_nama' => ['nullable', 'string', 'max:255'],
            'ibu_nama' => ['required', 'string', 'max:255'],
            'ortu_hp' => ['required', 'string', 'max:30'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
        ], [
            'nik.unique' => 'NIK calon siswa tersebut sudah terdaftar pada PMB atau Buku Induk EMIS.',
            'nik.digits' => 'NIK calon siswa wajib tepat 16 digit angka.',
            'nisn.digits' => 'NISN jika diisi harus tepat 10 digit angka.',
            'ibu_nama.required' => 'Nama Ibu Kandung wajib diisi sesuai standar EMIS.',
            'ortu_hp.required' => 'Nomor WhatsApp Orang Tua/Wali wajib diisi.',
        ]);

        $result = $service->createWithParentAccount($data);
        $reg = $result['registration'];

        $asalSekolah = $reg->asal_sekolah ?: ($reg->masterSchool?->nama_sekolah ?: 'Pendaftar Umum');
        $notif = app(ActivityNotificationService::class);
        $notif->notifySuperadmins(
            'registration',
            "Pendaftar Baru (Publik): {$reg->nama}",
            "No. {$reg->no_pendaftaran} · Asal: {$asalSekolah}",
            '/pmb/admin/calon-siswa?search=' . urlencode($reg->no_pendaftaran),
        );
        $notif->notifySchoolAdmins(
            $reg->master_school_id,
            'school_registration',
            "Siswa Asal Sekolah Mendaftar: {$reg->nama}",
            "No. {$reg->no_pendaftaran} terdaftar melalui portal publik PMB.",
            '/pmb/sekolah/dashboard',
        );

        // Otomatis login sebagai akun Orang Tua yang baru dibuat
        Auth::login($result['parent_user']);
        $request->session()->regenerate();

        return redirect()
            ->route('pmb.parent.dashboard')
            ->with('pmb_new_account', [
                'no_pendaftaran' => $result['registration']->no_pendaftaran,
                'password_awal' => $result['plain_password'],
                'password_label' => $result['password_label'],
                'nama' => $result['registration']->nama,
            ])
            ->with('success', 'Pendaftaran berhasil! Silakan catat Nomor Pendaftaran & lengkapi data anak.');
    }
}