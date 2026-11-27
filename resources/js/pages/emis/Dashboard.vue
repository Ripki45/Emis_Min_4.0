<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import {
    AlertTriangle,
    CheckCircle2,
    Pencil,
    UserCheck,
    UserPlus,
} from "@lucide/vue";
import { computed } from "vue";
import PageHeader from "@/components/PageHeader.vue";
import type {
    DashboardMetrics,
    IncompleteStudentItem,
    MadrasahProfileData,
    RombelDistributionItem,
    StatusCompositionItem,
} from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Dashboard Statistik", href: "/emis/dashboard" },
        ],
    },
});

const props = defineProps<{
    profile: MadrasahProfileData;
    metrics: DashboardMetrics;
    rombelDistribution: RombelDistributionItem[];
    statusComposition: StatusCompositionItem[];
    incompleteStudents: IncompleteStudentItem[];
}>();

const maxRombelCount = computed(() =>
    Math.max(1, ...props.rombelDistribution.map((item) => item.count)),
);

// Perhitungan segmen SVG Donut Chart (keliling = 2 * PI * r, r = 52)
const donutRadius = 52;
const donutCircumference = 2 * Math.PI * donutRadius;

const totalComposition = computed(() =>
    props.statusComposition.reduce((acc, item) => acc + item.count, 0),
);

const donutSegments = computed(() => {
    const total = totalComposition.value;
    if (total === 0) return [];

    let offset = 0;
    return props.statusComposition
        .filter((item) => item.count > 0)
        .map((item) => {
            const fraction = item.count / total;
            const length = fraction * donutCircumference;
            const seg = {
                ...item,
                pct: Math.round(fraction * 100),
                dashArray: `${length} ${donutCircumference - length}`,
                dashOffset: -offset,
            };
            offset += length;
            return seg;
        });
});
</script>

