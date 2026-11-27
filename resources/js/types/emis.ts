export type GuruItem = {
    id: number;
    gelar_depan: string | null;
    nama: string;
    gelar_belakang: string | null;
    nama_lengkap_gelar: string;
    nik: string;
    no_kk: string | null;
    jk: "L" | "P";
    agama: string | null;
    tempat_lahir: string | null;
    tgl_lahir: string | null;
    nama_ibu: string | null;
    status_nikah: string | null;
    hp: string | null;
    email: string | null;
    alamat: string | null;
    pegid: string | null;
    npk: string | null;
    nuptk: string | null;
    nip: string | null;
    status_pegawai: string;
    jenis_ptk: string;
    golongan: string | null;
    tmt_awal: string | null;
    tmt_madrasah: string | null;
    inpassing: string | null;
    status_aktif: string;
    no_sk: string | null;
    pendidikan: string;
    prodi: string | null;
    kampus: string | null;
    tahun_lulus: string | null;
    status_sertifikasi: string;
    nrg: string | null;
    no_serdik: string | null;
    mapel_sertifikasi: string | null;
    tahun_sertifikasi: string | null;
    satminkal: string | null;
    mapel_utama: string | null;
    jtm: number;
    tugas_tambahan: string | null;
    rekening: string | null;
    npwp: string | null;
};
export type GuruOption = {
    id: number;
    nama_lengkap_gelar: string;
};

export type RombelItem = {
    id: number;
    tingkat: string;
    kode: string;
    wali_guru_id: number | null;
    wali_nama: string | null;
    active_students_count: number;
    total_students_count: number;
};

export type RombelStudentItem = {
    id: number;
    nama: string;
    nisn: string;
    jk: "L" | "P";
    tingkat: string;
    rombel: string | null;
    rombel_id: number | null;
};
export type MadrasahProfileData = {
    id: number;
    nama_madrasah: string;
    tahun_pelajaran: string;
    nsm: string | null;
    npsn: string | null;
    kemenag_kab: string | null;
    alamat: string | null;
    tempat_surat: string | null;
    website: string | null;
    email: string | null;
    kepala_nama: string | null;
    kepala_nip: string | null;
    operator_nama: string | null;
    operator_hp: string | null;
    logo_kiri_url: string | null;
    logo_kanan_url: string | null;
};

export type RombelOption = {
    id: number;
    tingkat: string;
    kode: string;
    wali_nama: string | null;
};

