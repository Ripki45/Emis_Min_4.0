<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\SaveGuruRequest;
use App\Models\Guru;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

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
        ]);

        $imported = 0;
        $skipped = 0;
        $firstSkipReason = null;

        foreach ($validated['rows'] as $idx => $rawRow) {
            if (! is_array($rawRow)) {
                $skipped++;
                continue;
            }

            $row = $this->normalizeRowKeys($rawRow);

            $rawNama = $this->pickValue($row, ['NAMA_LENGKAP', 'NAMA', 'NAMA_GURU', 'NAMA_GTK']);
            $rawNik = $this->pickValue($row, ['NIK', 'NIK_GURU', 'NIK_GTK']);

            $nama = mb_substr(strtoupper(trim((string) ($rawNama ?? ''))), 0, 255);
            $nik = $this->extractDigits($rawNik);

            if ($nama === '' || strlen($nik) !== 16) {
                $skipped++;
                if ($firstSkipReason === null) {
                    $headersFound = implode(', ', array_slice(array_keys($row), 0, 8));
                    $firstSkipReason = sprintf(
                        'Baris %d dilewati: Nama="%s", NIK="%s" (%d digit). Header terbaca: [%s]',
                        $idx + 1,
                        $nama,
                        (string) ($rawNik ?? ''),
                        strlen($nik),
                        $headersFound
                    );
                }
                continue;
            }

            $jkRaw = strtoupper(trim((string) ($this->pickValue($row, ['JENIS_KELAMIN', 'JK', 'L_P']) ?? 'L')));

            try {
                Guru::updateOrCreate(
                    ['nik' => $nik],
                    [
                        'gelar_depan' => $this->nullableStr($this->pickValue($row, ['GELAR_DEPAN']), 30),
                        'nama' => $nama,
                        'gelar_belakang' => $this->nullableStr($this->pickValue($row, ['GELAR_BELAKANG']), 50),
                        'no_kk' => $this->nullableDigits($this->pickValue($row, ['NO_KK', 'KK']), 16),
                        'jk' => str_starts_with($jkRaw, 'P') ? 'P' : 'L',
                        'agama' => $this->defaultStr($this->pickValue($row, ['AGAMA']), 'Islam', 30),
                        'tempat_lahir' => $this->nullableStr($this->pickValue($row, ['TEMPAT_LAHIR']), 100),
                        'tgl_lahir' => $this->normalizeDate($this->pickValue($row, ['TANGGAL_LAHIR', 'TGL_LAHIR'])),
                        'nama_ibu' => $this->nullableStr($this->pickValue($row, ['NAMA_IBU_KANDUNG', 'NAMA_IBU']), 255),
                        'status_nikah' => $this->defaultStr($this->pickValue($row, ['STATUS_PERKAWINAN', 'STATUS_NIKAH']), 'Kawin', 30),
                        'hp' => $this->nullableStr($this->pickValue($row, ['NO_HP', 'HP', 'NO_HP_WA']), 30),
                        'email' => $this->nullableStr($this->pickValue($row, ['EMAIL']), 255),
                        'alamat' => $this->nullableStr($this->pickValue($row, ['ALAMAT', 'ALAMAT_LENGKAP']), 1000),
                        'pegid' => $this->nullableStr($this->pickValue($row, ['PEGID', 'PEG_ID']), 30),
                        'npk' => $this->nullableStr($this->pickValue($row, ['NPK']), 30),
                        'nuptk' => $this->nullableDigits($this->pickValue($row, ['NUPTK']), 20),
                        'nip' => $this->nullableDigits($this->pickValue($row, ['NIP']), 25),
                        'status_pegawai' => $this->defaultStr($this->pickValue($row, ['STATUS_PEGAWAI', 'STATUS_KEPEGAWAIAN']), 'GTT / Honorer', 50),
                        'jenis_ptk' => $this->defaultStr($this->pickValue($row, ['JENIS_PTK', 'JABATAN']), 'Guru Kelas MI', 60),
                        'golongan' => $this->defaultStr($this->pickValue($row, ['GOLONGAN', 'PANGKAT_GOLONGAN']), '-', 30),
                        'tmt_awal' => $this->normalizeDate($this->pickValue($row, ['TMT_AWAL'])),
                        'tmt_madrasah' => $this->normalizeDate($this->pickValue($row, ['TMT_MADRASAH'])),
                        'inpassing' => $this->defaultStr($this->pickValue($row, ['INPASSING']), 'Belum', 20),
                        'status_aktif' => $this->defaultStr($this->pickValue($row, ['STATUS_AKTIF', 'STATUS']), 'Aktif', 30),
                        'no_sk' => $this->nullableStr($this->pickValue($row, ['NO_SK']), 255),
                        'pendidikan' => $this->defaultStr($this->pickValue($row, ['PENDIDIKAN_TERAKHIR', 'PENDIDIKAN']), 'D4/S1', 30),
                        'prodi' => $this->nullableStr($this->pickValue($row, ['PROGRAM_STUDI', 'PRODI']), 255),
                        'kampus' => $this->nullableStr($this->pickValue($row, ['PERGURUAN_TINGGI', 'KAMPUS']), 255),
                        'tahun_lulus' => $this->nullableDigits($this->pickValue($row, ['TAHUN_LULUS']), 4),
                        'status_sertifikasi' => $this->defaultStr($this->pickValue($row, ['STATUS_SERTIFIKASI']), 'Belum Sertifikasi', 30),
                        'nrg' => $this->nullableStr($this->pickValue($row, ['NRG']), 30),
                        'no_serdik' => $this->nullableStr($this->pickValue($row, ['NO_SERTIFIKAT_PENDIDIK', 'NO_SERDIK']), 50),
                        'mapel_sertifikasi' => $this->nullableStr($this->pickValue($row, ['BIDANG_STUDI_SERTIFIKASI', 'MAPEL_SERTIFIKASI']), 255),
                        'tahun_sertifikasi' => $this->nullableDigits($this->pickValue($row, ['TAHUN_SERTIFIKASI']), 4),
                        'satminkal' => $this->defaultStr($this->pickValue($row, ['SATMINKAL']), 'Satminkal (Induk)', 40),
                        'mapel_utama' => $this->nullableStr($this->pickValue($row, ['MAPEL_UTAMA']), 255),
                        'jtm' => min(100, max(0, (int) ($this->pickValue($row, ['JTM_PER_MINGGU', 'JTM']) ?? 0))),
                        'tugas_tambahan' => $this->defaultStr($this->pickValue($row, ['TUGAS_TAMBAHAN']), 'Tidak Ada', 255),
                        'rekening' => $this->nullableStr($this->pickValue($row, ['REKENING_TPG', 'REKENING']), 255),
                        'npwp' => $this->nullableStr($this->pickValue($row, ['NPWP']), 40),
                    ]
                );
                $imported++;
            } catch (Throwable $e) {
                $skipped++;
                Log::warning('Import GTK gagal pada baris ' . ($idx + 1) . ': ' . $e->getMessage());
                if ($firstSkipReason === null) {
                    $firstSkipReason = 'Baris ' . ($idx + 1) . ' gagal disimpan: ' . $e->getMessage();
                }
            }
        }

        if ($imported === 0) {
            Log::warning('Import GTK menghasilkan 0 data. Detail: ' . ($firstSkipReason ?? 'Tidak diketahui'));

            return back()->withErrors([
                'import' => '0 data GTK berhasil diimpor. ' . ($firstSkipReason ?? 'Periksa format kolom Nama dan NIK (16 digit).'),
            ]);
        }

        $msg = "Berhasil mengimpor {$imported} data GTK.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati. Contoh: {$firstSkipReason})";
        }

        return back()->with('success', $msg);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRowKeys(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            $clean = strtoupper(trim((string) $key));
            $clean = preg_replace('/[\s\-\/]+/', '_', $clean) ?? $clean;
            $normalized[$clean] = $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $keys
     */
    private function pickValue(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && trim((string) $row[$key]) !== '') {
                return $row[$key];
            }
        }

        return null;
    }

    private function extractDigits(mixed $value): string
    {
        $str = trim((string) $value);
        if ($str === '') {
            return '';
        }
        if (is_numeric($str) && stripos($str, 'e') !== false) {
            $str = number_format((float) $str, 0, '', '');
        }

        return preg_replace('/\D/', '', $str) ?? '';
    }

    private function nullableStr(mixed $value, int $maxLength = 255): ?string
    {
        $str = trim((string) $value);

        return $str === '' ? null : mb_substr($str, 0, $maxLength);
    }

    private function nullableDigits(mixed $value, int $maxLength): ?string
    {
        $digits = $this->extractDigits($value);

        return $digits === '' ? null : substr($digits, 0, $maxLength);
    }

    private function defaultStr(mixed $value, string $default, int $maxLength = 255): string
    {
        $str = trim((string) $value);

        return $str === '' ? $default : mb_substr($str, 0, $maxLength);
    }

    private function normalizeDate(mixed $value): ?string
    {
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        if (is_numeric($str) && (float) $str > 15000 && (float) $str < 80000) {
            return gmdate('Y-m-d', ((int) $str - 25569) * 86400);
        }
        $ts = strtotime($str);

        return $ts ? date('Y-m-d', $ts) : null;
    }
}