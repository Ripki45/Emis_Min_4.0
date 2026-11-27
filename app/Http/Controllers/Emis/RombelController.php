<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\BatchRombelRequest;
use App\Http\Requests\Emis\SaveRombelRequest;
use App\Models\Guru;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RombelController extends Controller
{
    public function index(): Response
    {
        $rombels = Rombel::query()
            ->with('waliGuru:id,gelar_depan,nama,gelar_belakang')
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get();

        // Hitung jumlah siswa aktif dan total per kode rombel
        $activeCounts = Student::query()
            ->where('status_siswa', 'Aktif')
            ->selectRaw('rombel, COUNT(*) as total')
            ->groupBy('rombel')
            ->pluck('total', 'rombel');

        $totalCounts = Student::query()
            ->selectRaw('rombel, COUNT(*) as total')
            ->groupBy('rombel')
            ->pluck('total', 'rombel');

        $rombelItems = $rombels->map(function (Rombel $rombel) use ($activeCounts, $totalCounts) {
            return [
                'id' => $rombel->id,
                'tingkat' => $rombel->tingkat,
                'kode' => $rombel->kode,
                'wali_guru_id' => $rombel->wali_guru_id,
                'wali_nama' => $rombel->waliGuru?->nama_lengkap_gelar ?? $rombel->wali_nama,
                'active_students_count' => (int) ($activeCounts[$rombel->kode] ?? 0),
                'total_students_count' => (int) ($totalCounts[$rombel->kode] ?? 0),
            ];
        })->values();

        $activeGurus = Guru::query()
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama')
            ->get(['id', 'gelar_depan', 'nama', 'gelar_belakang'])
            ->map(fn (Guru $g) => [
                'id' => $g->id,
                'nama_lengkap_gelar' => $g->nama_lengkap_gelar,
            ])
            ->values();

        $activeStudents = Student::query()
            ->where('status_siswa', 'Aktif')
            ->orderBy('rombel')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn', 'jk', 'tingkat', 'rombel', 'rombel_id']);

        return Inertia::render('emis/Rombel/Index', [
            'rombels' => $rombelItems,
            'gurus' => $activeGurus,
            'students' => $activeStudents,
        ]);
    }

    public function store(SaveRombelRequest $request): RedirectResponse
    {
        $tingkat = $request->string('tingkat')->toString();
        $rawNama = strtoupper(trim($request->string('nama')->toString()));

        $kode = (str_starts_with($rawNama, $tingkat . '-') || $rawNama === $tingkat)
            ? $rawNama
            : "{$tingkat}-{$rawNama}";

        $waliGuruId = $request->integer('wali_guru_id') ?: null;
        $waliNama = null;

        if ($waliGuruId !== null) {
            $guru = Guru::find($waliGuruId);
            $waliNama = $guru?->nama_lengkap_gelar;
        }

        $rombel = Rombel::updateOrCreate(
            ['kode' => $kode],
            [
                'tingkat' => $tingkat,
                'wali_guru_id' => $waliGuruId,
                'wali_nama' => $waliNama,
            ]
        );

        return back()->with('success', "Rombel {$rombel->kode} berhasil disimpan.");
    }

    public function destroy(Rombel $rombel): RedirectResponse
    {
        $studentCount = Student::query()
            ->where('rombel_id', $rombel->id)
            ->orWhere('rombel', $rombel->kode)
            ->count();

        if ($studentCount > 0) {
            return back()->withErrors([
                'rombel' => "Rombel {$rombel->kode} masih memiliki {$studentCount} siswa! Pindahkan siswa terlebih dahulu.",
            ]);
        }

        $kode = $rombel->kode;
        $rombel->delete();

        return back()->with('success', "Rombel {$kode} berhasil dihapus.");
    }

    public function batch(BatchRombelRequest $request): RedirectResponse
    {
        $studentIds = $request->validated('student_ids');
        $target = $request->validated('target');

        $students = Student::query()
            ->whereIn('id', $studentIds)
            ->where('status_siswa', 'Aktif')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors([
                'batch' => 'Tidak ada siswa aktif yang dipilih untuk diproses.',
            ]);
        }

        if ($target === 'LULUS_BATCH') {
            $tglLulus = $request->validated('tgl_lulus') ?: now()->toDateString();
            $ketLulus = $request->validated('ket_lulus') ?: 'Lulus Ujian Madrasah Ibtidaiyah';

            DB::transaction(function () use ($students, $tglLulus, $ketLulus) {
                Student::whereIn('id', $students->pluck('id'))->update([
                    'status_siswa' => 'Lulus',
                    'keluar_dari_madrasah' => 'Lulus',
                    'tgl_keluar' => $tglLulus,
                    'keterangan_keluar' => $ketLulus,
                ]);
            });

            return back()->with('success', "{$students->count()} siswa MI berhasil diproses LULUS.");
        }

        if ($target === 'UPDATE_TINGKAT_BATCH') {
            $newTingkat = (string) $request->validated('new_tingkat');
            $rombelsByKode = Rombel::all()->keyBy('kode');

            DB::transaction(function () use ($students, $newTingkat, $rombelsByKode) {
                foreach ($students as $student) {
                    $currentRombel = (string) ($student->rombel ?? '');
                    $suffix = str_contains($currentRombel, '-')
                        ? substr($currentRombel, strpos($currentRombel, '-') + 1)
                        : 'A';

                    $candidateKode = "{$newTingkat}-{$suffix}";
                    $targetRombel = $rombelsByKode->get($candidateKode);

                    $student->tingkat = $newTingkat;
                    if ($targetRombel) {
                        $student->rombel = $targetRombel->kode;
                        $student->rombel_id = $targetRombel->id;
                    }
                    $student->save();
                }
            });

            return back()->with('success', "Tingkat kelas {$students->count()} siswa diperbarui ke Kelas {$newTingkat} MI.");
        }

        // Pindah / Naik ke Rombel spesifik
        $targetRombel = Rombel::where('kode', $target)->first();
        if (! $targetRombel) {
            return back()->withErrors([
                'batch' => "Rombel tujuan {$target} tidak ditemukan.",
            ]);
        }

        DB::transaction(function () use ($students, $targetRombel) {
            Student::whereIn('id', $students->pluck('id'))->update([
                'rombel_id' => $targetRombel->id,
                'rombel' => $targetRombel->kode,
                'tingkat' => $targetRombel->tingkat,
            ]);
        });

        return back()->with('success', "{$students->count()} siswa berhasil dipindahkan ke Kelas {$targetRombel->kode}.");
    }
}