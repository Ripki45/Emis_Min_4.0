<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\RdmScore;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicPortalController extends Controller
{
    public function welcome(Request $request): Response
    {
        return Inertia::render('Welcome', $this->buildLookupPayload($request));
    }

    public function index(Request $request): Response
    {
        return Inertia::render('emis/Portal/CekNisn', $this->buildLookupPayload($request));
    }

    /**
     * Siapkan payload profil madrasah dan hasil pencarian NISN.
     *
     * @return array<string, mixed>
     */
    private function buildLookupPayload(Request $request): array
    {
        $rawNisn = trim((string) $request->query('nisn', ''));
        $nisn = preg_replace('/\D/', '', $rawNisn) ?? '';

        $studentData = null;
        $errorMessage = null;

        if ($rawNisn !== '') {
            if (strlen($nisn) !== 10) {
                $errorMessage = 'NISN harus terdiri dari tepat 10 digit angka.';
            } else {
                $student = Student::query()
                    ->with('rdmScores:id,student_id,subject,semester,score')
                    ->where('nisn', $nisn)
                    ->first();

                if (! $student) {
                    $errorMessage = "Data siswa dengan NISN {$nisn} tidak ditemukan.";
                } else {
                    $studentData = $this->formatPublicStudent($student);
                }
            }
        }

        return [
            'profile' => MadrasahProfile::current(),
            'searchedNisn' => $rawNisn,
            'student' => $studentData,
            'errorMessage' => $errorMessage,
        ];
    }

    /**
     * Format data ringkas siswa yang aman untuk tampilan publik.
     *
     * @return array<string, mixed>
     */
    private function formatPublicStudent(Student $student): array
    {
        $scoresBySemester = [];
        foreach ($student->rdmScores as $item) {
            if ($item->score !== null) {
                $scoresBySemester[(int) $item->semester][] = (float) $item->score;
            }
        }

        $semesterAverages = [];
        $validAvgs = [];

        foreach (RdmScore::SEMESTERS as $smt) {
            $vals = $scoresBySemester[$smt] ?? [];
            if (count($vals) > 0) {
                $avg = round(array_sum($vals) / count($vals), 1);
                $semesterAverages[] = [
                    'semester' => $smt,
                    'kelas' => (int) ceil($smt / 2),
                    'avg' => $avg,
                ];
                $validAvgs[] = $avg;
            } else {
                $semesterAverages[] = [
                    'semester' => $smt,
                    'kelas' => (int) ceil($smt / 2),
                    'avg' => null,
                ];
            }
        }

        $overallAvg = count($validAvgs) > 0
            ? round(array_sum($validAvgs) / count($validAvgs), 2)
            : null;

        $alamatParts = array_filter([
            $student->alamat_jalan,
            $student->desa ? "Desa {$student->desa}" : null,
            $student->kecamatan ? "Kec. {$student->kecamatan}" : null,
            $student->kabupaten,
        ]);

        return [
            'foto_url' => $student->foto_url,
            'nama' => $student->nama,
            'status_siswa' => $student->status_siswa,
            'nisn' => $student->nisn,
            'nis_lokal' => $student->nis_lokal,
            'rombel' => $student->rombel,
            'jk' => $student->jk,
            'tempat_lahir' => $student->tempat_lahir,
            'tgl_lahir' => $student->tgl_lahir?->format('Y-m-d'),
            'asal_sekolah' => $student->asal_sekolah,
            'tgl_masuk' => $student->tgl_masuk?->format('Y-m-d'),
            'ayah_nama' => $student->ayah_nama,
            'ibu_nama' => $student->ibu_nama,
            'status_pip' => $student->status_pip,
            'no_kip' => $student->no_kip,
            'alamat_ringkas' => count($alamatParts) > 0 ? implode(', ', $alamatParts) : '-',
            'tgl_keluar' => $student->tgl_keluar?->format('Y-m-d'),
            'no_seri_ijazah_madrasah' => $student->no_seri_ijazah_madrasah,
            'sekolah_tujuan' => $student->sekolah_tujuan,
            'rdm_semesters' => $semesterAverages,
            'rdm_overall' => $overallAvg,
        ];
    }
}