<template>
    <Head title="Dashboard Statistik EMIS 4.0" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="`Dashboard Statistik EMIS 4.0 — ${profile.nama_madrasah}`"
            :description="`Tahun Pelajaran ${profile.tahun_pelajaran} · NSM ${profile.nsm || '-'} / NPSN ${profile.npsn || '-'}`"
        >
            <template #actions>
                <Link
                    href="/emis/guru"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700"
                >
                    <UserCheck class="size-4" />
                    Data Guru ({{ metrics.guru_aktif }})
                </Link>
                <Link
                    href="/emis/siswa/create"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700"
                >
                    <UserPlus class="size-4" />
                    Tambah Siswa MI
                </Link>
            </template>
        </PageHeader>

        <!-- 4 Kartu KPI -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Total Siswa Aktif MI
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ metrics.aktif }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    <strong class="text-blue-600">{{ metrics.l }}</strong>
                    Laki-laki /
                    <strong class="text-pink-600">{{ metrics.p }}</strong>
                    Perempuan
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Penerima Bantuan PIP
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ metrics.pip }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    Proporsi:
                    <strong class="text-foreground">
                        {{ metrics.pip_pct }}%
                    </strong>
                    dari aktif
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Santri Mukim &amp; Non-Aktif
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-purple-600">
                    {{ metrics.santri }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    Lulus / Keluar:
                    <strong class="text-foreground">
                        {{ metrics.keluar }}
                    </strong>
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Validasi Kelengkapan EMIS
                </p>
                <p class="mt-1 text-2xl font-bold tabular">
                    {{ metrics.valid_pct }}%
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    <strong class="text-emerald-600">
                        {{ metrics.valid_count }}
                    </strong>
                    dari {{ metrics.total_students }} data valid 100%
                </p>
            </div>
        </div>

        <!-- Baris Grafik: Sebaran Rombel + Komposisi Status -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Bar Chart Sebaran Rombel -->
            <section
                class="surface flex flex-col justify-between p-5 lg:col-span-2"
            >
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-bold">
                            Sebaran Siswa Aktif per Rombongan Belajar MI (Kelas
                            1 - 6)
                        </h2>
                        <p class="text-[11px] text-muted-foreground">
                            Arahkan kursor ke batang untuk melihat rincian
                            Laki-laki &amp; Perempuan.
                        </p>
                    </div>
                    <Link
                        href="/emis/rekap"
                        class="text-xs font-semibold text-emerald-600 hover:underline"
                    >
                        Lihat Rekap Lengkap &rarr;
                    </Link>
                </div>

                <div
                    v-if="rombelDistribution.length > 0"
                    class="overflow-x-auto pb-1"
                >
                    <div
                        class="flex h-56 min-w-[480px] items-end gap-2.5 border-b border-border/70 px-2 pt-6"
                    >
                        <div
                            v-for="item in rombelDistribution"
                            :key="item.kode"
                            class="group flex h-full flex-1 flex-col items-center justify-end gap-1.5"
                            :title="`Kelas ${item.kode}: ${item.count} siswa (${item.l} L / ${item.p} P)`"
                        >
                            <span
                                class="font-mono text-[11px] font-bold text-foreground"
                            >
                                {{ item.count }}
                            </span>
                            <div
                                class="w-full max-w-[36px] rounded-t-md bg-emerald-600 transition-all duration-300 group-hover:bg-emerald-500"
                                :style="{
                                    height: `${Math.max(4, Math.round((item.count / maxRombelCount) * 140))}px`,
                                }"
                            />
                            <span
                                class="pb-1 text-[11px] font-semibold text-muted-foreground"
                            >
                                {{ item.kode }}
                            </span>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="py-16 text-center text-xs text-muted-foreground"
                >
                    Belum ada data rombel terdaftar.
                </p>
            </section>

            <!-- Donut Chart Komposisi Status -->
            <section class="surface flex flex-col justify-between p-5">
                <h2 class="mb-3 text-xs font-bold">
                    Komposisi Status Peserta Didik
                </h2>

                <div class="my-auto flex flex-col items-center gap-4">
                    <div
                        class="relative flex size-40 items-center justify-center"
                    >
                        <svg viewBox="0 0 140 140" class="size-full -rotate-90">
                            <circle
                                cx="70"
                                cy="70"
                                :r="donutRadius"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="18"
                                class="text-muted/50"
                            />
                            <circle
                                v-for="seg in donutSegments"
                                :key="seg.label"
                                cx="70"
                                cy="70"
                                :r="donutRadius"
                                fill="none"
                                :stroke="seg.color"
                                stroke-width="18"
                                :stroke-dasharray="seg.dashArray"
                                :stroke-dashoffset="seg.dashOffset"
                            />
                        </svg>
                        <div class="absolute text-center">
                            <p class="text-xl font-bold tabular">
                                {{ totalComposition }}
                            </p>
                            <p class="text-[10px] text-muted-foreground">
                                Total Siswa
                            </p>
                        </div>
                    </div>

                    <div class="grid w-full grid-cols-2 gap-2 text-xs">
                        <div
                            v-for="item in statusComposition"
                            :key="item.label"
                            class="flex items-center justify-between rounded-lg border border-border/60 px-2.5 py-1.5"
                        >
                            <span class="flex items-center gap-1.5 truncate">
                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    :style="{ backgroundColor: item.color }"
                                />
                                <span class="truncate text-[11px]">
                                    {{ item.label }}
                                </span>
                            </span>
                            <strong class="font-mono text-[11px]">
                                {{ item.count }}
                            </strong>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Tabel Alert Atribut Wajib EMIS Belum Lengkap -->
        <section class="surface overflow-hidden">
            <div
                class="flex items-center justify-between gap-2 border-b border-amber-200/80 bg-amber-50/70 px-4 py-3 text-xs font-bold text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200"
            >
                <span class="flex items-center gap-2">
                    <AlertTriangle class="size-4 text-amber-600" />
                    Daftar Siswa dengan Atribut Wajib EMIS Belum Lengkap ({{
                        incompleteStudents.length
                    }})
                </span>
                <Link
                    href="/emis/siswa?status_emis=Belum"
                    class="text-[11px] font-semibold underline-offset-2 hover:underline"
                >
                    Filter di Data Induk
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>NISN / NIK</th>
                            <th>Status / Rombel</th>
                            <th>Kekurangan Data</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="incompleteStudents.length === 0">
                            <td colspan="5" class="py-8 text-center">
                                <div
                                    class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400"
                                >
                                    <CheckCircle2 class="size-4" />
                                    Seluruh data siswa sudah lengkap 100% sesuai
                                    standar atribut wajib EMIS 4.0!
                                </div>
                            </td>
                        </tr>
                        <tr v-for="s in incompleteStudents" :key="s.id">
                            <td class="font-bold uppercase">{{ s.nama }}</td>
                            <td class="font-mono text-[11px]">
                                {{ s.nisn || "-" }} / {{ s.nik || "-" }}
                            </td>
                            <td>
                                {{ s.status_siswa }} ({{ s.rombel || "-" }})
                            </td>
                            <td
                                class="font-medium text-amber-700 dark:text-amber-400"
                            >
                                {{ s.missing.join(", ") }}
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/emis/siswa/${s.id}/edit`"
                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700"
                                >
                                    <Pencil class="size-3" />
                                    Lengkapi
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
