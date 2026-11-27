<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\ImportRdmScoresRequest;
use App\Http\Requests\Emis\SaveRdmScoresRequest;
use App\Models\MadrasahProfile;
use App\Models\RdmScore;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RdmController extends Controller
{
    public function index(): Response
    {
        $students = Student::query()
            ->with('rdmScores:id,student_id,subject,semester,score')
            ->orderBy('rombel')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn', 'rombel', 'status_siswa'])
            ->map(function (Student $student) {
                $matrix = [];
                foreach ($student->rdmScores as $item) {
                    if ($item->score !== null) {
                        $matrix[$item->subject][(int) $item->semester] = (float) $item->score;
                    }
                }

                return [
                    'id' => $student->id,
                    'nama' => $student->nama,
                    'nisn' => $student->nisn,
                    'rombel' => $student->rombel,
                    'status_siswa' => $student->status_siswa,
                    'scores' => (object) $matrix,
                ];
            })
            ->values();

        $rombels = Rombel::query()
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'tingkat', 'kode', 'wali_nama']);

        return Inertia::render('emis/Rdm/Index', [
            'students' => $students,
            'rombels' => $rombels,
            'profile' => MadrasahProfile::current(),
            'subjects' => RdmScore::SUBJECTS_MI,
            'semesters' => RdmScore::SEMESTERS,
        ]);
    }

    public function update(SaveRdmScoresRequest $request, Student $student): RedirectResponse
    {
        $entries = $request->validated('scores');

        DB::transaction(function () use ($student, $entries) {
            foreach ($entries as $entry) {
                $score = $entry['score'];

                if ($score === null || $score === '') {
                    RdmScore::query()
                        ->where('student_id', $student->id)
                        ->where('subject', $entry['subject'])
                        ->where('semester', (int) $entry['semester'])
                        ->delete();
                } else {
                    RdmScore::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject' => $entry['subject'],
                            'semester' => (int) $entry['semester'],
                        ],
                        [
                            'score' => round((float) $score, 2),
                        ]
                    );
                }
            }
        });

        return back()->with('success', "Nilai RDM untuk {$student->nama} berhasil disimpan.");
    }

    public function import(ImportRdmScoresRequest $request): RedirectResponse
    {
        $rows = $request->validated('rows');
        $studentsByNisn = Student::query()
            ->get(['id', 'nisn'])
            ->keyBy(fn (Student $s) => trim((string) $s->nisn));

        $updatedStudents = 0;
        $notFound = 0;

        DB::transaction(function () use ($rows, $studentsByNisn, &$updatedStudents, &$notFound) {
            foreach ($rows as $row) {
                $nisn = trim((string) $row['nisn']);
                $student = $studentsByNisn->get($nisn);

                if (! $student) {
                    $notFound++;
                    continue;
                }

                $semester = (int) $row['semester'];
                foreach ($row['scores'] as $item) {
                    RdmScore::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject' => $item['subject'],
                            'semester' => $semester,
                        ],
                        [
                            'score' => round((float) $item['score'], 2),
                        ]
                    );
                }

                $updatedStudents++;
            }
        });

        $msg = "Berhasil mengimpor nilai RDM untuk {$updatedStudents} siswa.";
        if ($notFound > 0) {
            $msg .= " ({$notFound} baris NISN tidak ditemukan di database).";
        }

        return back()->with('success', $msg);
    }
}