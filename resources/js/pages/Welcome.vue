<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    ArrowRight,
    Building2,
    ExternalLink,
    FileSpreadsheet,
    GraduationCap,
    Layers,
    LayoutDashboard,
    Printer,
    Search,
    ShieldCheck,
    UserCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import NisnLookupCard from '@/components/emis/NisnLookupCard.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { login } from '@/routes';
import { dashboard as emisDashboard } from '@/routes/emis';
import { cekNisn as cekNisnRoute } from '@/routes/emis/public';
import type { MadrasahProfileData, PublicStudentSummary } from '@/types/emis';

const props = defineProps<{
    profile: MadrasahProfileData;
    searchedNisn: string;
    student: PublicStudentSummary | null;
    errorMessage: string | null;
}>();

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

const namaMadrasah = computed(
    () =>
        props.profile?.nama_madrasah ||
        'MADRASAH IBTIDAIYAH NEGERI 1 CIAMIS',
);
const kemenagKab = computed(
    () =>
        props.profile?.kemenag_kab ||
        'KANTOR KEMENTERIAN AGAMA KABUPATEN CIAMIS',
);
const nsm = computed(() => props.profile?.nsm || '111132070001');
const npsn = computed(() => props.profile?.npsn || '60708447');
const tahunPelajaran = computed(
    () => props.profile?.tahun_pelajaran || '2026/2027 - Ganjil',
);
const alamat = computed(
    () =>
        props.profile?.alamat ||
        'Jl. Raya Panjalu - Kawali Dusun Sukamaju Desa Maparah Kec. Panjalu Kab. Ciamis',
);

const modules = [
    {
        title: 'Data Induk Siswa MI',
        description:
            'Kelola data induk siswa sesuai standar 68 kolom EMIS 4.0 beserta validasi NIK, NISN, dan No. KK.',
        icon: Users,
        tone: 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300',
    },
    {
        title: 'Rombel & Kenaikan Kelas',
        description:
            'Atur rombongan belajar kelas 1–6 dan jalankan proses kenaikan kelas massal secara cepat.',
        icon: Layers,
        tone: 'bg-teal-500/12 text-teal-700 dark:text-teal-300',
    },
    {
        title: 'Mutasi Masuk & Keluar',
        description:
            'Pencatatan mutasi siswa aktif, lulus, dan pindah beserta cetak surat keterangan pindah resmi.',
        icon: ArrowLeftRight,
        tone: 'bg-amber-500/12 text-amber-700 dark:text-amber-300',
    },
    {
        title: 'Data Guru & GTK',
        description:
            'Pendataan pendidik dan tenaga kependidikan lengkap dengan NPK, NUPTK, PegID, NRG, dan JTM.',
        icon: UserCheck,
        tone: 'bg-sky-500/12 text-sky-700 dark:text-sky-300',
    },
    {
        title: 'Nilai RDM (Smt 1–12)',
        description:
            'Input, impor/ekspor Excel, dan rekap nilai Rapor Digital Madrasah untuk 13 mata pelajaran MI.',
        icon: GraduationCap,
        tone: 'bg-violet-500/12 text-violet-700 dark:text-violet-300',
    },
    {
        title: 'Cetak Massal & XLSX',
        description:
            'Cetak KTS, Buku Induk A4 dengan Kop Surat Kemenag, transkrip RDM, serta backup JSON & XLSX.',
        icon: Printer,
        tone: 'bg-rose-500/12 text-rose-700 dark:text-rose-300',
    },
];
</script>

