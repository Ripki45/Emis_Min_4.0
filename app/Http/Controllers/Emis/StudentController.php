<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\SaveStudentRequest;
use App\Models\MadrasahProfile;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $rombel = (string) $request->string('rombel', 'all');
        $statusSiswa = (string) $request->string('status_siswa', 'all');
        $statusEmis = (string) $request->string('status_emis', 'all');

        $query = Student::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nis_lokal', 'like', "%{$search}%")
                    ->orWhere('no_seri_ijazah_madrasah', 'like', "%{$search}%");
            });
        }

        if ($rombel !== '' && $rombel !== 'all') {
            $query->where('rombel', $rombel);
        }

        if ($statusSiswa !== '' && $statusSiswa !== 'all') {
            $query->where('status_siswa', $statusSiswa);
        }

        if ($statusEmis === 'Lengkap') {
            $query->emisValid();
        } elseif ($statusEmis === 'Belum') {
            $query->emisIncomplete();
        }

        $students = $query
            ->orderBy('rombel')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $rombels = Rombel::query()
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'tingkat', 'kode', 'wali_nama']);

        return Inertia::render('emis/Siswa/Index', [
            'students' => $students,
            'rombels' => $rombels,
            'profile' => MadrasahProfile::current(),
            'filters' => [
                'search' => $search,
                'rombel' => $rombel,
                'status_siswa' => $statusSiswa,
                'status_emis' => $statusEmis,
            ],
            'summary' => [
                'total' => Student::count(),
                'aktif' => Student::where('status_siswa', 'Aktif')->count(),
                'lengkap' => Student::emisValid()->count(),
                'belum' => Student::emisIncomplete()->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $rombels = Rombel::query()
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'tingkat', 'kode', 'wali_nama']);

        return Inertia::render('emis/Siswa/Form', [
            'student' => null,
            'rombels' => $rombels,
            'initialJenisPendaftaran' => (string) $request->string('jenis_pendaftaran', 'Siswa Baru'),
            'initialStep' => max(1, min(6, (int) $request->integer('step', 1))),
        ]);
    }

    public function store(SaveStudentRequest $request): RedirectResponse
    {
        $data = $this->preparePayload($request);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('emis/students', 'public');
        }

        $student = Student::create($data);

        return redirect()
            ->route('emis.siswa.index')
            ->with('success', "Data siswa {$student->nama} berhasil disimpan.");
    }

    public function edit(Student $student): Response
    {
        $rombels = Rombel::query()
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'tingkat', 'kode', 'wali_nama']);

        return Inertia::render('emis/Siswa/Form', [
            'student' => $student,
            'rombels' => $rombels,
            'initialJenisPendaftaran' => $student->jenis_pendaftaran ?? 'Siswa Baru',
            'initialStep' => 1,
        ]);
    }

    public function update(SaveStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $this->preparePayload($request);

        if ($request->boolean('remove_foto') && $student->foto) {
            Storage::disk('public')->delete($student->foto);
            $data['foto'] = null;
        }

        if ($request->hasFile('foto')) {
            if ($student->foto) {
                Storage::disk('public')->delete($student->foto);
            }
            $data['foto'] = $request->file('foto')->store('emis/students', 'public');
        }

        $student->update($data);

        return redirect()
            ->route('emis.siswa.index')
            ->with('success', "Data siswa {$student->nama} berhasil diperbarui.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        $nama = $student->nama;
        if ($student->foto) {
            Storage::disk('public')->delete($student->foto);
        }
        $student->delete();

        return back()->with('success', "Data siswa {$nama} berhasil dihapus.");
    }

    /**
     * Normalisasi payload siswa & tautkan rombel_id secara otomatis.
     *
     * @return array<string, mixed>
     */
    private function preparePayload(SaveStudentRequest $request): array
    {
        $data = $request->safe()->except(['foto', 'remove_foto']);

        $data['nama'] = strtoupper(trim((string) $data['nama']));
        $data['rombel'] = strtoupper(trim((string) $data['rombel']));
        $data['rombel_masuk'] = ! empty($data['rombel_masuk'])
            ? strtoupper(trim((string) $data['rombel_masuk']))
            : $data['rombel'];
        $data['anak_ke'] = $data['anak_ke'] ?? 1;
        $data['jml_saudara'] = $data['jml_saudara'] ?? 0;
        $data['status_pip'] = $data['status_pip'] ?? 'Tidak';
        $data['status_pkh'] = $data['status_pkh'] ?? 'Tidak';
        $data['status_kks'] = $data['status_kks'] ?? 'Tidak';
        $data['disabilitas'] = ! empty($data['disabilitas']) ? $data['disabilitas'] : 'Tidak Ada';
        $data['keluar_dari_madrasah'] = $data['keluar_dari_madrasah'] ?? 'Masih Aktif';

        $rombelRef = Rombel::where('kode', $data['rombel'])->first();
        $data['rombel_id'] = $rombelRef?->id;

        return $data;
    }
}