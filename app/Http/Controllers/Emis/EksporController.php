<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MadrasahProfile;
use App\Models\RdmScore;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporController extends Controller
{
    /**
     * Header kolom standar EMIS 4.0 MI Kemenag RI.
     *
     * @var array<int, string>
     */
    public const EMIS_HEADERS = [
        'ID', 'STATUS_FOTO_3X4', 'NIS_LOKAL', 'NISN', 'NIK', 'NO_KK', 'NAMA_LENGKAP', 'TEMPAT_LAHIR', 'TANGGAL_LAHIR',
        'JENIS_KELAMIN', 'AGAMA', 'KEWARGANEGARAAN', 'ANAK_KE', 'JML_SAUDARA', 'NO_HP', 'HOBI', 'CITA_CITA',
        'TINGKAT_KELAS', 'NAMA_ROMBEL', 'STATUS_SISWA', 'TGL_MASUK', 'JENIS_PENDAFTARAN', 'ASAL_SEKOLAH',
        'NPSN_ASAL', 'NO_SERI_IJAZAH_ASAL', 'NO_UN_SEBELUMNYA',
        'JENIS_TEMPAT_TINGGAL', 'NSP_PESANTREN', 'NAMA_PESANTREN', 'ALAMAT_JALAN', 'RT', 'RW',
        'KELURAHAN_DESA', 'KECAMATAN', 'KABUPATEN_KOTA', 'PROVINSI', 'KODE_POS', 'JARAK_KE_MADRASAH',
        'TRANSPORTASI', 'WAKTU_TEMPUH',
        'NAMA_AYAH', 'STATUS_AYAH', 'NIK_AYAH', 'TTL_AYAH', 'PENDIDIKAN_AYAH', 'PEKERJAAN_AYAH', 'PENGHASILAN_AYAH',
        'NAMA_IBU', 'STATUS_IBU', 'NIK_IBU', 'TTL_IBU', 'PENDIDIKAN_IBU', 'PEKERJAAN_IBU', 'PENGHASILAN_IBU', 'ORTU_HP',
        'NAMA_WALI', 'NIK_WALI', 'PEKERJAAN_WALI', 'PENGHASILAN_WALI', 'HUBUNGAN_WALI', 'WALI_HP',
        'STATUS_PIP', 'NO_KIP', 'NO_REKENING_PIP', 'NAMA_REKENING_PIP', 'STATUS_PKH', 'NO_PKH', 'STATUS_KKS', 'NO_KKS',
        'TINGGI_BADAN', 'BERAT_BADAN', 'LINGKAR_KEPALA', 'GOLONGAN_DARAH', 'KEBUTUHAN_KHUSUS',
        'KELUAR_DARI_MADRASAH', 'TANGGAL_KELUAR', 'NO_SERI_IJAZAH_MADRASAH', 'SEKOLAH_TUJUAN', 'KETERANGAN_KELUAR',
    ];

    public function index(): Response
    {
        return Inertia::render('emis/Ekspor/Index', [
            'headers' => self::EMIS_HEADERS,
            'counts' => [
                'students' => Student::count(),
                'gurus' => Guru::count(),
                'rombels' => Rombel::count(),
                'rdm_scores' => RdmScore::count(),
            ],
        ]);
    }

    public function exportStudentsJson(): JsonResponse
    {
        return response()->json([
            'students' => Student::orderBy('rombel')->orderBy('nama')->get(),
        ]);
    }

    public function importStudents(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
        ]);

        $rombelsByKode = Rombel::all()->keyBy('kode');
        $imported = 0;
        $skipped = 0;

        foreach ($validated['rows'] as $r) {
            if (! is_array($r)) {
                $skipped++;
                continue;
            }

            $nama = mb_substr(strtoupper(trim((string) ($r['NAMA_LENGKAP'] ?? ''))), 0, 255);
            $nisn = preg_replace('/\D/', '', (string) ($r['NISN'] ?? '')) ?? '';
            $nik = preg_replace('/\D/', '', (string) ($r['NIK'] ?? '')) ?? '';

            if ($nama === '' || strlen($nisn) !== 10 || strlen($nik) !== 16) {
                $skipped++;
                continue;
            }

            // Cek kecocokan data lama dan hindari konflik unique NIK milik siswa lain
            $existing = Student::where('nisn', $nisn)->first();
            $nikOwner = Student::where('nik', $nik)->first();
            if ($nikOwner && (! $existing || $nikOwner->id !== $existing->id)) {
                $skipped++;
                continue;
            }

            $rawTingkat = trim((string) ($r['TINGKAT_KELAS'] ?? '1'));
            $tingkat = in_array($rawTingkat, ['1', '2', '3', '4', '5', '6'], true) ? $rawTingkat : '1';
            $rombelKode = mb_substr(strtoupper(trim((string) ($r['NAMA_ROMBEL'] ?? "{$tingkat}-A"))) ?: "{$tingkat}-A", 0, 20);
            $rombelRef = $rombelsByKode->get($rombelKode);
            $jkRaw = strtoupper(trim((string) ($r['JENIS_KELAMIN'] ?? 'L')));

            $payload = [
                'nis_lokal' => $this->nullableStr($r['NIS_LOKAL'] ?? null, 30),
                'nisn' => $nisn,
                'nik' => $nik,
                'no_kk' => $this->nullableDigits($r['NO_KK'] ?? null, 16),
                'nama' => $nama,
                'tempat_lahir' => $this->nullableStr($r['TEMPAT_LAHIR'] ?? null, 100),
                'tgl_lahir' => $this->normalizeDate($r['TANGGAL_LAHIR'] ?? null),
                'jk' => str_starts_with($jkRaw, 'P') ? 'P' : 'L',
                'agama' => $this->defaultStr($r['AGAMA'] ?? null, 'Islam', 30),
                'kewarganegaraan' => $this->defaultStr($r['KEWARGANEGARAAN'] ?? null, 'WNI', 10),
                'anak_ke' => min(99, max(1, (int) ($r['ANAK_KE'] ?? 1))),
                'jml_saudara' => min(99, max(0, (int) ($r['JML_SAUDARA'] ?? 0))),
                'hp_siswa' => $this->nullableStr($r['NO_HP'] ?? null, 30),
                'hobi' => $this->nullableStr($r['HOBI'] ?? null, 255),
                'cita_cita' => $this->nullableStr($r['CITA_CITA'] ?? null, 255),
                'rombel_id' => $rombelRef?->id,
                'tingkat' => $tingkat,
                'rombel' => $rombelKode,
                'rombel_masuk' => mb_substr($existing?->rombel_masuk ?? $rombelKode, 0, 20),
                'status_siswa' => $this->defaultStr($r['STATUS_SISWA'] ?? null, 'Aktif', 30),
                'tgl_masuk' => $this->normalizeDate($r['TGL_MASUK'] ?? null),
                'jenis_pendaftaran' => $this->defaultStr($r['JENIS_PENDAFTARAN'] ?? null, 'Siswa Baru', 30),
                'asal_sekolah' => $this->nullableStr($r['ASAL_SEKOLAH'] ?? null, 255),
                'npsn_asal' => $this->nullableStr($r['NPSN_ASAL'] ?? null, 20),
                'no_ijazah_asal' => $this->nullableStr($r['NO_SERI_IJAZAH_ASAL'] ?? null, 60),
                'no_un_sebelumnya' => $this->nullableStr($r['NO_UN_SEBELUMNYA'] ?? null, 60),
                'tempat_tinggal' => $this->defaultStr($r['JENIS_TEMPAT_TINGGAL'] ?? null, 'Bersama Orang Tua', 50),
                'nsp_pesantren' => $this->nullableStr($r['NSP_PESANTREN'] ?? null, 30),
                'nama_pondok' => $this->nullableStr($r['NAMA_PESANTREN'] ?? null, 255),
                'alamat_jalan' => $this->nullableStr($r['ALAMAT_JALAN'] ?? null, 255),
                'rt' => $this->nullableStr($r['RT'] ?? null, 10),
                'rw' => $this->nullableStr($r['RW'] ?? null, 10),
                'desa' => $this->nullableStr($r['KELURAHAN_DESA'] ?? null, 100),
                'kecamatan' => $this->nullableStr($r['KECAMATAN'] ?? null, 100),
                'kabupaten' => $this->nullableStr($r['KABUPATEN_KOTA'] ?? null, 100),
                'provinsi' => $this->nullableStr($r['PROVINSI'] ?? null, 100),
                'kode_pos' => $this->nullableStr($r['KODE_POS'] ?? null, 10),
                'jarak' => $this->nullableStr($r['JARAK_KE_MADRASAH'] ?? null, 60),
                'transportasi' => $this->nullableStr($r['TRANSPORTASI'] ?? null, 60),
                'waktu_tempuh' => $this->nullableStr($r['WAKTU_TEMPUH'] ?? null, 60),
                'ayah_nama' => $this->nullableStr($r['NAMA_AYAH'] ?? null, 255),
                'ayah_status' => $this->defaultStr($r['STATUS_AYAH'] ?? null, 'Masih Hidup', 30),
                'ayah_nik' => $this->nullableDigits($r['NIK_AYAH'] ?? null, 16),
                'ayah_ttl' => $this->nullableStr($r['TTL_AYAH'] ?? null, 100),
                'ayah_pendidikan' => $this->nullableStr($r['PENDIDIKAN_AYAH'] ?? null, 60),
                'ayah_pekerjaan' => $this->nullableStr($r['PEKERJAAN_AYAH'] ?? null, 80),
                'ayah_penghasilan' => $this->nullableStr($r['PENGHASILAN_AYAH'] ?? null, 80),
                'ibu_nama' => $this->nullableStr($r['NAMA_IBU'] ?? null, 255),
                'ibu_status' => $this->defaultStr($r['STATUS_IBU'] ?? null, 'Masih Hidup', 30),
                'ibu_nik' => $this->nullableDigits($r['NIK_IBU'] ?? null, 16),
                'ibu_ttl' => $this->nullableStr($r['TTL_IBU'] ?? null, 100),
                'ibu_pendidikan' => $this->nullableStr($r['PENDIDIKAN_IBU'] ?? null, 60),
                'ibu_pekerjaan' => $this->nullableStr($r['PEKERJAAN_IBU'] ?? null, 80),
                'ibu_penghasilan' => $this->nullableStr($r['PENGHASILAN_IBU'] ?? null, 80),
                'ortu_hp' => $this->nullableStr($r['ORTU_HP'] ?? null, 30),
                'wali_nama' => $this->nullableStr($r['NAMA_WALI'] ?? null, 255),
                'wali_nik' => $this->nullableDigits($r['NIK_WALI'] ?? null, 16),
                'wali_pekerjaan' => $this->nullableStr($r['PEKERJAAN_WALI'] ?? null, 80),
                'wali_penghasilan' => $this->nullableStr($r['PENGHASILAN_WALI'] ?? null, 80),
                'wali_hubungan' => $this->nullableStr($r['HUBUNGAN_WALI'] ?? null, 50),
                'wali_hp' => $this->nullableStr($r['WALI_HP'] ?? null, 30),
                'status_pip' => $this->defaultStr($r['STATUS_PIP'] ?? null, 'Tidak', 10),
                'no_kip' => $this->nullableStr($r['NO_KIP'] ?? null, 50),
                'rek_pip' => $this->nullableStr($r['NO_REKENING_PIP'] ?? null, 80),
                'nama_rek_pip' => $this->nullableStr($r['NAMA_REKENING_PIP'] ?? null, 255),
                'status_pkh' => $this->defaultStr($r['STATUS_PKH'] ?? null, 'Tidak', 10),
                'no_pkh' => $this->nullableStr($r['NO_PKH'] ?? null, 50),
                'status_kks' => $this->defaultStr($r['STATUS_KKS'] ?? null, 'Tidak', 10),
                'no_kks' => $this->nullableStr($r['NO_KKS'] ?? null, 50),
                'tb' => is_numeric($r['TINGGI_BADAN'] ?? null) ? min(300, max(0, (int) $r['TINGGI_BADAN'])) : null,
                'bb' => is_numeric($r['BERAT_BADAN'] ?? null) ? min(300, max(0, (int) $r['BERAT_BADAN'])) : null,
                'lingkar_kepala' => is_numeric($r['LINGKAR_KEPALA'] ?? null) ? min(150, max(0, (int) $r['LINGKAR_KEPALA'])) : null,
                'gol_darah' => $this->defaultStr($r['GOLONGAN_DARAH'] ?? null, 'Tidak Tahu', 15),
                'disabilitas' => $this->defaultStr($r['KEBUTUHAN_KHUSUS'] ?? null, 'Tidak Ada', 60),
                'keluar_dari_madrasah' => $this->defaultStr($r['KELUAR_DARI_MADRASAH'] ?? null, 'Masih Aktif', 50),
                'tgl_keluar' => $this->normalizeDate($r['TANGGAL_KELUAR'] ?? null),
                'no_seri_ijazah_madrasah' => $this->nullableStr($r['NO_SERI_IJAZAH_MADRASAH'] ?? null, 60),
                'sekolah_tujuan' => $this->nullableStr($r['SEKOLAH_TUJUAN'] ?? null, 255),
                'keterangan_keluar' => $this->nullableStr($r['KETERANGAN_KELUAR'] ?? null, 1000),
            ];

            try {
                if ($existing) {
                    $existing->update($payload);
                } else {
                    Student::create($payload);
                }
                $imported++;
            } catch (\Throwable) {
                $skipped++;
            }
        }

        $msg = "Berhasil mengimpor {$imported} data siswa dari Excel.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati karena tidak valid atau duplikat).";
        }

        return back()->with('success', $msg);
    }

    public function backupJson(): StreamedResponse
    {
        $students = Student::with('rdmScores')->orderBy('id')->get();
        $rdmScores = [];

        foreach ($students as $student) {
            foreach ($student->rdmScores as $score) {
                $rdmScores[] = [
                    'student_nisn' => $student->nisn,
                    'subject' => $score->subject,
                    'semester' => (int) $score->semester,
                    'score' => $score->score,
                ];
            }
        }

        $payload = [
            'version' => 'MIN1_CIAMIS_EMIS_4.0_LARAVEL_BACKUP',
            'exported_at' => now()->toIso8601String(),
            'madrasah_profile' => MadrasahProfile::current()->only([
                'nama_madrasah', 'tahun_pelajaran', 'nsm', 'npsn', 'kemenag_kab',
                'alamat', 'tempat_surat', 'website', 'email', 'kepala_nama',
                'kepala_nip', 'operator_nama', 'operator_hp',
            ]),
            'rombels' => Rombel::orderBy('tingkat')->orderBy('kode')->get(['tingkat', 'kode', 'wali_nama'])->toArray(),
            'gurus' => Guru::orderBy('nama')->get()->map(fn (Guru $g) => collect($g->getAttributes())->except(['id', 'created_at', 'updated_at'])->all())->values()->all(),
            'students' => $students->map(fn (Student $s) => collect($s->getAttributes())->except(['id', 'rombel_id', 'created_at', 'updated_at'])->all())->values()->all(),
            'rdm_scores' => $rdmScores,
        ];

        $filename = 'Backup_EMIS_MIN1_Ciamis_' . now()->format('Y-m-d') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function restoreJson(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $raw = file_get_contents($request->file('file')->getRealPath());
        $parsed = json_decode((string) $raw, true);

        if (! is_array($parsed)) {
            return back()->withErrors(['file' => 'Berkas backup JSON tidak valid.']);
        }

        $stats = ['gurus' => 0, 'rombels' => 0, 'students' => 0, 'rdm' => 0];

        DB::transaction(function () use ($parsed, &$stats) {
            // 1. Profil Madrasah (mendukung format Laravel snake_case & HTML camelCase)
            $prof = $parsed['madrasah_profile'] ?? $parsed['madrasahProfile'] ?? null;
            if (is_array($prof)) {
                MadrasahProfile::current()->update([
                    'nama_madrasah' => strtoupper($this->pick($prof, ['nama_madrasah', 'namaMadrasah'], 'MADRASAH IBTIDAIYAH NEGERI 1 CIAMIS')),
                    'tahun_pelajaran' => $this->pick($prof, ['tahun_pelajaran', 'tahunPelajaran'], '2026/2027 - Ganjil'),
                    'nsm' => $this->pick($prof, ['nsm']),
                    'npsn' => $this->pick($prof, ['npsn']),
                    'kemenag_kab' => $this->pick($prof, ['kemenag_kab', 'kemenagKab']),
                    'alamat' => $this->pick($prof, ['alamat']),
                    'tempat_surat' => $this->pick($prof, ['tempat_surat', 'tempatSurat'], 'Ciamis'),
                    'website' => $this->pick($prof, ['website']),
                    'email' => $this->pick($prof, ['email']),
                    'kepala_nama' => $this->pick($prof, ['kepala_nama', 'kepalaNama']),
                    'kepala_nip' => $this->pick($prof, ['kepala_nip', 'kepalaNip']),
                    'operator_nama' => $this->pick($prof, ['operator_nama', 'operatorNama']),
                    'operator_hp' => $this->pick($prof, ['operator_hp', 'operatorHp']),
                ]);
            }

            // 2. Guru & GTK
            $gurus = $parsed['gurus'] ?? [];
            if (is_array($gurus)) {
                foreach ($gurus as $g) {
                    if (! is_array($g)) {
                        continue;
                    }
                    $nik = preg_replace('/\D/', '', (string) $this->pick($g, ['nik'], ''));
                    $nama = strtoupper(trim((string) $this->pick($g, ['nama'], '')));
                    if ($nama === '' || strlen($nik) !== 16) {
                        continue;
                    }

                    Guru::updateOrCreate(
                        ['nik' => $nik],
                        [
                            'gelar_depan' => $this->pick($g, ['gelar_depan', 'gelarDepan']),
                            'nama' => $nama,
                            'gelar_belakang' => $this->pick($g, ['gelar_belakang', 'gelarBelakang']),
                            'no_kk' => $this->pick($g, ['no_kk', 'noKK']),
                            'jk' => $this->pick($g, ['jk'], 'L') === 'P' ? 'P' : 'L',
                            'agama' => $this->pick($g, ['agama'], 'Islam'),
                            'tempat_lahir' => $this->pick($g, ['tempat_lahir', 'tempatLahir']),
                            'tgl_lahir' => $this->normalizeDate($this->pick($g, ['tgl_lahir', 'tglLahir'])),
                            'nama_ibu' => $this->pick($g, ['nama_ibu', 'namaIbu']),
                            'status_nikah' => $this->pick($g, ['status_nikah', 'statusNikah'], 'Kawin'),
                            'hp' => $this->pick($g, ['hp']),
                            'email' => $this->pick($g, ['email']),
                            'alamat' => $this->pick($g, ['alamat']),
                            'pegid' => $this->pick($g, ['pegid']),
                            'npk' => $this->pick($g, ['npk']),
                            'nuptk' => $this->pick($g, ['nuptk']),
                            'nip' => $this->pick($g, ['nip']),
                            'status_pegawai' => $this->pick($g, ['status_pegawai', 'statusPegawai'], 'GTT / Honorer'),
                            'jenis_ptk' => $this->pick($g, ['jenis_ptk', 'jenisPtk'], 'Guru Kelas MI'),
                            'golongan' => $this->pick($g, ['golongan']),
                            'tmt_awal' => $this->normalizeDate($this->pick($g, ['tmt_awal', 'tmtAwal'])),
                            'tmt_madrasah' => $this->normalizeDate($this->pick($g, ['tmt_madrasah', 'tmtMadrasah'])),
                            'inpassing' => $this->pick($g, ['inpassing'], 'Belum'),
                            'status_aktif' => $this->pick($g, ['status_aktif', 'statusAktif'], 'Aktif'),
                            'no_sk' => $this->pick($g, ['no_sk', 'noSk']),
                            'pendidikan' => $this->pick($g, ['pendidikan'], 'D4/S1'),
                            'prodi' => $this->pick($g, ['prodi']),
                            'kampus' => $this->pick($g, ['kampus']),
                            'tahun_lulus' => $this->pick($g, ['tahun_lulus', 'tahunLulus']),
                            'status_sertifikasi' => $this->pick($g, ['status_sertifikasi', 'statusSertifikasi'], 'Belum Sertifikasi'),
                            'nrg' => $this->pick($g, ['nrg']),
                            'no_serdik' => $this->pick($g, ['no_serdik', 'noSerdik']),
                            'mapel_sertifikasi' => $this->pick($g, ['mapel_sertifikasi', 'mapelSertifikasi']),
                            'tahun_sertifikasi' => $this->pick($g, ['tahun_sertifikasi', 'tahunSertifikasi']),
                            'satminkal' => $this->pick($g, ['satminkal'], 'Satminkal (Induk)'),
                            'mapel_utama' => $this->pick($g, ['mapel_utama', 'mapelUtama']),
                            'jtm' => (int) ($g['jtm'] ?? 0),
                            'tugas_tambahan' => $this->pick($g, ['tugas_tambahan', 'tugasTambahan'], 'Tidak Ada'),
                            'rekening' => $this->pick($g, ['rekening']),
                            'npwp' => $this->pick($g, ['npwp']),
                        ]
                    );
                    $stats['gurus']++;
                }
            }

            // 3. Rombel
            $rombels = $parsed['rombels'] ?? $parsed['customRombels'] ?? [];
            if (is_array($rombels)) {
                foreach ($rombels as $r) {
                    if (! is_array($r) || empty($r['kode'])) {
                        continue;
                    }
                    $kode = strtoupper(trim((string) $r['kode']));
                    $tingkat = (string) ($r['tingkat'] ?? explode('-', $kode)[0] ?? '1');
                    Rombel::updateOrCreate(
                        ['kode' => $kode],
                        [
                            'tingkat' => $tingkat,
                            'wali_nama' => $this->pick($r, ['wali_nama', 'wali']),
                        ]
                    );
                    $stats['rombels']++;
                }
            }

            // 4. Siswa (mendukung array root lama maupun object.students)
            $rombelsByKode = Rombel::all()->keyBy('kode');
            $rawStudents = array_is_list($parsed) ? $parsed : ($parsed['students'] ?? []);
            $legacyIdMap = [];

            if (is_array($rawStudents)) {
                foreach ($rawStudents as $s) {
                    if (! is_array($s)) {
                        continue;
                    }
                    $nama = strtoupper(trim((string) $this->pick($s, ['nama'], '')));
                    $nisn = preg_replace('/\D/', '', (string) $this->pick($s, ['nisn'], ''));
                    $nik = preg_replace('/\D/', '', (string) $this->pick($s, ['nik'], ''));
                    if ($nama === '' || strlen($nisn) !== 10 || strlen($nik) !== 16) {
                        continue;
                    }

                    $existing = Student::where('nisn', $nisn)->first();
                    $nikOwner = Student::where('nik', $nik)->first();
                    if ($nikOwner && (! $existing || $nikOwner->id !== $existing->id)) {
                        continue;
                    }

                    $rombelKode = strtoupper(trim((string) $this->pick($s, ['rombel'], '1-A'))) ?: '1-A';
                    $rombelRef = $rombelsByKode->get($rombelKode);

                    $student = Student::updateOrCreate(
                        ['nisn' => $nisn],
                        [
                            'nik' => $nik,
                            'no_kk' => $this->pick($s, ['no_kk', 'noKK']),
                            'nis_lokal' => $this->pick($s, ['nis_lokal', 'nisLokal']),
                            'nama' => $nama,
                            'tempat_lahir' => $this->pick($s, ['tempat_lahir', 'tempatLahir']),
                            'tgl_lahir' => $this->normalizeDate($this->pick($s, ['tgl_lahir', 'tglLahir'])),
                            'jk' => $this->pick($s, ['jk'], 'L') === 'P' ? 'P' : 'L',
                            'agama' => $this->pick($s, ['agama'], 'Islam'),
                            'kewarganegaraan' => $this->pick($s, ['kewarganegaraan'], 'WNI'),
                            'anak_ke' => max(1, (int) ($s['anak_ke'] ?? $s['anakKe'] ?? 1)),
                            'jml_saudara' => max(0, (int) ($s['jml_saudara'] ?? $s['jmlSaudara'] ?? 0)),
                            'hp_siswa' => $this->pick($s, ['hp_siswa', 'hpSiswa']),
                            'hobi' => $this->pick($s, ['hobi']),
                            'cita_cita' => $this->pick($s, ['cita_cita', 'citaCita']),
                            'rombel_id' => $rombelRef?->id,
                            'tingkat' => (string) ($s['tingkat'] ?? '1'),
                            'rombel' => $rombelKode,
                            'rombel_masuk' => $this->pick($s, ['rombel_masuk', 'rombelMasuk'], $rombelKode),
                            'status_siswa' => $this->pick($s, ['status_siswa', 'statusSiswa'], 'Aktif'),
                            'tgl_masuk' => $this->normalizeDate($this->pick($s, ['tgl_masuk', 'tglMasuk'])),
                            'jenis_pendaftaran' => $this->pick($s, ['jenis_pendaftaran', 'jenisPendaftaran'], 'Siswa Baru'),
                            'asal_sekolah' => $this->pick($s, ['asal_sekolah', 'asalSekolah']),
                            'npsn_asal' => $this->pick($s, ['npsn_asal', 'npsnAsal']),
                            'no_ijazah_asal' => $this->pick($s, ['no_ijazah_asal', 'noIjazahAsal']),
                            'no_un_sebelumnya' => $this->pick($s, ['no_un_sebelumnya', 'noUnSebelumnya']),
                            'tempat_tinggal' => $this->pick($s, ['tempat_tinggal', 'tempatTinggal'], 'Bersama Orang Tua'),
                            'nsp_pesantren' => $this->pick($s, ['nsp_pesantren', 'nspPesantren']),
                            'nama_pondok' => $this->pick($s, ['nama_pondok', 'namaPondok']),
                            'alamat_jalan' => $this->pick($s, ['alamat_jalan', 'alamatJalan']),
                            'rt' => $this->pick($s, ['rt']),
                            'rw' => $this->pick($s, ['rw']),
                            'desa' => $this->pick($s, ['desa']),
                            'kecamatan' => $this->pick($s, ['kecamatan']),
                            'kabupaten' => $this->pick($s, ['kabupaten']),
                            'provinsi' => $this->pick($s, ['provinsi']),
                            'kode_pos' => $this->pick($s, ['kode_pos', 'kodePos']),
                            'jarak' => $this->pick($s, ['jarak']),
                            'transportasi' => $this->pick($s, ['transportasi']),
                            'waktu_tempuh' => $this->pick($s, ['waktu_tempuh', 'waktuTempuh']),
                            'ayah_nama' => $this->pick($s, ['ayah_nama', 'ayahNama']),
                            'ayah_status' => $this->pick($s, ['ayah_status', 'ayahStatus'], 'Masih Hidup'),
                            'ayah_nik' => $this->pick($s, ['ayah_nik', 'ayahNik']),
                            'ayah_ttl' => $this->pick($s, ['ayah_ttl', 'ayahTtl']),
                            'ayah_pendidikan' => $this->pick($s, ['ayah_pendidikan', 'ayahPendidikan']),
                            'ayah_pekerjaan' => $this->pick($s, ['ayah_pekerjaan', 'ayahPekerjaan']),
                            'ayah_penghasilan' => $this->pick($s, ['ayah_penghasilan', 'ayahPenghasilan']),
                            'ibu_nama' => $this->pick($s, ['ibu_nama', 'ibuNama']),
                            'ibu_status' => $this->pick($s, ['ibu_status', 'ibuStatus'], 'Masih Hidup'),
                            'ibu_nik' => $this->pick($s, ['ibu_nik', 'ibuNik']),
                            'ibu_ttl' => $this->pick($s, ['ibu_ttl', 'ibuTtl']),
                            'ibu_pendidikan' => $this->pick($s, ['ibu_pendidikan', 'ibuPendidikan']),
                            'ibu_pekerjaan' => $this->pick($s, ['ibu_pekerjaan', 'ibuPekerjaan']),
                            'ibu_penghasilan' => $this->pick($s, ['ibu_penghasilan', 'ibuPenghasilan']),
                            'ortu_hp' => $this->pick($s, ['ortu_hp', 'ortuHp']),
                            'wali_nama' => $this->pick($s, ['wali_nama', 'waliNama']),
                            'wali_nik' => $this->pick($s, ['wali_nik', 'waliNik']),
                            'wali_pekerjaan' => $this->pick($s, ['wali_pekerjaan', 'waliPekerjaan']),
                            'wali_penghasilan' => $this->pick($s, ['wali_penghasilan', 'waliPenghasilan']),
                            'wali_hubungan' => $this->pick($s, ['wali_hubungan', 'waliHubungan']),
                            'wali_hp' => $this->pick($s, ['wali_hp', 'waliHp']),
                            'status_pip' => $this->pick($s, ['status_pip', 'statusPip'], 'Tidak'),
                            'no_kip' => $this->pick($s, ['no_kip', 'noKip']),
                            'rek_pip' => $this->pick($s, ['rek_pip', 'rekPip']),
                            'nama_rek_pip' => $this->pick($s, ['nama_rek_pip', 'namaRekPip']),
                            'status_pkh' => $this->pick($s, ['status_pkh', 'statusPkh'], 'Tidak'),
                            'no_pkh' => $this->pick($s, ['no_pkh', 'noPkh']),
                            'status_kks' => $this->pick($s, ['status_kks', 'statusKks'], 'Tidak'),
                            'no_kks' => $this->pick($s, ['no_kks', 'noKks']),
                            'tb' => is_numeric($s['tb'] ?? null) ? (int) $s['tb'] : null,
                            'bb' => is_numeric($s['bb'] ?? null) ? (int) $s['bb'] : null,
                            'lingkar_kepala' => is_numeric($s['lingkar_kepala'] ?? $s['lingkarKepala'] ?? null)
                                ? (int) ($s['lingkar_kepala'] ?? $s['lingkarKepala'])
                                : null,
                            'gol_darah' => $this->pick($s, ['gol_darah', 'golDarah'], 'Tidak Tahu'),
                            'disabilitas' => $this->pick($s, ['disabilitas'], 'Tidak Ada'),
                            'keluar_dari_madrasah' => $this->pick($s, ['keluar_dari_madrasah', 'keluarDariMadrasah'], 'Masih Aktif'),
                            'tgl_keluar' => $this->normalizeDate($this->pick($s, ['tgl_keluar', 'tglKeluar'])),
                            'no_seri_ijazah_madrasah' => $this->pick($s, ['no_seri_ijazah_madrasah', 'noSeriIjazahMadrasah']),
                            'sekolah_tujuan' => $this->pick($s, ['sekolah_tujuan', 'sekolahTujuan']),
                            'keterangan_keluar' => $this->pick($s, ['keterangan_keluar', 'keteranganKeluar']),
                        ]
                    );

                    if (! empty($s['id'])) {
                        $legacyIdMap[(string) $s['id']] = $student->id;
                    }
                    $stats['students']++;
                }
            }

            // 5. Nilai RDM (format Laravel list `rdm_scores` atau format HTML map `rdmScores`)
            $studentsByNisn = Student::pluck('id', 'nisn');

            if (isset($parsed['rdm_scores']) && is_array($parsed['rdm_scores'])) {
                foreach ($parsed['rdm_scores'] as $row) {
                    $sid = $studentsByNisn[$row['student_nisn'] ?? ''] ?? null;
                    if (! $sid || empty($row['subject']) || ! isset($row['semester'], $row['score'])) {
                        continue;
                    }
                    RdmScore::updateOrCreate(
                        [
                            'student_id' => $sid,
                            'subject' => (string) $row['subject'],
                            'semester' => (int) $row['semester'],
                        ],
                        ['score' => (float) $row['score']]
                    );
                    $stats['rdm']++;
                }
            } elseif (isset($parsed['rdmScores']) && is_array($parsed['rdmScores'])) {
                foreach ($parsed['rdmScores'] as $legacyStudentId => $subjectsMap) {
                    $sid = $legacyIdMap[(string) $legacyStudentId] ?? null;
                    if (! $sid || ! is_array($subjectsMap)) {
                        continue;
                    }
                    foreach ($subjectsMap as $subject => $smtMap) {
                        if (! is_array($smtMap)) {
                            continue;
                        }
                        foreach ($smtMap as $smt => $val) {
                            if (! is_numeric($val)) {
                                continue;
                            }
                            RdmScore::updateOrCreate(
                                [
                                    'student_id' => $sid,
                                    'subject' => (string) $subject,
                                    'semester' => (int) $smt,
                                ],
                                ['score' => (float) $val]
                            );
                            $stats['rdm']++;
                        }
                    }
                }
            }
        });

        return back()->with(
            'success',
            "Restore JSON berhasil ({$stats['students']} siswa, {$stats['gurus']} GTK, {$stats['rombels']} rombel, {$stats['rdm']} nilai RDM)."
        );
    }

    public function clearData(): RedirectResponse
    {
        $photos = Student::whereNotNull('foto')->pluck('foto')->all();

        DB::transaction(function () {
            RdmScore::query()->delete();
            Student::query()->delete();
            Guru::query()->delete();
            Rombel::query()->update([
                'wali_guru_id' => null,
                'wali_nama' => null,
            ]);
        });

        foreach ($photos as $path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', 'Seluruh data siswa, nilai RDM, dan data GTK berhasil dikosongkan.');
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<int, string>  $keys
     */
    private function pick(array $source, array $keys, ?string $default = null): ?string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $source) && $source[$key] !== null && trim((string) $source[$key]) !== '') {
                return trim((string) $source[$key]);
            }
        }

        return $default;
    }

    private function nullableStr(mixed $value, int $maxLength = 255): ?string
    {
        $str = trim((string) $value);

        return $str === '' ? null : mb_substr($str, 0, $maxLength);
    }

    private function nullableDigits(mixed $value, int $maxLength): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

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
        // Tangani format tanggal angka serial Excel (contoh: 43569)
        if (is_numeric($str) && (float) $str > 15000 && (float) $str < 80000) {
            return gmdate('Y-m-d', ((int) $str - 25569) * 86400);
        }
        $ts = strtotime($str);

        return $ts ? date('Y-m-d', $ts) : null;
    }
}