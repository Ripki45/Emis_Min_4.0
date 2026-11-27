import {
    ArrowLeftRight,
    Building2,
    ChartNoAxesCombined,
    FileSpreadsheet,
    GraduationCap,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    Package,
    Printer,
    Settings,
    ShoppingBag,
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
        label: "Overview",
        items: [
            {
                title: "Dashboard",
                href: "/dashboard",
                icon: LayoutGrid,
            },
            {
                title: "Analytics",
                href: "/analytics",
                icon: ChartNoAxesCombined,
                badge: "New",
            },
        ],
    },
    {
        label: "Store",
        items: [
            {
                title: "Orders",
                href: "/orders",
                icon: ShoppingBag,
            },
            {
                title: "Products",
                href: "/products",
                icon: Package,
            },
            {
                title: "Customers",
                href: "/customers",
                icon: Users,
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
