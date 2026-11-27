<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\SaveGuruRequest;
use App\Models\Guru;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuruController extends Controller
{
    public const STATUS_PEGAWAI_LIST = [
        'PNS',
        'PPPK',
        'GTY',
        'GTT / Honorer',
        'Tenaga Kependidikan',
    ];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $statusPegawai = (string) $request->string('status_pegawai', 'all');
        $sertifikasi = (string) $request->string('status_sertifikasi', 'all');

        $query = Guru::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('npk', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%")
                    ->orWhere('pegid', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('mapel_utama', 'like', "%{$search}%");
            });
        }

        if ($statusPegawai !== '' && $statusPegawai !== 'all') {
            $query->where('status_pegawai', $statusPegawai);
        }

        if ($sertifikasi !== '' && $sertifikasi !== 'all') {
            $query->where('status_sertifikasi', $sertifikasi);
        }

        $gurus = $query
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        // Hitung statistik & rekapitulasi dari GTK Aktif
        $aktif = Guru::where('status_aktif', 'Aktif')->get();
        $lCount = $aktif->where('jk', 'L')->count();
        $pCount = $aktif->where('jk', 'P')->count();
        $asnCount = $aktif->whereIn('status_pegawai', ['PNS', 'PPPK'])->count();
        $sertCount = $aktif->where('status_sertifikasi', 'Sudah Sertifikasi')->count();
        $inpassingCount = $aktif->where('inpassing', 'Sudah')->count();
        $s1Count = $aktif->whereIn('pendidikan', ['D4/S1', 'S2', 'S3'])->count();

        $rekapRows = collect(self::STATUS_PEGAWAI_LIST)->map(function (string $status) use ($aktif) {
            $sub = $aktif->where('status_pegawai', $status);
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

        return Inertia::render('emis/Guru/Index', [
            'gurus' => $gurus,
            'filters' => [
                'search' => $search,
                'status_pegawai' => $statusPegawai,
                'status_sertifikasi' => $sertifikasi,
            ],
            'stats' => [
                'total_aktif' => $aktif->count(),
                'l' => $lCount,
                'p' => $pCount,
                'asn' => $asnCount,
                'non_asn' => $aktif->count() - $asnCount,
                'sertifikasi' => $sertCount,
                'inpassing' => $inpassingCount,
                'layak_s1' => $s1Count,
            ],
            'rekap' => $rekapRows,
            'statusPegawaiOptions' => self::STATUS_PEGAWAI_LIST,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('emis/Guru/Form', [
            'guru' => null,
        ]);
    }

    public function store(SaveGuruRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['nama'] = strtoupper(trim($data['nama']));
        $data['jtm'] = $data['jtm'] ?? 0;

        $guru = Guru::create($data);

        return redirect()
            ->route('emis.guru.index')
            ->with('success', "Data GTK {$guru->nama_lengkap_gelar} berhasil disimpan.");
    }

    public function edit(Guru $guru): Response
    {
        return Inertia::render('emis/Guru/Form', [
            'guru' => $guru,
        ]);
    }

    public function update(SaveGuruRequest $request, Guru $guru): RedirectResponse
    {
        $data = $request->validated();
        $data['nama'] = strtoupper(trim($data['nama']));
        $data['jtm'] = $data['jtm'] ?? 0;

        $guru->update($data);

        return redirect()
            ->route('emis.guru.index')
            ->with('success', "Data GTK {$guru->nama_lengkap_gelar} berhasil diperbarui.");
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        $nama = $guru->nama_lengkap_gelar;
        $guru->delete();

        return back()->with('success', "Data GTK {$nama} berhasil dihapus.");
    }

    public function exportJson(): JsonResponse
    {
        return response()->json([
            'gurus' => Guru::orderBy('nama')->get(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.NAMA_LENGKAP' => ['nullable', 'string'],
            'rows.*.NIK' => ['nullable'],
        ]);

        $imported = 0;
        $skipped = 0;

        foreach ($validated['rows'] as $row) {
            $nama = strtoupper(trim((string) ($row['NAMA_LENGKAP'] ?? '')));
            $nik = preg_replace('/\D/', '', (string) ($row['NIK'] ?? ''));

            if ($nama === '' || strlen($nik) !== 16) {
                $skipped++;
                continue;
            }

            $jkRaw = strtoupper(trim((string) ($row['JENIS_KELAMIN'] ?? 'L')));

            Guru::updateOrCreate(
                ['nik' => $nik],
                [
                    'gelar_depan' => trim((string) ($row['GELAR_DEPAN'] ?? '')) ?: null,
                    'nama' => $nama,
                    'gelar_belakang' => trim((string) ($row['GELAR_BELAKANG'] ?? '')) ?: null,
                    'no_kk' => trim((string) ($row['NO_KK'] ?? '')) ?: null,
                    'jk' => str_starts_with($jkRaw, 'P') ? 'P' : 'L',
                    'agama' => trim((string) ($row['AGAMA'] ?? 'Islam')) ?: 'Islam',
                    'tempat_lahir' => trim((string) ($row['TEMPAT_LAHIR'] ?? '')) ?: null,
                    'tgl_lahir' => $this->normalizeDate($row['TANGGAL_LAHIR'] ?? null),
                    'nama_ibu' => trim((string) ($row['NAMA_IBU_KANDUNG'] ?? '')) ?: null,
                    'status_nikah' => trim((string) ($row['STATUS_PERKAWINAN'] ?? 'Kawin')) ?: 'Kawin',
                    'hp' => trim((string) ($row['NO_HP'] ?? '')) ?: null,
                    'email' => trim((string) ($row['EMAIL'] ?? '')) ?: null,
                    'alamat' => trim((string) ($row['ALAMAT'] ?? '')) ?: null,
                    'pegid' => trim((string) ($row['PEGID'] ?? '')) ?: null,
                    'npk' => trim((string) ($row['NPK'] ?? '')) ?: null,
                    'nuptk' => trim((string) ($row['NUPTK'] ?? '')) ?: null,
                    'nip' => trim((string) ($row['NIP'] ?? '')) ?: null,
                    'status_pegawai' => trim((string) ($row['STATUS_PEGAWAI'] ?? 'GTT / Honorer')) ?: 'GTT / Honorer',
                    'jenis_ptk' => trim((string) ($row['JENIS_PTK'] ?? 'Guru Kelas MI')) ?: 'Guru Kelas MI',
                    'golongan' => trim((string) ($row['GOLONGAN'] ?? '-')) ?: '-',
                    'tmt_awal' => $this->normalizeDate($row['TMT_AWAL'] ?? null),
                    'tmt_madrasah' => $this->normalizeDate($row['TMT_MADRASAH'] ?? null),
                    'inpassing' => trim((string) ($row['INPASSING'] ?? 'Belum')) ?: 'Belum',
                    'status_aktif' => trim((string) ($row['STATUS_AKTIF'] ?? 'Aktif')) ?: 'Aktif',
                    'no_sk' => trim((string) ($row['NO_SK'] ?? '')) ?: null,
                    'pendidikan' => trim((string) ($row['PENDIDIKAN_TERAKHIR'] ?? 'D4/S1')) ?: 'D4/S1',
                    'prodi' => trim((string) ($row['PROGRAM_STUDI'] ?? '')) ?: null,
                    'kampus' => trim((string) ($row['PERGURUAN_TINGGI'] ?? '')) ?: null,
                    'tahun_lulus' => trim((string) ($row['TAHUN_LULUS'] ?? '')) ?: null,
                    'status_sertifikasi' => trim((string) ($row['STATUS_SERTIFIKASI'] ?? 'Belum Sertifikasi')) ?: 'Belum Sertifikasi',
                    'nrg' => trim((string) ($row['NRG'] ?? '')) ?: null,
                    'no_serdik' => trim((string) ($row['NO_SERTIFIKAT_PENDIDIK'] ?? '')) ?: null,
                    'mapel_sertifikasi' => trim((string) ($row['BIDANG_STUDI_SERTIFIKASI'] ?? '')) ?: null,
                    'tahun_sertifikasi' => trim((string) ($row['TAHUN_SERTIFIKASI'] ?? '')) ?: null,
                    'satminkal' => trim((string) ($row['SATMINKAL'] ?? 'Satminkal (Induk)')) ?: 'Satminkal (Induk)',
                    'mapel_utama' => trim((string) ($row['MAPEL_UTAMA'] ?? '')) ?: null,
                    'jtm' => (int) ($row['JTM_PER_MINGGU'] ?? 0),
                    'tugas_tambahan' => trim((string) ($row['TUGAS_TAMBAHAN'] ?? 'Tidak Ada')) ?: 'Tidak Ada',
                    'rekening' => trim((string) ($row['REKENING_TPG'] ?? '')) ?: null,
                    'npwp' => trim((string) ($row['NPWP'] ?? '')) ?: null,
                ]
            );

            $imported++;
        }

        $msg = "Berhasil mengimpor {$imported} data GTK.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati karena Nama kosong atau NIK tidak 16 digit).";
        }

        return back()->with('success', $msg);
    }

    private function normalizeDate(mixed $value): ?string
    {
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        $ts = strtotime($str);

        return $ts ? date('Y-m-d', $ts) : null;
    }
}