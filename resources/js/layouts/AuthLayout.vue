<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Building2,
    FileSpreadsheet,
    GraduationCap,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { home } from '@/routes';
import type { MadrasahProfileData } from '@/types/emis';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const madrasah = computed(
    () => (page.props.madrasah as MadrasahProfileData | null) ?? null,
);

const namaMadrasah = computed(
    () =>
        madrasah.value?.nama_madrasah ||
        'MADRASAH IBTIDAIYAH NEGERI 1 CIAMIS',
);
const kemenagKab = computed(
    () =>
        madrasah.value?.kemenag_kab ||
        'KANTOR KEMENTERIAN AGAMA KABUPATEN CIAMIS',
);
const nsm = computed(() => madrasah.value?.nsm || '111132070001');
const npsn = computed(() => madrasah.value?.npsn || '60708447');
const tahunPelajaran = computed(
    () => madrasah.value?.tahun_pelajaran || '2026/2027 - Ganjil',
);
</script>

<template>
    <div class="grid min-h-svh bg-background lg:grid-cols-12">
        <!-- Left Showcase Panel (Desktop) -->
        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950 p-10 text-white lg:col-span-6 lg:flex xl:col-span-7 xl:p-14"
        >
            <!-- Subtle decorative grid & ambient glow -->
            <div
                class="pointer-events-none absolute inset-0 opacity-20"
                style="
                    background-image: radial-gradient(
                        rgba(255, 255, 255, 0.25) 1px,
                        transparent 1px
                    );
                    background-size: 24px 24px;
                "
            />
            <div
                class="pointer-events-none absolute -top-28 -right-24 size-96 rounded-full bg-emerald-500/20 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -bottom-32 -left-24 size-96 rounded-full bg-amber-400/10 blur-3xl"
            />

            <!-- Top Institution Header -->
            <div class="relative z-10 flex items-center justify-between gap-4">
                <Link
                    :href="home()"
                    class="group flex items-center gap-3.5 focus:outline-none"
                >
                    <div
                        class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/95 p-2 shadow-lg ring-1 ring-white/40 transition-transform duration-200 group-hover:scale-105"
                    >
                        <img
                            src="/images/logo-kemenag.png"
                            alt="Logo Kementerian Agama RI"
                            class="size-full object-contain"
                        />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-emerald-400/40 bg-emerald-400/15 px-2.5 py-0.5 text-[10px] font-bold tracking-[0.14em] text-emerald-200 uppercase"
                            >
                                Kementerian Agama RI
                            </span>
                        </div>
                        <p class="mt-1 text-base font-bold tracking-tight">
                            EMIS 4.0 · MIN 1 Ciamis
                        </p>
                        <p class="text-xs text-emerald-200/80">
                            {{ kemenagKab }}
                        </p>
                    </div>
                </Link>
            </div>

            <!-- Hero Copy & Features -->
            <div class="relative z-10 my-auto space-y-8 py-10">
                <div class="max-w-xl space-y-3">
                    <h2
                        class="text-3xl leading-tight font-bold tracking-tight text-white xl:text-4xl"
                    >
                        Sistem Manajemen Data Siswa &amp; GTK Madrasah Terpadu
                    </h2>
                    <p class="text-sm leading-relaxed text-emerald-100/85 xl:text-base">
                        Platform administrasi akademik dan pendataan resmi
                        {{ namaMadrasah }} berbasis standar EMIS 4.0 Kemenag RI.
                    </p>
                </div>

                <div class="grid max-w-xl gap-3.5">
                    <div
                        class="flex items-start gap-3.5 rounded-2xl border border-white/12 bg-white/8 p-4 backdrop-blur-sm"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-200"
                        >
                            <Users class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-white">
                                Data Induk Siswa, Rombel &amp; GTK
                            </h3>
                            <p class="mt-0.5 text-xs text-emerald-100/75">
                                Pendataan 68 atribut siswa EMIS, kenaikan kelas
                                massal, mutasi, serta verifikasi NPK/NUPTK/PegID.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex items-start gap-3.5 rounded-2xl border border-white/12 bg-white/8 p-4 backdrop-blur-sm"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-400/20 text-amber-200"
                        >
                            <GraduationCap class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-white">
                                RDM Semester 1–12 &amp; Cetak Resmi
                            </h3>
                            <p class="mt-0.5 text-xs text-emerald-100/75">
                                Kelola nilai rapor digital madrasah, cetak KTS,
                                Buku Induk A4, dan transkrip lengkap dengan Kop
                                Surat.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex items-start gap-3.5 rounded-2xl border border-white/12 bg-white/8 p-4 backdrop-blur-sm"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal-400/20 text-teal-200"
                        >
                            <FileSpreadsheet class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-white">
                                Ekspor &amp; Impor XLSX Aman
                            </h3>
                            <p class="mt-0.5 text-xs text-emerald-100/75">
                                Format teks aman untuk NIK, NISN, dan No. KK
                                sesuai kamus EMIS serta backup JSON lengkap.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Metadata Bar -->
            <div
                class="relative z-10 flex flex-wrap items-center justify-between gap-3 border-t border-white/15 pt-5 text-xs text-emerald-100/80"
            >
                <div class="flex items-center gap-2">
                    <Building2 class="size-4 text-emerald-300" />
                    <span>
                        NSM: <strong class="text-white">{{ nsm }}</strong> ·
                        NPSN: <strong class="text-white">{{ npsn }}</strong>
                    </span>
                </div>
                <div
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-medium text-emerald-100"
                >
                    <ShieldCheck class="size-3.5 text-emerald-300" />
                    <span>TA {{ tahunPelajaran }}</span>
                </div>
            </div>
        </aside>

        <!-- Right Form Panel -->
        <main
            class="relative flex flex-col justify-between bg-muted/25 p-5 sm:p-8 lg:col-span-6 xl:col-span-5"
        >
            <!-- Top bar: Mobile Brand + Theme Toggle -->
            <div class="flex items-center justify-between gap-3">
                <Link
                    :href="home()"
                    class="flex items-center gap-2.5 lg:invisible"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 p-1.5 ring-1 ring-emerald-600/20 dark:bg-emerald-950/60"
                    >
                        <img
                            src="/images/logo-kemenag.png"
                            alt="Logo Kemenag"
                            class="size-full object-contain"
                        />
                    </div>
                    <div>
                        <span class="block text-sm font-bold leading-tight">
                            EMIS 4.0
                        </span>
                        <span
                            class="block text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            MIN 1 Ciamis
                        </span>
                    </div>
                </Link>

                <ThemeToggle />
            </div>

            <!-- Centered Auth Card -->
            <div class="mx-auto my-8 w-full max-w-[420px]">
                <div
                    class="rounded-2xl border border-border/80 bg-card p-6 shadow-xl shadow-black/[0.04] sm:p-8 dark:shadow-black/30"
                >
                    <div class="mb-6 space-y-1.5 text-center sm:text-left">
                        <h1 class="text-2xl font-bold tracking-tight">
                            {{ title }}
                        </h1>
                        <p class="text-sm leading-relaxed text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>

                    <slot />
                </div>
            </div>

            <!-- Footer -->
            <p class="text-center text-xs text-muted-foreground">
                &copy; {{ new Date().getFullYear() }} {{ namaMadrasah }} ·
                Standar EMIS 4.0 Kemenag RI
            </p>
        </main>
    </div>
</template>