export type StudentItem = {
    id: number;
    foto: string | null;
    foto_url: string | null;
    nis_lokal: string | null;
    nisn: string;
    nik: string;
    no_kk: string | null;
    nama: string;
    tempat_lahir: string | null;
    tgl_lahir: string | null;
    jk: "L" | "P";
    agama: string | null;
    kewarganegaraan: string | null;
    anak_ke: number | null;
    jml_saudara: number | null;
    hp_siswa: string | null;
    hobi: string | null;
    cita_cita: string | null;
    rombel_id: number | null;
    tingkat: string;
    rombel: string | null;
    rombel_masuk: string | null;
    status_siswa: string;
    tgl_masuk: string | null;
    jenis_pendaftaran: string;
    asal_sekolah: string | null;
    npsn_asal: string | null;
    no_ijazah_asal: string | null;
    no_un_sebelumnya: string | null;
    tempat_tinggal: string | null;
    nsp_pesantren: string | null;
    nama_pondok: string | null;
    alamat_jalan: string | null;
    rt: string | null;
    rw: string | null;
    desa: string | null;
    kecamatan: string | null;
    kabupaten: string | null;
    provinsi: string | null;
    kode_pos: string | null;
    jarak: string | null;
    transportasi: string | null;
    waktu_tempuh: string | null;
    ayah_nama: string | null;
    ayah_status: string | null;
    ayah_nik: string | null;
    ayah_ttl: string | null;
    ayah_pendidikan: string | null;
    ayah_pekerjaan: string | null;
    ayah_penghasilan: string | null;
    ibu_nama: string | null;
    ibu_status: string | null;
    ibu_nik: string | null;
    ibu_ttl: string | null;
    ibu_pendidikan: string | null;
    ibu_pekerjaan: string | null;
    ibu_penghasilan: string | null;
    ortu_hp: string | null;
    wali_nama: string | null;
    wali_nik: string | null;
    wali_pekerjaan: string | null;
    wali_penghasilan: string | null;
    wali_hubungan: string | null;
    wali_hp: string | null;
    status_pip: string;
    no_kip: string | null;
    rek_pip: string | null;
    nama_rek_pip: string | null;
    status_pkh: string;
    no_pkh: string | null;
    status_kks: string;
    no_kks: string | null;
    tb: number | null;
    bb: number | null;
    lingkar_kepala: number | null;
    gol_darah: string | null;
    disabilitas: string | null;
    keluar_dari_madrasah: string;
    tgl_keluar: string | null;
    no_seri_ijazah_madrasah: string | null;
    sekolah_tujuan: string | null;
    keterangan_keluar: string | null;
    emis_valid: boolean;
    emis_missing_fields: string[];
};
export type MutasiStudentItem = {
    id: number;
    nama: string;
    nisn: string;
    jk: "L" | "P";
    agama: string | null;
    kewarganegaraan: string | null;
    tempat_lahir: string | null;
    tgl_lahir: string | null;
    tingkat: string;
    rombel: string | null;
    status_siswa: string;
    jenis_pendaftaran: string;
    tgl_masuk: string | null;
    asal_sekolah: string | null;
    ayah_nama: string | null;
    ibu_nama: string | null;
    keluar_dari_madrasah: string;
    tgl_keluar: string | null;
    no_seri_ijazah_madrasah: string | null;
    sekolah_tujuan: string | null;
    keterangan_keluar: string | null;
};
export type RdmScoreMatrix = Record<string, Record<number, number>>;

export type RdmStudentItem = {
    id: number;
    nama: string;
    nisn: string;
    rombel: string | null;
    status_siswa: string;
    scores: RdmScoreMatrix;
};
export type DashboardMetrics = {
    total_students: number;
    aktif: number;
    l: number;
    p: number;
    pip: number;
    pip_pct: number;
    santri: number;
    keluar: number;
    valid_count: number;
    valid_pct: number;
    guru_aktif: number;
};

export type RombelDistributionItem = {
    kode: string;
    count: number;
    l: number;
    p: number;
};

export type StatusCompositionItem = {
    label: string;
    count: number;
    color: string;
};

export type IncompleteStudentItem = {
    id: number;
    nama: string;
    nisn: string | null;
    nik: string | null;
    status_siswa: string;
    rombel: string | null;
    missing: string[];
};

export type RekapRombelRow = {
    tingkat: string;
    kode: string;
    l: number;
    p: number;
    total: number;
    santri: number;
    pip: number;
    pkh: number;
};

export type RekapUsiaRow = {
    label: string;
    kelas: Record<string, { l: number; p: number }>;
    total_l: number;
    total_p: number;
    jumlah: number;
    persen: number;
};

export type RekapMiniItem = {
    label: string;
    count: number;
};

export type RekapGuruRow = {
    status: string;
    l: number;
    p: number;
    jumlah: number;
    sudah_sertifikasi: number;
    belum_sertifikasi: number;
    persen_sertifikasi: number;
};
export type StudentWithRdmItem = StudentItem & {
    scores: RdmScoreMatrix;
};
export type PublicStudentSemesterAvg = {
    semester: number;
    kelas: number;
    avg: number | null;
};

export type PublicStudentSummary = {
    foto_url: string | null;
    nama: string;
    status_siswa: string;
    nisn: string;
    nis_lokal: string | null;
    rombel: string | null;
    jk: "L" | "P";
    tempat_lahir: string | null;
    tgl_lahir: string | null;
    asal_sekolah: string | null;
    tgl_masuk: string | null;
    ayah_nama: string | null;
    ibu_nama: string | null;
    status_pip: string;
    no_kip: string | null;
    alamat_ringkas: string;
    tgl_keluar: string | null;
    no_seri_ijazah_madrasah: string | null;
    sekolah_tujuan: string | null;
    rdm_semesters: PublicStudentSemesterAvg[];
    rdm_overall: number | null;
};
