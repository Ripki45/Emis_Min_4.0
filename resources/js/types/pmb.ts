export type MasterSchoolItem = {
    id: number;
    nama_sekolah: string;
    npsn: string | null;
    jenjang: string;
    alamat: string | null;
    desa: string | null;
    kecamatan: string | null;
    kepala_sekolah: string | null;
    no_hp: string | null;
    is_active: boolean;
    registrations_count?: number;
    users_count?: number;
};

export type PmbRegistrationTypeItem = {
    id: number;
    kode: string;
    nama: string;
    emis_mapping: "Siswa Baru" | "Pindahan";
    deskripsi: string | null;
    is_active: boolean;
    registrations_count?: number;
};

export type ManagedUserRole = "superadmin" | "admin_sekolah" | "orang_tua";

export type ManagedUserItem = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    role: ManagedUserRole;
    master_school_id: number | null;
    is_active: boolean;
    master_school?: {
        id: number;
        nama_sekolah: string;
        jenjang: string;
    } | null;
    pmb_registration?: {
        id: number;
        no_pendaftaran: string;
        nama: string;
    } | null;
};
