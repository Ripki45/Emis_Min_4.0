<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\StoreMutasiKeluarRequest;
use App\Models\MadrasahProfile;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MutasiController extends Controller
{
    /**
     * Kolom yang diperlukan untuk daftar mutasi, ekspor Excel, dan Surat Pindah.
     *
     * @var array<int, string>
     */
    private const STUDENT_COLUMNS = [
        'id',
        'nama',
        'nisn',
        'jk',
        'agama',
        'kewarganegaraan',
        'tempat_lahir',
        'tgl_lahir',
        'tingkat',
        'rombel',
        'status_siswa',
        'jenis_pendaftaran',
        'tgl_masuk',
        'asal_sekolah',
        'ayah_nama',
        'ibu_nama',
        'keluar_dari_madrasah',
        'tgl_keluar',
        'no_seri_ijazah_madrasah',
        'sekolah_tujuan',
        'keterangan_keluar',
    ];

    public function index(): Response
    {
        $activeStudents = Student::query()
            ->where('status_siswa', 'Aktif')
            ->orderBy('rombel')
            ->orderBy('nama')
            ->get(self::STUDENT_COLUMNS);

        $mutasiMasuk = Student::query()
            ->where('jenis_pendaftaran', 'Pindahan')
            ->orderByDesc('tgl_masuk')
            ->orderBy('nama')
            ->get(self::STUDENT_COLUMNS);

        $mutasiKeluar = Student::query()
            ->where('status_siswa', '!=', 'Aktif')
            ->orderByDesc('tgl_keluar')
            ->orderBy('nama')
            ->get(self::STUDENT_COLUMNS);

        return Inertia::render('emis/Mutasi/Index', [
            'activeStudents' => $activeStudents,
            'mutasiMasuk' => $mutasiMasuk,
            'mutasiKeluar' => $mutasiKeluar,
            'profile' => MadrasahProfile::current(),
            'stats' => [
                'masuk' => $mutasiMasuk->count(),
                'keluar' => $mutasiKeluar->where('status_siswa', 'Mutasi Keluar')->count(),
                'lulus' => $mutasiKeluar->where('status_siswa', 'Lulus')->count(),
                'putus' => $mutasiKeluar->where('status_siswa', 'Putus Sekolah')->count(),
            ],
        ]);
    }

    public function storeKeluar(StoreMutasiKeluarRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $student = Student::findOrFail($data['student_id']);

        $alasan = $data['alasan'];
        $statusSiswa = match ($alasan) {
            'Lulus' => 'Lulus',
            'Putus Sekolah' => 'Putus Sekolah',
            default => 'Mutasi Keluar',
        };

        $student->update([
            'keluar_dari_madrasah' => $alasan,
            'status_siswa' => $statusSiswa,
            'tgl_keluar' => $data['tgl_keluar'] ?: now()->toDateString(),
            'no_seri_ijazah_madrasah' => $data['no_surat'] ?: null,
            'sekolah_tujuan' => $data['sekolah_tujuan'] ?: null,
            'keterangan_keluar' => $data['keterangan'] ?: null,
        ]);

        return back()->with('success', "Mutasi keluar untuk {$student->nama} berhasil dicatat.");
    }
}