<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MadrasahProfile;
use App\Models\Rombel;
use App\Models\Student;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class RekapController extends Controller
{
    public function index(): Response
    {
        $students = Student::query()->get();
        $aktif = $students->where('status_siswa', 'Aktif');
        $aktifCount = $aktif->count();

        // 1. Rekapitulasi Siswa Aktif per Rombel MI
        $rombelCodes = Rombel::pluck('kode')
            ->merge($students->pluck('rombel')->filter())
            ->unique()
            ->sort(SORT_NATURAL)
            ->values();

        $rekapRombel = $rombelCodes->map(function (string $kode) use ($aktif) {
            $sub = $aktif->where('rombel', $kode);
            $tingkat = explode('-', $kode)[0] ?? $kode;

            return [
                'tingkat' => $tingkat,
                'kode' => $kode,
                'l' => $sub->where('jk', 'L')->count(),
                'p' => $sub->where('jk', 'P')->count(),
                'total' => $sub->count(),
                'santri' => $sub->where('tempat_tinggal', 'Pondok Pesantren')->count(),
                'pip' => $sub->where('status_pip', 'Ya')->count(),
                'pkh' => $sub->where('status_pkh', 'Ya')->count(),
            ];
        })->values();

        // 2. Rekapitulasi Kelompok Usia Siswa Aktif MI (<7 s.d. >12 Tahun, Kelas 1 - 6)
        $ageGroups = [
            ['label' => '< 7 Tahun', 'test' => fn (?int $age): bool => $age !== null && $age < 7],
            ['label' => '7 Tahun', 'test' => fn (?int $age): bool => $age === 7],
            ['label' => '8 Tahun', 'test' => fn (?int $age): bool => $age === 8],
            ['label' => '9 Tahun', 'test' => fn (?int $age): bool => $age === 9],
            ['label' => '10 Tahun', 'test' => fn (?int $age): bool => $age === 10],
            ['label' => '11 Tahun', 'test' => fn (?int $age): bool => $age === 11],
            ['label' => '12 Tahun', 'test' => fn (?int $age): bool => $age === 12],
            ['label' => '> 12 Tahun', 'test' => fn (?int $age): bool => $age !== null && $age > 12],
        ];

        $aktifWithAge = $aktif->map(function (Student $s) {
            $age = $s->tgl_lahir ? Carbon::parse($s->tgl_lahir)->age : null;
            $tingkat = (string) ($s->tingkat ?: explode('-', (string) $s->rombel)[0]);

            return [
                'jk' => $s->jk,
                'tingkat' => $tingkat,
                'age' => $age,
            ];
        });

        $rekapUsia = collect($ageGroups)->map(function (array $group) use ($aktifWithAge, $aktifCount) {
            $sub = $aktifWithAge->filter(fn (array $item) => $group['test']($item['age']));
            $kelas = [];

            foreach (['1', '2', '3', '4', '5', '6'] as $k) {
                $kSub = $sub->where('tingkat', $k);
                $kelas[$k] = [
                    'l' => $kSub->where('jk', 'L')->count(),
                    'p' => $kSub->where('jk', 'P')->count(),
                ];
            }

            $totalL = $sub->where('jk', 'L')->count();
            $totalP = $sub->where('jk', 'P')->count();
            $jumlah = $sub->count();

            return [
                'label' => $group['label'],
                'kelas' => $kelas,
                'total_l' => $totalL,
                'total_p' => $totalP,
                'jumlah' => $jumlah,
                'persen' => $aktifCount > 0 ? (int) round(($jumlah / $aktifCount) * 100) : 0,
            ];
        })->values();

        // Footer Total per Kelas 1 - 6 untuk tabel usia
        $usiaKelasTotals = [];
        foreach (['1', '2', '3', '4', '5', '6'] as $k) {
            $kSub = $aktifWithAge->where('tingkat', $k);
            $usiaKelasTotals[$k] = [
                'l' => $kSub->where('jk', 'L')->count(),
                'p' => $kSub->where('jk', 'P')->count(),
            ];
        }

        // 3A. Tempat Tinggal
        $rekapTinggal = [
            ['label' => 'Bersama Orang Tua', 'count' => $aktif->where('tempat_tinggal', 'Bersama Orang Tua')->count()],
            ['label' => 'Pondok Pesantren', 'count' => $aktif->where('tempat_tinggal', 'Pondok Pesantren')->count()],
            ['label' => 'Wali / Kos / Lainnya', 'count' => $aktif->whereNotIn('tempat_tinggal', ['Bersama Orang Tua', 'Pondok Pesantren'])->count()],
        ];

        // 3B. Jenjang Asal Sekolah (RA / TK / PAUD / Lainnya)
        $asalRa = $aktif->filter(fn (Student $s) => (bool) preg_match('/\bRA\b|RAUDHATUL/i', (string) $s->asal_sekolah))->count();
        $asalTk = $aktif->filter(fn (Student $s) => ! preg_match('/\bRA\b|RAUDHATUL/i', (string) $s->asal_sekolah)
            && (bool) preg_match('/\b(TK|PAUD)\b|TAMAN KANAK/i', (string) $s->asal_sekolah))->count();
        $asalLain = max(0, $aktifCount - $asalRa - $asalTk);

        $rekapAsal = [
            ['label' => 'Raudhatul Athfal (RA)', 'count' => $asalRa],
            ['label' => 'Taman Kanak-Kanak (TK / PAUD)', 'count' => $asalTk],
            ['label' => 'Langsung / Lainnya', 'count' => $asalLain],
        ];

        // 3C. Status Keaktifan
        $rekapStatus = [
            ['label' => 'Aktif', 'count' => $aktifCount],
            ['label' => 'Lulus MI', 'count' => $students->where('status_siswa', 'Lulus')->count()],
            ['label' => 'Mutasi Keluar', 'count' => $students->where('status_siswa', 'Mutasi Keluar')->count()],
            ['label' => 'Putus Sekolah', 'count' => $students->where('status_siswa', 'Putus Sekolah')->count()],
        ];

        // 4. Rekapitulasi Guru & GTK Aktif
        $guruAktif = Guru::where('status_aktif', 'Aktif')->get();
        $rekapGuru = collect(GuruController::STATUS_PEGAWAI_LIST)->map(function (string $status) use ($guruAktif) {
            $sub = $guruAktif->where('status_pegawai', $status);
            $jml = $sub->count();
            $sert = $sub->where('status_sertifikasi', 'Sudah Sertifikasi')->count();

            return [
                'status' => $status,
                'l' => $sub->where('jk', 'L')->count(),
                'p' => $sub->where('jk', 'P')->count(),
                'jumlah' => $jml,
                'sudah_sertifikasi' => $sert,
                'belum_sertifikasi' => $jml - $sert,
                'persen_sertifikasi' => $jml > 0 ? (int) round(($sert / $jml) * 100) : 0,
            ];
        })->values();

        return Inertia::render('emis/Rekap/Index', [
            'profile' => MadrasahProfile::current(),
            'totalAktif' => $aktifCount,
            'rekapRombel' => $rekapRombel,
            'rekapUsia' => $rekapUsia,
            'usiaKelasTotals' => $usiaKelasTotals,
            'rekapTinggal' => $rekapTinggal,
            'rekapAsal' => $rekapAsal,
            'rekapStatus' => $rekapStatus,
            'rekapGuru' => $rekapGuru,
        ]);
    }
}