<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MasterSchool;
use App\Models\PmbRegistrationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MasterSchoolController extends Controller
{
    public const JENJANG_LIST = ['RA', 'TK', 'PAUD', 'SD', 'MI', 'Lainnya'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $jenjang = (string) $request->string('jenjang', 'all');

        $schoolsQuery = MasterSchool::query()
            ->withCount(['registrations', 'users']);

        if ($search !== '') {
            $schoolsQuery->where(function ($q) use ($search) {
                $q->where('nama_sekolah', 'like', "%{$search}%")
                    ->orWhere('npsn', 'like', "%{$search}%")
                    ->orWhere('desa', 'like', "%{$search}%")
                    ->orWhere('kecamatan', 'like', "%{$search}%")
                    ->orWhere('kepala_sekolah', 'like', "%{$search}%");
            });
        }

        if ($jenjang !== '' && $jenjang !== 'all') {
            $schoolsQuery->where('jenjang', $jenjang);
        }

        $schools = $schoolsQuery
            ->orderBy('nama_sekolah')
            ->paginate(15)
            ->withQueryString();

        $registrationTypes = PmbRegistrationType::query()
            ->withCount('registrations')
            ->orderBy('id')
            ->get();

        return Inertia::render('pmb/MasterSekolah/Index', [
            'schools' => $schools,
            'registrationTypes' => $registrationTypes,
            'jenjangOptions' => self::JENJANG_LIST,
            'filters' => [
                'search' => $search,
                'jenjang' => $jenjang,
            ],
            'stats' => [
                'total_schools' => MasterSchool::count(),
                'active_schools' => MasterSchool::where('is_active', true)->count(),
                'total_types' => $registrationTypes->count(),
            ],
        ]);
    }

    public function storeSchool(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20', 'unique:master_schools,npsn'],
            'jenjang' => ['required', Rule::in(self::JENJANG_LIST)],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kepala_sekolah' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $data['nama_sekolah'] = strtoupper(trim($data['nama_sekolah']));
        $data['npsn'] = filled($data['npsn'] ?? null) ? trim((string) $data['npsn']) : null;
        $data['is_active'] = $request->boolean('is_active', true);

        MasterSchool::create($data);

        return back()->with('success', "Sekolah asal {$data['nama_sekolah']} berhasil ditambahkan.");
    }

    public function updateSchool(Request $request, MasterSchool $masterSchool): RedirectResponse
    {
        $data = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('master_schools', 'npsn')->ignore($masterSchool->id),
            ],
            'jenjang' => ['required', Rule::in(self::JENJANG_LIST)],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kepala_sekolah' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $data['nama_sekolah'] = strtoupper(trim($data['nama_sekolah']));
        $data['npsn'] = filled($data['npsn'] ?? null) ? trim((string) $data['npsn']) : null;
        $data['is_active'] = $request->boolean('is_active', true);

        $masterSchool->update($data);

        return back()->with('success', "Sekolah asal {$masterSchool->nama_sekolah} berhasil diperbarui.");
    }

    public function destroySchool(MasterSchool $masterSchool): RedirectResponse
    {
        $nama = $masterSchool->nama_sekolah;
        $masterSchool->delete();

        return back()->with('success', "Sekolah asal {$nama} berhasil dihapus.");
    }

    public function bulkDestroySchools(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:master_schools,id'],
        ]);

        $count = MasterSchool::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', "{$count} sekolah asal berhasil dihapus.");
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:pmb_registration_types,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'emis_mapping' => ['required', Rule::in(['Siswa Baru', 'Pindahan'])],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['is_active'] = $request->boolean('is_active', true);

        PmbRegistrationType::create($data);

        return back()->with('success', "Jenis pendaftar {$data['nama']} berhasil ditambahkan.");
    }

    public function updateType(Request $request, PmbRegistrationType $type): RedirectResponse
    {
        $data = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('pmb_registration_types', 'kode')->ignore($type->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'emis_mapping' => ['required', Rule::in(['Siswa Baru', 'Pindahan'])],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['is_active'] = $request->boolean('is_active', true);

        $type->update($data);

        return back()->with('success', "Jenis pendaftar {$type->nama} berhasil diperbarui.");
    }

    public function destroyType(PmbRegistrationType $type): RedirectResponse
    {
        $nama = $type->nama;
        $type->delete();

        return back()->with('success', "Jenis pendaftar {$nama} berhasil dihapus.");
    }
}