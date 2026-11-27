<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MadrasahProfile;
use App\Models\Rombel;
use App\Models\Student;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $students = Student::query()
            ->orderBy('rombel')
            ->orderBy('nama')
            ->get();

        $aktif = $students->where('status_siswa', 'Aktif');
        $totalStudents = $students->count();
        $aktifCount = $aktif->count();
        $lCount = $aktif->where('jk', 'L')->count();
        $pCount = $aktif->where('jk', 'P')->count();
        $pipCount = $aktif->where('status_pip', 'Ya')->count();
        $santriCount = $aktif->where('tempat_tinggal', 'Pondok Pesantren')->count();
        $keluarCount = $students->where('status_siswa', '!=', 'Aktif')->count();

        $incompleteStudents = $students
            ->filter(fn (Student $s) => ! $s->isEmisValid())
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn,
                'nik' => $s->nik,
                'status_siswa' => $s->status_siswa,
                'rombel' => $s->rombel,
                'missing' => $s->emisMissingFields(),
            ])
            ->values();

        $validCount = $totalStudents - $incompleteStudents->count();
        $validPct = $totalStudents > 0 ? (int) round(($validCount / $totalStudents) * 100) : 0;
        $pipPct = $aktifCount > 0 ? (int) round(($pipCount / $aktifCount) * 100) : 0;

        // Kumpulkan semua kode rombel (terdaftar + yang dipakai siswa) terurut alami
        $rombelCodes = Rombel::pluck('kode')
            ->merge($students->pluck('rombel')->filter())
            ->unique()
            ->sort(SORT_NATURAL)
            ->values();

        $rombelDistribution = $rombelCodes->map(function (string $kode) use ($aktif) {
            $sub = $aktif->where('rombel', $kode);

            return [
                'kode' => $kode,
                'count' => $sub->count(),
                'l' => $sub->where('jk', 'L')->count(),
                'p' => $sub->where('jk', 'P')->count(),
            ];
        })->values();

        $statusComposition = [
            [
                'label' => 'Aktif',
                'count' => $students->where('status_siswa', 'Aktif')->count(),
                'color' => '#059669',
            ],
            [
                'label' => 'Lulus',
                'count' => $students->where('status_siswa', 'Lulus')->count(),
                'color' => '#7c3aed',
            ],
            [
                'label' => 'Mutasi Keluar',
                'count' => $students->where('status_siswa', 'Mutasi Keluar')->count(),
                'color' => '#d97706',
            ],
            [
                'label' => 'Putus Sekolah',
                'count' => $students->where('status_siswa', 'Putus Sekolah')->count(),
                'color' => '#dc2626',
            ],
        ];

        return Inertia::render('emis/Dashboard', [
            'profile' => MadrasahProfile::current(),
            'metrics' => [
                'total_students' => $totalStudents,
                'aktif' => $aktifCount,
                'l' => $lCount,
                'p' => $pCount,
                'pip' => $pipCount,
                'pip_pct' => $pipPct,
                'santri' => $santriCount,
                'keluar' => $keluarCount,
                'valid_count' => $validCount,
                'valid_pct' => $validPct,
                'guru_aktif' => Guru::where('status_aktif', 'Aktif')->count(),
            ],
            'rombelDistribution' => $rombelDistribution,
            'statusComposition' => $statusComposition,
            'incompleteStudents' => $incompleteStudents,
        ]);
    }
}