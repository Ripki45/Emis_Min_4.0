import {
    ArrowLeftRight,
    Building2,
    ShieldCheck,
    FileSpreadsheet,
    GraduationCap,
    Layers,
    LayoutDashboard,
    Printer,
    Settings,
    TableProperties,
    UserCheck,
    Users,
} from "@lucide/vue";
import type { NavItem } from "@/types";

export type NavGroup = {
    label: string;
    items: NavItem[];
};

export const navGroups: NavGroup[] = [
    {
        label: "Menu Utama EMIS MI",
        items: [
            {
                title: "Dashboard EMIS",
                href: "/emis/dashboard",
                icon: LayoutDashboard,
            },
            {
                title: "Data Induk Siswa MI",
                href: "/emis/siswa",
                icon: Users,
            },
            {
                title: "Rombel & Kenaikan",
                href: "/emis/rombel",
                icon: Layers,
            },
            {
                title: "Mutasi Masuk & Keluar",
                href: "/emis/mutasi",
                icon: ArrowLeftRight,
            },
            {
                title: "Data Guru (GTK)",
                href: "/emis/guru",
                icon: UserCheck,
            },
        ],
    },
    {
        label: "Laporan, RDM & Lembaga",
        items: [
            {
                title: "Rekapitulasi & Usia",
                href: "/emis/rekap",
                icon: TableProperties,
            },
            {
                title: "Nilai RDM (Smt 1-12)",
                href: "/emis/rdm",
                icon: GraduationCap,
            },
            {
                title: "Cetak Massal",
                href: "/emis/cetak-massal",
                icon: Printer,
            },
            {
                title: "Ekspor & Impor XLSX",
                href: "/emis/ekspor",
                icon: FileSpreadsheet,
            },
            {
                title: "Profil Madrasah",
                href: "/emis/profil",
                icon: Building2,
            },
        ],
    },
    {
        label: "PMB Madrasah",
        items: [
            {
                title: "Data Calon Siswa",
                href: "/pmb/admin/calon-siswa",
                icon: Users,
            },
            {
                title: "Sorting Perkelas & EMIS",
                href: "/pmb/admin/sorting-kelas",
                icon: Layers,
            },
            {
                title: "Master Sekolah & Jenis",
                href: "/pmb/admin/master-sekolah",
                icon: Building2,
            },
            {
                title: "Tampilan Depan PMB",
                href: "/pmb/admin/tampilan-depan",
                icon: Layers,
            },
            {
                title: "Manajemen Akun",
                href: "/pmb/admin/akun",
                icon: ShieldCheck,
            },
        ],
    },
    {
        label: "Workspace",
        items: [
            {
                title: "Settings",
                href: "/settings/profile",
                icon: Settings,
            },
        ],
    },
];