<template>
    <Head title="Beranda EMIS 4.0" />

    <div
        class="relative flex min-h-svh flex-col overflow-hidden bg-background text-foreground"
    >
        <!-- Ambient background decoration -->
        <div
            class="pointer-events-none absolute inset-x-0 top-0 h-[440px] bg-gradient-to-b from-emerald-950/[0.06] via-emerald-500/[0.03] to-transparent dark:from-emerald-900/25 dark:via-emerald-950/10"
        />
        <div
            class="pointer-events-none absolute -top-24 right-1/4 size-96 rounded-full bg-emerald-500/10 blur-3xl dark:bg-emerald-500/15"
        />

        <!-- Top Navbar -->
        <header
            class="relative z-10 border-b border-border/70 bg-background/80 backdrop-blur-md"
        >
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3.5 sm:px-8"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 p-1.5 shadow-sm ring-1 ring-emerald-600/20 dark:bg-emerald-950/60 dark:ring-emerald-400/25"
                    >
                        <img
                            :src="
                                profile.logo_kiri_url ||
                                '/images/logo-kemenag.png'
                            "
                            alt="Logo Kementerian Agama RI"
                            class="size-full object-contain"
                        />
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold tracking-tight">
                                EMIS 4.0
                            </span>
                            <span
                                class="hidden rounded-full border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold tracking-wider text-emerald-700 uppercase sm:inline-block dark:text-emerald-300"
                            >
                                Kemenag RI
                            </span>
                        </div>
                        <p
                            class="truncate text-[11px] font-medium text-muted-foreground"
                        >
                            MIN 1 Ciamis
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <a
                        href="#cek-nisn"
                        class="hidden h-9 items-center gap-1.5 rounded-lg border border-border/80 bg-card px-3 text-xs font-semibold text-foreground transition hover:bg-accent sm:inline-flex"
                    >
                        <Search class="size-3.5 text-emerald-600" />
                        <span>Cek NISN</span>
                    </a>

                    <ThemeToggle />

                    <Link
                        v-if="isAuthenticated"
                        :href="emisDashboard()"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                    >
                        <LayoutDashboard class="size-4" />
                        <span>Dashboard EMIS</span>
                    </Link>

                    <Link
                        v-else
                        :href="login()"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                    >
                        <span>Masuk</span>
                        <ArrowRight class="size-4" />
                    </Link>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="relative z-10 flex-1">
            <!-- Hero Section -->
            <section class="mx-auto max-w-6xl px-5 pt-10 pb-8 sm:px-8 sm:pt-14">
                <div
                    class="grid items-center gap-8 rounded-3xl border border-border/80 bg-card/90 p-6 shadow-xl shadow-black/[0.03] sm:p-10 lg:grid-cols-12 dark:shadow-black/30"
                >
                    <div class="space-y-5 lg:col-span-7">
                        <div
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-600/25 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                        >
                            <ShieldCheck class="size-3.5" />
                            <span>{{ kemenagKab }}</span>
                        </div>

                        <div class="space-y-3">
                            <h1
                                class="text-3xl leading-tight font-bold tracking-tight sm:text-4xl"
                            >
                                Sistem Informasi Manajemen
                                <span
                                    class="text-emerald-700 dark:text-emerald-400"
                                >
                                    EMIS 4.0
                                </span>
                                {{ namaMadrasah }}
                            </h1>
                            <p
                                class="max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base"
                            >
                                Portal terpadu untuk pengelolaan Data Induk Siswa
                                MI, Rombongan Belajar, Mutasi, Data Guru (GTK),
                                Nilai RDM semester 1–12, serta layanan publik
                                cek data siswa berbasis NISN tanpa login.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a
                                href="#cek-nisn"
                                class="inline-flex h-11 items-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 transition hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                            >
                                <Search class="size-4" />
                                <span>Cek Data Siswa (NISN)</span>
                            </a>

                            <Link
                                :href="
                                    isAuthenticated
                                        ? emisDashboard()
                                        : login()
                                "
                                class="inline-flex h-11 items-center gap-2 rounded-xl border border-border bg-background px-5 text-sm font-semibold text-foreground transition hover:bg-accent"
                            >
                                <LayoutDashboard class="size-4" />
                                <span>
                                    {{
                                        isAuthenticated
                                            ? 'Buka Dashboard EMIS'
                                            : 'Login Operator'
                                    }}
                                </span>
                            </Link>
                        </div>
                    </div>

                    <!-- Institution Identity Card -->
                    <div
                        class="rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950 p-6 text-white shadow-lg lg:col-span-5"
                    >
                        <div class="flex items-center gap-4">
                            <div
                                class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-white/95 p-2 shadow-md"
                            >
                                <img
                                    :src="
                                        profile.logo_kiri_url ||
                                        '/images/logo-kemenag.png'
                                    "
                                    alt="Logo Kemenag"
                                    class="size-full object-contain"
                                />
                            </div>
                            <div class="min-w-0">
                                <p
                                    class="text-[11px] font-semibold tracking-wider text-emerald-300 uppercase"
                                >
                                    Identitas Lembaga
                                </p>
                                <h2
                                    class="mt-0.5 text-base font-bold leading-snug"
                                >
                                    {{ namaMadrasah }}
                                </h2>
                            </div>
                        </div>

                        <div
                            class="mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 text-xs"
                        >
                            <div class="rounded-xl bg-white/10 p-3">
                                <span class="block text-emerald-200/80">
                                    NSM
                                </span>
                                <span
                                    class="mt-0.5 block font-mono text-sm font-bold text-white"
                                >
                                    {{ nsm }}
                                </span>
                            </div>
                            <div class="rounded-xl bg-white/10 p-3">
                                <span class="block text-emerald-200/80">
                                    NPSN
                                </span>
                                <span
                                    class="mt-0.5 block font-mono text-sm font-bold text-white"
                                >
                                    {{ npsn }}
                                </span>
                            </div>
                            <div class="col-span-2 rounded-xl bg-white/10 p-3">
                                <span class="block text-emerald-200/80">
                                    Tahun Pelajaran Aktif
                                </span>
                                <span
                                    class="mt-0.5 block font-semibold text-white"
                                >
                                    {{ tahunPelajaran }}
                                </span>
                            </div>
                        </div>

                        <div
                            class="mt-4 flex items-start gap-2 text-[11px] leading-relaxed text-emerald-100/80"
                        >
                            <Building2
                                class="mt-0.5 size-3.5 shrink-0 text-emerald-300"
                            />
                            <span>{{ alamat }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Layanan Publik Cek NISN Tanpa Login -->
            <section
                id="cek-nisn"
                class="mx-auto max-w-6xl scroll-mt-6 px-5 pb-10 sm:px-8"
            >
                <div
                    class="overflow-hidden rounded-3xl border border-emerald-600/25 bg-card p-6 shadow-lg shadow-emerald-950/[0.04] sm:p-8"
                >
                    <div
                        class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-border/70 pb-4"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                            >
                                <Search class="size-5" />
                            </div>
                            <div>
                                <h2
                                    class="text-lg font-bold tracking-tight sm:text-xl"
                                >
                                    Portal Cek Data Siswa (NISN)
                                </h2>
                                <p class="text-xs text-muted-foreground">
                                    Akses publik tanpa login untuk cek biodata
                                    siswa &amp; rekap nilai RDM
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="cekNisnRoute()"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-muted-foreground transition hover:bg-accent hover:text-foreground"
                        >
                            <span>Buka Mode Layar Penuh</span>
                            <ExternalLink class="size-3.5" />
                        </Link>
                    </div>

                    <NisnLookupCard
                        :profile="profile"
                        :searched-nisn="searchedNisn"
                        :student="student"
                        :error-message="errorMessage"
                    />
                </div>
            </section>

            <!-- Feature Modules Grid -->
            <section class="mx-auto max-w-6xl px-5 pb-14 sm:px-8">
                <div class="mb-6 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold tracking-tight sm:text-xl">
                            Modul Utama Sistem
                        </h2>
                        <p class="text-xs text-muted-foreground sm:text-sm">
                            Seluruh kebutuhan pendataan dan pelaporan madrasah
                            dalam satu aplikasi
                        </p>
                    </div>
                    <div
                        class="hidden items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1 text-xs text-muted-foreground sm:inline-flex"
                    >
                        <FileSpreadsheet class="size-3.5 text-emerald-600" />
                        <span>Standar 68 Kolom EMIS</span>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="mod in modules"
                        :key="mod.title"
                        class="rounded-2xl border border-border/80 bg-card p-5 transition hover:border-emerald-600/30 hover:shadow-md"
                    >
                        <div
                            class="mb-3.5 flex size-10 items-center justify-center rounded-xl"
                            :class="mod.tone"
                        >
                            <component :is="mod.icon" class="size-5" />
                        </div>
                        <h3 class="text-sm font-semibold">{{ mod.title }}</h3>
                        <p
                            class="mt-1.5 text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ mod.description }}
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="relative z-10 border-t border-border/70 bg-muted/20">
            <div
                class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-5 py-4 text-xs text-muted-foreground sm:flex-row sm:px-8"
            >
                <span>
                    &copy; {{ new Date().getFullYear() }} {{ namaMadrasah }}
                </span>
                <span>Sistem Pendataan EMIS 4.0 · Kementerian Agama RI</span>
            </div>
        </footer>
    </div>
</template>
