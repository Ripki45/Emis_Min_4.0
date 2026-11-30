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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $setting = PmbSetting::current();
        $search = trim((string) $request->string('search'));
        $schoolId = (string) $request->string('school_id', 'all');
        $typeId = (string) $request->string('type_id', 'all');
        $status = (string) $request->string('status', 'all');

        $query = $this->filteredQuery($search, $schoolId, $typeId, $status);

        $registrations = $query
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $all = PmbRegistration::all();

        return Inertia::render('pmb/CalonSiswa/Index', [
            'profile' => MadrasahProfile::current(),
            'setting' => $setting,
            'registrations' => $registrations,
            'schools' => MasterSchool::orderBy('nama_sekolah')->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
            'registrationTypes' => PmbRegistrationType::orderBy('id')->get(['id', 'kode', 'nama', 'emis_mapping']),
            'statusOptions' => PmbRegistration::STATUSES,
            'filters' => [
                'search' => $search,
                'school_id' => $schoolId,
                'type_id' => $typeId,
                'status' => $status,
            ],
            'stats' => [
                'total' => $all->count(),
                'l' => $all->where('jk', 'L')->count(),
                'p' => $all->where('jk', 'P')->count(),
                'diterima' => $all->whereIn('status_pendaftaran', ['Diterima', 'Daftar Ulang', 'Sudah Masuk EMIS'])->count(),
                'daftar_ulang' => $all->where('sudah_daftar_ulang', true)->count(),
                'masuk_emis' => $all->where('status_pendaftaran', 'Sudah Masuk EMIS')->count(),
            ],
            'createdAccountNotice' => $request->session()->get('pmb_admin_account_notice'),
        ]);
    }

    public function exportJson(Request $request): JsonResponse
    {
        $search = trim((string) $request->string('search'));
        $schoolId = (string) $request->string('school_id', 'all');
        $typeId = (string) $request->string('type_id', 'all');
        $status = (string) $request->string('status', 'all');

        $rows = $this->filteredQuery($search, $schoolId, $typeId, $status)
            ->orderBy('nama')
            ->get();

        return response()->json([
            'registrations' => $rows,
        ]);
    }

    public function store(Request $request, PmbRegistrationService $service): RedirectResponse
    {
        $data = $request->validate([
            'pmb_registration_type_id' => ['required', 'integer', 'exists:pmb_registration_types,id'],
            'master_school_id' => ['nullable', 'integer', 'exists:master_schools,id'],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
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
            'nik.unique' => 'NIK calon siswa sudah terdaftar pada PMB atau Buku Induk EMIS.',
            'nik.digits' => 'NIK wajib tepat 16 digit.',
        ]);

        $regType = PmbRegistrationType::find($data['pmb_registration_type_id']);
        if ($regType && $regType->emis_mapping !== 'Pindahan') {
            $data['tingkat_tujuan'] = '1';
        }

        $result = $service->createWithParentAccount($data, $request->user()->id);

        return back()
            ->with('pmb_admin_account_notice', [
                'nama' => $result['registration']->nama,
                'no_pendaftaran' => $result['registration']->no_pendaftaran,
                'password_awal' => $result['plain_password'],
                'password_label' => $result['password_label'],
            ])
            ->with('success', "Calon siswa {$result['registration']->nama} berhasil ditambahkan.");
    }

    public function edit(PmbRegistration $registration): Response
    {
        $registration->load([
            'masterSchool:id,nama_sekolah,jenjang,npsn',
            'registrationType:id,kode,nama,emis_mapping',
            'targetRombel:id,kode,tingkat,wali_nama',
        ]);

        return Inertia::render('pmb/CalonSiswa/Edit', [
            'registration' => $registration,
            'schools' => MasterSchool::where('is_active', true)
                ->orderBy('nama_sekolah')
                ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
            'registrationTypes' => PmbRegistrationType::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'emis_mapping', 'deskripsi']),
        ]);
    }

    public function update(Request $request, PmbRegistration $registration): RedirectResponse
    {
        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS' || $registration->student_id !== null) {
            return back()->withErrors([
                'locked' => 'Data calon siswa ini sudah masuk ke Buku Induk EMIS. Silakan lakukan perubahan langsung di menu Data Induk Siswa EMIS agar tidak terjadi perbedaan data.',
            ]);
        }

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
                Rule::unique('students', 'nik')->ignore($registration->student_id),
            ],
            'no_kk' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits:10'],
            'nis_lokal' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['required', 'string', 'max:30'],
            'kewarganegaraan' => ['required', Rule::in(['WNI', 'WNA'])],
            'asal_negara' => ['nullable', 'string', 'max:80'],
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
            'master_school_id' => ['nullable', 'integer', 'exists:master_schools,id'],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'no_ijazah_asal' => ['nullable', 'string', 'max:60'],
            'no_akta_lahir' => ['nullable', 'string', 'max:60'],

            'tempat_tinggal' => ['required', 'string', 'max:50'],
            'nama_tempat_tinggal' => ['nullable', 'string', 'max:255'],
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
            'ibu_nik' => ['nullable', 'digits:16'],
            'ibu_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'ibu_tgl_lahir' => ['nullable', 'date'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:80'],
            'ibu_penghasilan' => ['nullable', 'string', 'max:80'],
            'ibu_hp' => ['nullable', 'string', 'max:30'],

            'wali_nama' => ['nullable', 'string', 'max:255'],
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

        $payload = collect($data)
            ->except(['foto', 'file_kk', 'file_akta', 'file_ijazah_ra', 'file_kip', 'file_pkh', 'file_kks'])
            ->all();

        $payload['nama'] = strtoupper(trim($payload['nama']));
        if (! empty($payload['master_school_id'])) {
            $school = MasterSchool::find($payload['master_school_id']);
            if ($school) {
                $payload['asal_sekolah'] = $school->nama_sekolah;
                $payload['npsn_asal'] = $school->npsn;
            }
        }

        $payload['ayah_ttl'] = trim(implode(', ', array_filter([$payload['ayah_tempat_lahir'] ?? null, $payload['ayah_tgl_lahir'] ?? null]))) ?: null;
        $payload['ibu_ttl'] = trim(implode(', ', array_filter([$payload['ibu_tempat_lahir'] ?? null, $payload['ibu_tgl_lahir'] ?? null]))) ?: null;
        $payload['ortu_hp'] = $payload['ayah_hp'] ?: ($payload['ibu_hp'] ?: ($payload['wali_hp'] ?: $registration->ortu_hp));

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

        return redirect()
            ->route('pmb.admin.calon-siswa.index')
            ->with('success', "Biodata calon siswa {$registration->nama} berhasil diperbarui.");
    }

    /**
     * Verifikasi status seleksi & Daftar Ulang (Checklist berkas fisik).
     */
    public function verifyDaftarUlang(Request $request, PmbRegistration $registration): RedirectResponse
    {
        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS') {
            return back()->withErrors(['status' => 'Siswa sudah resmi masuk EMIS.']);
        }

        $data = $request->validate([
            'status_pendaftaran' => ['required', Rule::in([
                'Mendaftar', 'Diverifikasi', 'Diterima', 'Daftar Ulang', 'Cadangan', 'Ditolak',
            ])],
            'cek_berkas_fisik' => ['nullable', 'array'],
            'catatan_panitia' => ['nullable', 'string', 'max:1000'],
        ]);

        $checklistInput = $data['cek_berkas_fisik'] ?? ($registration->cek_berkas_fisik ?? []);
        $normalizedChecklist = $this->normalizeChecklist(is_array($checklistInput) ? $checklistInput : []);
        $isDaftarUlang = $data['status_pendaftaran'] === 'Daftar Ulang';

        if ($isDaftarUlang && ! $this->hasCompleteChecklist($normalizedChecklist)) {
            return back()
                ->withErrors([
                    'cek_berkas_fisik' => 'Semua persyaratan berkas fisik (KK, Akta Kelahiran, Ijazah/SKL RA, Pas Foto 3x4, dan Berkas Bantuan) wajib diceklis lengkap sebelum masuk tahap Daftar Ulang.',
                ])
                ->withInput();
        }

        $registration->update([
            'status_pendaftaran' => $data['status_pendaftaran'],
            'sudah_daftar_ulang' => $isDaftarUlang,
            'tgl_daftar_ulang' => $isDaftarUlang ? ($registration->tgl_daftar_ulang ?? now()) : null,
            'cek_berkas_fisik' => $normalizedChecklist,
            'catatan_panitia' => $data['catatan_panitia'] ?? null,
        ]);

        $notif = app(ActivityNotificationService::class);
        $notif->notifyUser(
            $registration->parent_user_id,
            'verification',
            "Status PMB: {$data['status_pendaftaran']}",
            "Status pendaftaran {$registration->nama} ({$registration->no_pendaftaran}) diperbarui panitia menjadi {$data['status_pendaftaran']}.",
            '/pmb/orang-tua/dashboard',
        );
        $notif->notifySchoolAdmins(
            $registration->master_school_id,
            'verification',
            "Verifikasi Siswa: {$registration->nama}",
            "Status {$registration->nama} kini: {$data['status_pendaftaran']}.",
            '/pmb/sekolah/dashboard',
        );
        if ($isDaftarUlang) {
            $notif->notifySuperadmins(
                'verification',
                "Daftar Ulang Selesai: {$registration->nama}",
                "{$registration->no_pendaftaran} siap di-plotting ke kelas pada Sorting Perkelas.",
                '/pmb/admin/sorting-kelas',
            );
        }

        return back()->with('success', "Status {$registration->nama} berhasil diperbarui menjadi {$data['status_pendaftaran']}.");
    }

    public function destroy(PmbRegistration $registration): RedirectResponse
    {
        if ($registration->status_pendaftaran === 'Sudah Masuk EMIS') {
            return back()->withErrors(['delete' => 'Data yang sudah masuk Buku Induk EMIS dilindungi dan tidak dapat dihapus.']);
        }

        $nama = $registration->nama;

        DB::transaction(function () use ($registration) {
            $parentId = $registration->parent_user_id;
            $registration->delete();

            if ($parentId) {
                User::where('id', $parentId)
                    ->where('role', User::ROLE_ORANG_TUA)
                    ->delete();
            }
        });

        return back()->with('success', "Calon siswa {$nama} beserta akun Orang Tuanya berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'mark_verified', 'mark_accepted', 'mark_daftar_ulang'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pmb_registrations,id'],
        ]);

        $targets = PmbRegistration::query()
            ->whereIn('id', $validated['ids'])
            ->where('status_pendaftaran', '!=', 'Sudah Masuk EMIS')
            ->get();

        if ($targets->isEmpty()) {
            return back()->withErrors(['bulk' => 'Tidak ada pendaftar valid yang dapat diproses (siswa sudah masuk EMIS dilindungi).']);
        }

        $targetIds = $targets->pluck('id')->all();

        if ($validated['action'] === 'delete') {
            $count = $targets->count();
            DB::transaction(function () use ($targets, $targetIds) {
                $parentIds = $targets->pluck('parent_user_id')->filter()->values()->all();
                PmbRegistration::whereIn('id', $targetIds)->delete();
                if (count($parentIds) > 0) {
                    User::whereIn('id', $parentIds)
                        ->where('role', User::ROLE_ORANG_TUA)
                        ->delete();
                }
            });

            return back()->with('success', "{$count} calon siswa beserta akun Orang Tuanya berhasil dihapus.");
        }

        if ($validated['action'] === 'mark_daftar_ulang') {
            $eligibleIds = $targets
                ->filter(fn (PmbRegistration $item) => $this->hasCompleteChecklist($item->cek_berkas_fisik))
                ->pluck('id')
                ->all();

            if (count($eligibleIds) === 0) {
                return back()->withErrors([
                    'bulk' => 'Sistem menolak perubahan ke Daftar Ulang: semua calon siswa yang dipilih belum memiliki ceklis persyaratan berkas fisik yang lengkap pada menu Lihat Detail.',
                ]);
            }

            $count = PmbRegistration::whereIn('id', $eligibleIds)->update([
                'status_pendaftaran' => 'Daftar Ulang',
                'sudah_daftar_ulang' => true,
                'tgl_daftar_ulang' => now(),
            ]);

            $skipped = count($targetIds) - $count;
            $skipMsg = $skipped > 0 ? " ({$skipped} calon siswa ditolak karena ceklis persyaratan di Lihat Detail belum lengkap)." : '';

            return back()->with('success', "{$count} calon siswa berhasil diperbarui statusnya menjadi Daftar Ulang.{$skipMsg}");
        }

        $updates = match ($validated['action']) {
            'mark_verified' => ['status_pendaftaran' => 'Diverifikasi'],
            'mark_accepted' => ['status_pendaftaran' => 'Diterima'],
        };

        $count = PmbRegistration::whereIn('id', $targetIds)->update($updates);

        return back()->with('success', "{$count} calon siswa berhasil diperbarui statusnya menjadi {$updates['status_pendaftaran']}.");
    }

    /**
     * @param  array<string, mixed>|null  $checklist
     * @return array<string, bool>
     */
    private function normalizeChecklist(?array $checklist): array
    {
        $keys = ['kk', 'akta', 'ijazah_ra', 'foto', 'bantuan'];
        $normalized = [];

        foreach ($keys as $key) {
            $normalized[$key] = filter_var($checklist[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>|null  $checklist
     */
    private function hasCompleteChecklist(?array $checklist): bool
    {
        $normalized = $this->normalizeChecklist($checklist);

        return ! in_array(false, $normalized, true);
    }

    private function filteredQuery(string $search, string $schoolId, string $typeId, string $status)
    {
        $query = PmbRegistration::query()
            ->with([
                'masterSchool:id,nama_sekolah,jenjang,npsn',
                'registrationType:id,kode,nama,emis_mapping',
                'targetRombel:id,kode,tingkat,wali_nama',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('ibu_nama', 'like', "%{$search}%")
                    ->orWhere('asal_sekolah', 'like', "%{$search}%");
            });
        }

        if ($schoolId !== '' && $schoolId !== 'all') {
            if ($schoolId === 'manual') {
                $query->whereNull('master_school_id');
            } else {
                $query->where('master_school_id', (int) $schoolId);
            }
        }

        if ($typeId !== '' && $typeId !== 'all') {
            $query->where('pmb_registration_type_id', (int) $typeId);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status_pendaftaran', $status);
        }

        return $query;
    }
}