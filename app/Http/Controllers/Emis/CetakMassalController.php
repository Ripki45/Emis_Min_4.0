<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\RdmScore;
use App\Models\Rombel;
use App\Models\Student;
use Inertia\Inertia;
use Inertia\Response;

class CetakMassalController extends Controller
{
    public function index(): Response
    {
        $students = Student::query()
            ->with('rdmScores:id,student_id,subject,semester,score')
            ->orderBy('nama')
            ->get()
            ->map(function (Student $student) {
                $matrix = [];
                foreach ($student->rdmScores as $item) {
                    if ($item->score !== null) {
                        $matrix[$item->subject][(int) $item->semester] = (float) $item->score;
                    }
                }

                $data = $student->toArray();
                unset($data['rdm_scores']);
                $data['scores'] = (object) $matrix;

                return $data;
            })
            ->values();

        $rombels = Rombel::query()
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'tingkat', 'kode', 'wali_nama']);

        return Inertia::render('emis/CetakMassal/Index', [
            'students' => $students,
            'rombels' => $rombels,
            'profile' => MadrasahProfile::current(),
            'subjects' => RdmScore::SUBJECTS_MI,
            'semesters' => RdmScore::SEMESTERS,
        ]);
    }
}