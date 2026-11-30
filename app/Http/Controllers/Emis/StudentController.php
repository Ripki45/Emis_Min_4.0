<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\SaveStudentRequest;
use App\Models\MadrasahProfile;
use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\Rombel;
use App\Models\Student;
use App\Services\ActivityNotificationService;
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

        $schools = MasterSchool::query()
            ->where('is_active', true)
            ->orderBy('nama_sekolah')
            ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']);

        return Inertia::render('emis/Siswa/Form', [
            'student' => null,
            'rombels' => $rombels,
            'schools' => $schools,
            'initialJenisPendaftaran' => (string) $request->string('jenis_pendaftaran', 'Siswa Baru'),
            'initialStep' => max(1, min(6, (int) $request->integer('step', 1))),
        ]);
    }

    public function store(SaveStudentRequest $request): RedirectResponse
    {
        $data = $this->preparePayload($request);
        $this->handleUploadedFiles($request, null, $data);

        $student = Student::create($data);

        app(ActivityNotificationService::class)->notifySuperadmins(
            'student_update',
            "Siswa EMIS Ditambahkan: {$student->nama}",
            "Kelas {$student->rombel} · NISN {$student->nisn}",
            "/emis/siswa/{$student->id}/edit",
        );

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

        $schools = MasterSchool::query()
            ->where('is_active', true)
            ->orderBy('nama_sekolah')
            ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']);

        return Inertia::render('emis/Siswa/Form', [
            'student' => $student,
            'rombels' => $rombels,
            'schools' => $schools,
            'initialJenisPendaftaran' => $student->jenis_pendaftaran ?? 'Siswa Baru',
            'initialStep' => max(1, min(6, (int) request()->integer('step', 1))),
        ]);
    }

    public function update(SaveStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $this->preparePayload($request);

        if ($request->boolean('remove_foto') && $student->foto) {
            $this->deleteFileIfUnshared('foto', $student->foto);
            $data['foto'] = null;
        }

        $this->handleUploadedFiles($request, $student, $data);

        $student->update($data);

        app(ActivityNotificationService::class)->notifySuperadmins(
            'student_update',
            "Data Siswa EMIS Diperbarui: {$student->nama}",
            "Kelas {$student->rombel} · NISN {$student->nisn}",
            "/emis/siswa/{$student->id}/edit",
        );

        return redirect()
            ->route('emis.siswa.index')
            ->with('success', "Data siswa {$student->nama} berhasil diperbarui.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        $nama = $student->nama;
        foreach ($this->fileFields() as $field => $dir) {
            if ($student->{$field}) {
                $this->deleteFileIfUnshared($field, $student->{$field});
            }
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
        $fileKeys = array_merge(array_keys($this->fileFields()), ['remove_foto']);
        $data = $request->safe()->except($fileKeys);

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

        if (! empty($data['master_school_id'])) {
            $school = MasterSchool::find($data['master_school_id']);
            if ($school) {
                $data['asal_sekolah'] = ! empty($data['asal_sekolah']) ? $data['asal_sekolah'] : $school->nama_sekolah;
                $data['npsn_asal'] = ! empty($data['npsn_asal']) ? $data['npsn_asal'] : $school->npsn;
            }
        }

        if (($data['kewarganegaraan'] ?? 'WNI') !== 'WNA') {
            $data['asal_negara'] = null;
        }

        foreach (['ayah', 'ibu'] as $parent) {
            $statusKey = "{$parent}_status";
            if (($data[$statusKey] ?? null) === 'Hidup') {
                $data[$statusKey] = 'Masih Hidup';
            } elseif (($data[$statusKey] ?? null) === 'Meninggal') {
                $data[$statusKey] = 'Sudah Meninggal';
            }

            $ttlJoined = trim(implode(', ', array_filter([
                $data["{$parent}_tempat_lahir"] ?? null,
                $data["{$parent}_tgl_lahir"] ?? null,
            ])));
            if ($ttlJoined !== '') {
                $data["{$parent}_ttl"] = mb_substr($ttlJoined, 0, 100);
            }
        }

        $data['ortu_hp'] = $data['ortu_hp']
            ?? ($data['ayah_hp'] ?? ($data['ibu_hp'] ?? ($data['wali_hp'] ?? null)));

        if (isset($data['status_disabilitas'])) {
            if ($data['status_disabilitas'] === 'Ya') {
                $data['disabilitas'] = ! empty($data['disabilitas']) ? $data['disabilitas'] : 'Ada';
            } else {
                $data['disabilitas'] = 'Tidak Ada';
                $data['disabilitas_keterangan'] = null;
            }
        } else {
            $hasDisability = ! empty($data['disabilitas']) && $data['disabilitas'] !== 'Tidak Ada';
            $data['status_disabilitas'] = $hasDisability ? 'Ya' : 'Tidak';
            $data['disabilitas'] = $hasDisability ? $data['disabilitas'] : 'Tidak Ada';
        }

        $data['keluar_dari_madrasah'] = $data['keluar_dari_madrasah'] ?? 'Masih Aktif';

        $rombelRef = Rombel::where('kode', $data['rombel'])->first();
        $data['rombel_id'] = $rombelRef?->id;

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function fileFields(): array
    {
        return [
            'foto' => 'emis/students',
            'file_kk' => 'pmb/berkas',
            'file_ijazah_ra' => 'pmb/berkas',
            'file_akta' => 'pmb/berkas',
            'file_kip' => 'pmb/berkas',
            'file_pkh' => 'pmb/berkas',
            'file_kks' => 'pmb/berkas',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleUploadedFiles(SaveStudentRequest $request, ?Student $student, array &$data): void
    {
        foreach ($this->fileFields() as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($student && $student->{$field}) {
                    $this->deleteFileIfUnshared($field, $student->{$field});
                }
                $data[$field] = $request->file($field)->store($dir, 'public');
            }
        }
    }

    private function deleteFileIfUnshared(string $field, string $path): void
    {
        $usedInPmb = PmbRegistration::where($field, $path)->exists();
        if (! $usedInPmb) {
            Storage::disk('public')->delete($path);
        }
    }
}