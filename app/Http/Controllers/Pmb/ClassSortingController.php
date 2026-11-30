<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbRegistration;
use App\Models\PmbSetting;
use App\Models\Rombel;
use App\Services\ActivityNotificationService;
use App\Services\PmbToEmisSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClassSortingController extends Controller
{
    public function index(Request $request): Response
    {
        $setting = PmbSetting::current();
        $tingkat = (string) $request->string('tingkat', '1');
        $rombelFilter = (string) $request->string('rombel_id', 'all');
        $onlyDaftarUlang = $request->boolean('only_daftar_ulang', false);
        $search = trim((string) $request->string('search'));

        // Patokan tanggal 1 Juli sesuai tahun awal Tahun Pelajaran (misal 2026/2027 -> 2026-07-01)
        $startYear = (int) substr(preg_replace('/\D/', '', (string) $setting->tahun_pelajaran) ?: now()->format('Y'), 0, 4);
        if ($startYear < 2000 || $startYear > 2100) {
            $startYear = (int) now()->format('Y');
        }
        $cutoffDate = Carbon::create($startYear, 7, 1);

        $rombels = Rombel::query()
            ->when($tingkat !== 'all', fn ($q) => $q->where('tingkat', $tingkat))
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->get(['id', 'kode', 'tingkat', 'wali_nama']);

        $query = PmbRegistration::query()
            ->with([
                'masterSchool:id,nama_sekolah,jenjang',
                'registrationType:id,kode,nama,emis_mapping',
                'targetRombel:id,kode,tingkat,wali_nama',
            ])
            ->whereNotIn('status_pendaftaran', ['Ditolak', 'Cadangan']);

        if ($tingkat !== 'all') {
            $query->where('tingkat_tujuan', $tingkat);
        }

        if ($onlyDaftarUlang) {
            $query->where(function ($q) {
                $q->where('sudah_daftar_ulang', true)
                    ->orWhere('status_pendaftaran', 'Daftar Ulang');
            });
        }

        if ($rombelFilter === 'unassigned') {
            $query->whereNull('target_rombel_id');
        } elseif ($rombelFilter !== '' && $rombelFilter !== 'all') {
            $query->where('target_rombel_id', (int) $rombelFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('asal_sekolah', 'like', "%{$search}%");
            });
        }

        $registrations = $query
            ->orderByRaw('target_rombel_id IS NOT NULL, target_rombel_id ASC')
            ->orderBy('tgl_lahir')
            ->orderBy('nama')
            ->get()
            ->map(function (PmbRegistration $reg) use ($cutoffDate) {
                $ageYears = null;
                $ageMonths = null;
                $ageLabel = '-';
                $ageCategory = 'unknown';

                if ($reg->tgl_lahir) {
                    $dob = Carbon::parse($reg->tgl_lahir);
                    if ($dob->lessThanOrEqualTo($cutoffDate)) {
                        $diff = $dob->diff($cutoffDate);
                        $ageYears = $diff->y;
                        $ageMonths = $diff->m;
                        $ageLabel = "{$diff->y} thn {$diff->m} bln";

                        if ($diff->y >= 7) {
                            $ageCategory = 'ideal'; // Hijau (>= 7 tahun)
                        } elseif ($diff->y >= 6) {
                            $ageCategory = 'cukup'; // Biru (6 - 6.9 tahun)
                        } else {
                            $ageCategory = 'kurang'; // Kuning (< 6 tahun)
                        }
                    }
                }

                return [
                    'id' => $reg->id,
                    'no_pendaftaran' => $reg->no_pendaftaran,
                    'nama' => $reg->nama,
                    'nik' => $reg->nik,
                    'nisn' => $reg->nisn,
                    'jk' => $reg->jk,
                    'tgl_lahir' => $reg->tgl_lahir?->format('Y-m-d'),
                    'tingkat_tujuan' => $reg->tingkat_tujuan,
                    'asal_sekolah' => $reg->asal_sekolah ?: ($reg->masterSchool?->nama_sekolah ?? '-'),
                    'jenis_pendaftar' => $reg->registrationType?->nama ?? 'Murid Baru',
                    'status_pendaftaran' => $reg->status_pendaftaran,
                    'sudah_daftar_ulang' => $reg->sudah_daftar_ulang,
                    'target_rombel_id' => $reg->target_rombel_id,
                    'target_rombel_kode' => $reg->targetRombel?->kode,
                    'student_id' => $reg->student_id,
                    'emis_completion_percent' => $reg->emis_completion_percent,
                    'age_years' => $ageYears,
                    'age_months' => $ageMonths,
                    'age_label' => $ageLabel,
                    'age_category' => $ageCategory,
                    'can_plot_rombel' => ($reg->sudah_daftar_ulang || $reg->status_pendaftaran === 'Daftar Ulang')
                        && $reg->status_pendaftaran !== 'Sudah Masuk EMIS'
                        && $reg->student_id === null,
                    'can_sync_emis' => ($reg->sudah_daftar_ulang || $reg->status_pendaftaran === 'Daftar Ulang')
                        && $reg->target_rombel_id !== null
                        && $reg->status_pendaftaran !== 'Sudah Masuk EMIS'
                        && $reg->student_id === null,
                ];
            })
            ->values();

        // Ringkasan sebaran per Rombel
        $rombelSummary = $rombels->map(function (Rombel $rombel) use ($registrations) {
            $sub = $registrations->where('target_rombel_id', $rombel->id);

            return [
                'id' => $rombel->id,
                'kode' => $rombel->kode,
                'tingkat' => $rombel->tingkat,
                'wali_nama' => $rombel->wali_nama,
                'total' => $sub->count(),
                'l' => $sub->where('jk', 'L')->count(),
                'p' => $sub->where('jk', 'P')->count(),
                'daftar_ulang' => $sub->where('sudah_daftar_ulang', true)->count(),
                'synced' => $sub->where('status_pendaftaran', 'Sudah Masuk EMIS')->count(),
            ];
        })->values();

        return Inertia::render('pmb/SortingKelas/Index', [
            'setting' => $setting,
            'cutoffLabel' => $cutoffDate->translatedFormat('1 F Y'),
            'registrations' => $registrations,
            'rombels' => $rombels,
            'rombelSummary' => $rombelSummary,
            'filters' => [
                'tingkat' => $tingkat,
                'rombel_id' => $rombelFilter,
                'only_daftar_ulang' => $onlyDaftarUlang,
                'search' => $search,
            ],
            'stats' => [
                'total' => $registrations->count(),
                'unassigned' => $registrations->whereNull('target_rombel_id')->count(),
                'ready_sync' => $registrations->where('can_sync_emis', true)->count(),
                'synced' => $registrations->where('status_pendaftaran', 'Sudah Masuk EMIS')->count(),
            ],
        ]);
    }

    /**
     * Plotting manual massal ke satu rombel tujuan (atau reset rombel).
     * Hanya berlaku bagi calon siswa yang sudah berstatus Daftar Ulang.
     */
    public function assignRombel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pmb_registrations,id'],
            'target_rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
        ]);

        $requestedIds = array_values(array_unique(array_map('intval', $validated['ids'])));

        $count = PmbRegistration::query()
            ->whereIn('id', $requestedIds)
            ->where('status_pendaftaran', '!=', 'Sudah Masuk EMIS')
            ->whereNull('student_id')
            ->where(function ($q) {
                $q->where('sudah_daftar_ulang', true)
                    ->orWhere('status_pendaftaran', 'Daftar Ulang');
            })
            ->update([
                'target_rombel_id' => $validated['target_rombel_id'],
            ]);

        if ($count === 0) {
            return back()->withErrors([
                'plot' => 'Calon siswa yang dipilih belum berstatus Daftar Ulang. Selesaikan verifikasi Daftar Ulang terlebih dahulu sebelum plotting kelas.',
            ]);
        }

        $skipped = count($requestedIds) - $count;
        $skipSuffix = $skipped > 0 ? " ({$skipped} siswa dilewati karena belum Daftar Ulang atau sudah masuk EMIS)." : '';

        if ($validated['target_rombel_id']) {
            $rombel = Rombel::find($validated['target_rombel_id']);

            app(ActivityNotificationService::class)->notifySuperadmins(
                'sorting',
                "Plotting Kelas {$rombel?->kode}",
                "{$count} calon siswa Daftar Ulang dipetakan ke Kelas {$rombel?->kode}.",
                '/pmb/admin/sorting-kelas',
            );

            return back()->with('success', "{$count} calon siswa berhasil dipetakan ke Kelas {$rombel?->kode}.{$skipSuffix}");
        }

        return back()->with('success', "Plotting kelas untuk {$count} calon siswa berhasil dikosongkan.{$skipSuffix}");
    }

    /**
     * Auto-Plotting Seimbang (Snake Draft) berdasarkan Jenis Kelamin (L/P) & Asal Sekolah.
     * Hanya berlaku bagi calon siswa yang sudah berstatus Daftar Ulang.
     */
    public function autoPlot(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pmb_registrations,id'],
            'rombel_ids' => ['required', 'array', 'min:1'],
            'rombel_ids.*' => ['integer', 'exists:rombels,id'],
        ], [
            'rombel_ids.required' => 'Pilih minimal satu Rombel tujuan untuk Auto-Plotting.',
        ]);

        $requestedIds = array_values(array_unique(array_map('intval', $validated['ids'])));
        $rombelIds = array_values(array_unique(array_map('intval', $validated['rombel_ids'])));
        $rombelCount = count($rombelIds);

        // Urutkan berdasarkan Jenis Kelamin lalu Asal Sekolah agar sebaran L/P dan RA/TK rata di setiap kelas
        $students = PmbRegistration::query()
            ->whereIn('id', $requestedIds)
            ->where('status_pendaftaran', '!=', 'Sudah Masuk EMIS')
            ->whereNull('student_id')
            ->where(function ($q) {
                $q->where('sudah_daftar_ulang', true)
                    ->orWhere('status_pendaftaran', 'Daftar Ulang');
            })
            ->orderBy('jk')
            ->orderBy('asal_sekolah')
            ->orderBy('tgl_lahir')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors([
                'plot' => 'Tidak ada siswa berstatus Daftar Ulang yang dapat di-auto-plot. Pastikan siswa sudah Daftar Ulang terlebih dahulu.',
            ]);
        }

        $idx = 0;
        foreach ($students as $student) {
            // Pola zigzag (snake distribution) agar umur & asal sekolah benar-benar seimbang
            $round = intdiv($idx, $rombelCount);
            $posInRound = $idx % $rombelCount;
            $targetIndex = ($round % 2 === 0) ? $posInRound : ($rombelCount - 1 - $posInRound);

            $student->update([
                'target_rombel_id' => $rombelIds[$targetIndex],
            ]);
            $idx++;
        }

        $skipped = count($requestedIds) - $idx;
        $skipSuffix = $skipped > 0 ? " ({$skipped} siswa dilewati karena belum Daftar Ulang atau sudah masuk EMIS)." : '';

        app(ActivityNotificationService::class)->notifySuperadmins(
            'sorting',
            'Auto-Plotting Rombel Selesai',
            "{$idx} calon siswa Daftar Ulang disebar seimbang ke {$rombelCount} rombel.",
            '/pmb/admin/sorting-kelas',
        );

        return back()->with('success', "Auto-Plotting selesai! {$idx} calon siswa disebar seimbang ke {$rombelCount} rombel.{$skipSuffix}");
    }

    /**
     * Kirim / Promosi Massal 1-Klik ke Buku Induk EMIS (tabel `students`).
     */
    public function syncToEmis(Request $request, PmbToEmisSyncService $syncService): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:pmb_registrations,id'],
        ]);

        $result = $syncService->syncMany($validated['ids']);

        if ($result['synced'] === 0) {
            $detail = $result['reasons'][0] ?? 'Pastikan siswa sudah berstatus Daftar Ulang dan sudah dipetakan ke Rombel.';

            return back()->withErrors([
                'sync' => "0 siswa berhasil dikirim ke EMIS. {$detail}",
            ]);
        }

        $msg = "Berhasil memindahkan {$result['synced']} siswa ke Buku Induk EMIS 4.0!";
        if ($result['skipped'] > 0) {
            $msg .= " ({$result['skipped']} dilewati. Contoh: " . ($result['reasons'][0] ?? '-') . ')';
        }

        app(ActivityNotificationService::class)->notifySuperadmins(
            'emis_sync',
            "Sinkron EMIS Berhasil ({$result['synced']} Siswa)",
            "{$result['synced']} siswa PMB resmi dipindahkan ke Buku Induk EMIS 4.0.",
            '/emis/siswa',
        );

        return back()->with('success', $msg);
    }
}