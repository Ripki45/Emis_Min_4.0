<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { FileSpreadsheet } from "@lucide/vue";
import { computed } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import PageHeader from "@/components/PageHeader.vue";
import type {
    MadrasahProfileData,
    RekapGuruRow,
    RekapMiniItem,
    RekapRombelRow,
    RekapUsiaRow,
} from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Rekapitulasi & Usia MI", href: "/emis/rekap" },
        ],
    },
});

const props = defineProps<{
    profile: MadrasahProfileData;
    totalAktif: number;
    rekapRombel: RekapRombelRow[];
    rekapUsia: RekapUsiaRow[];
    usiaKelasTotals: Record<string, { l: number; p: number }>;
    rekapTinggal: RekapMiniItem[];
    rekapAsal: RekapMiniItem[];
    rekapStatus: RekapMiniItem[];
    rekapGuru: RekapGuruRow[];
}>();

const kelasList = ["1", "2", "3", "4", "5", "6"];

const rombelTotal = computed(() =>
    props.rekapRombel.reduce(
        (acc, r) => {
            acc.l += r.l;
            acc.p += r.p;
            acc.total += r.total;
            acc.santri += r.santri;
            acc.pip += r.pip;
            acc.pkh += r.pkh;
            return acc;
        },
        { l: 0, p: 0, total: 0, santri: 0, pip: 0, pkh: 0 },
    ),
);

const usiaTotal = computed(() => {
    const sum = props.rekapUsia.reduce(
        (acc, row) => {
            acc.l += row.total_l;
            acc.p += row.total_p;
            acc.jumlah += row.jumlah;
            return acc;
        },
        { l: 0, p: 0, jumlah: 0 },
    );
    return {
        ...sum,
        persen:
            props.totalAktif > 0
                ? Math.round((sum.jumlah / props.totalAktif) * 100)
                : 0,
    };
});

const guruTotal = computed(() => {
    const sum = props.rekapGuru.reduce(
        (acc, row) => {
            acc.l += row.l;
            acc.p += row.p;
            acc.jumlah += row.jumlah;
            acc.sudah += row.sudah_sertifikasi;
            acc.belum += row.belum_sertifikasi;
            return acc;
        },
        { l: 0, p: 0, jumlah: 0, sudah: 0, belum: 0 },
    );
    return {
        ...sum,
        persen: sum.jumlah > 0 ? Math.round((sum.sudah / sum.jumlah) * 100) : 0,
    };
});

function exportRekapSiswaExcel() {
    const rombelRows = props.rekapRombel.map((r) => ({
        TINGKAT: `Kelas ${r.tingkat}`,
        ROMBEL_MI: r.kode,
        LAKI_LAKI: r.l,
        PEREMPUAN: r.p,
        TOTAL: r.total,
        SANTRI_MUKIM: r.santri,
        PENERIMA_PIP: r.pip,
        PENERIMA_PKH: r.pkh,
    }));

    const usiaRows = props.rekapUsia.map((u) => ({
        KELOMPOK_USIA: u.label,
        KLS_1_LP: `${u.kelas["1"]?.l ?? 0}/${u.kelas["1"]?.p ?? 0}`,
        KLS_2_LP: `${u.kelas["2"]?.l ?? 0}/${u.kelas["2"]?.p ?? 0}`,
        KLS_3_LP: `${u.kelas["3"]?.l ?? 0}/${u.kelas["3"]?.p ?? 0}`,
        KLS_4_LP: `${u.kelas["4"]?.l ?? 0}/${u.kelas["4"]?.p ?? 0}`,
        KLS_5_LP: `${u.kelas["5"]?.l ?? 0}/${u.kelas["5"]?.p ?? 0}`,
        KLS_6_LP: `${u.kelas["6"]?.l ?? 0}/${u.kelas["6"]?.p ?? 0}`,
        TOTAL_L: u.total_l,
        TOTAL_P: u.total_p,
        JUMLAH: u.jumlah,
        PERSENTASE: `${u.persen}%`,
    }));

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(
        wb,
        XLSX.utils.json_to_sheet(rombelRows),
        "Rekap_Rombel_MI",
    );
    XLSX.utils.book_append_sheet(
        wb,
        XLSX.utils.json_to_sheet(usiaRows),
        "Rekap_Usia_MI",
    );
    XLSX.writeFile(wb, "Rekapitulasi_Siswa_Usia_MIN1_Ciamis.xlsx");
    toast.success("Rekapitulasi Siswa & Usia MI berhasil diekspor ke Excel.");
}

function exportRekapGuruExcel() {
    const rows = props.rekapGuru.map((r) => ({
        STATUS_KEPEGAWAIAN: r.status,
        LAKI_LAKI: r.l,
        PEREMPUAN: r.p,
        JUMLAH_GTK: r.jumlah,
        SUDAH_SERTIFIKASI: r.sudah_sertifikasi,
        BELUM_SERTIFIKASI: r.belum_sertifikasi,
        PERSEN_SERTIFIKASI: `${r.persen_sertifikasi}%`,
    }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(
        wb,
        XLSX.utils.json_to_sheet(rows),
        "Rekap_GTK_MI",
    );
    XLSX.writeFile(wb, "Rekapitulasi_GTK_MIN1_Ciamis.xlsx");
    toast.success("Rekapitulasi GTK berhasil diekspor ke Excel.");
}
</script>

<template>
    <Head title="Rekapitulasi & Usia MI" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Rekapitulasi Statistik & Distribusi Usia Siswa MI"
            description="Laporan agregat per rombongan belajar Kelas 1 - 6, kelompok umur MI (<7 s.d. >12 tahun), tempat tinggal, asal RA/TK, dan GTK."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white shadow-sm hover:bg-emerald-700"
                    @click="exportRekapSiswaExcel"
                >
                    <FileSpreadsheet class="size-4" />
                    Ekspor Rekap (.xlsx)
                </button>
            </template>
        </PageHeader>

        <!-- 1. Rekapitulasi Siswa Aktif per Rombel MI -->
        <section class="surface overflow-hidden">
            <div
                class="border-b border-border/60 bg-muted/40 px-4 py-3 text-xs font-bold"
            >
                1. Rekapitulasi Siswa Aktif per Rombel MI
            </div>
            <div class="overflow-x-auto">
                <table class="data-table min-w-[680px]">
                    <thead>
                        <tr>
                            <th>Tingkat</th>
                            <th>Rombel</th>
                            <th class="text-center">Laki-laki</th>
                            <th class="text-center">Perempuan</th>
                            <th class="bg-emerald-500/10 text-center">Total</th>
                            <th class="text-center">Santri Mukim</th>
                            <th class="text-center">PIP</th>
                            <th class="text-center">PKH</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in rekapRombel" :key="r.kode">
                            <td>Kelas {{ r.tingkat }}</td>
                            <td class="font-bold">{{ r.kode }}</td>
                            <td class="text-center tabular">{{ r.l }}</td>
                            <td class="text-center tabular">{{ r.p }}</td>
                            <td
                                class="bg-emerald-500/10 text-center font-bold tabular"
                            >
                                {{ r.total }}
                            </td>
                            <td class="text-center tabular">{{ r.santri }}</td>
                            <td class="text-center tabular">{{ r.pip }}</td>
                            <td class="text-center tabular">{{ r.pkh }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-border bg-muted/50 font-bold">
                        <tr>
                            <td colspan="2" class="px-4 py-2.5 text-xs">
                                TOTAL SISWA AKTIF MI
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rombelTotal.l }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rombelTotal.p }}
                            </td>
                            <td
                                class="bg-emerald-500/15 px-4 py-2.5 text-center text-xs tabular"
                            >
                                {{ rombelTotal.total }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rombelTotal.santri }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rombelTotal.pip }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rombelTotal.pkh }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <!-- 2. Rekapitulasi Kelompok Usia Siswa Aktif MI (Kelas 1 - 6) -->
        <section class="surface overflow-hidden">
            <div
                class="border-b border-border/60 bg-muted/40 px-4 py-3 text-xs font-bold"
            >
                2. Rekapitulasi Kelompok Usia Siswa Aktif MI (Kelas 1 - 6)
            </div>
            <div class="overflow-x-auto">
                <table class="data-table min-w-[880px]">
                    <thead>
                        <tr>
                            <th>Kelompok Usia</th>
                            <th
                                v-for="k in kelasList"
                                :key="`th-k-${k}`"
                                class="text-center"
                            >
                                Kls {{ k }} (L/P)
                            </th>
                            <th class="text-center">Total L</th>
                            <th class="text-center">Total P</th>
                            <th class="bg-emerald-500/10 text-center">
                                Jumlah
                            </th>
                            <th class="text-center">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="u in rekapUsia" :key="u.label">
                            <td class="font-semibold">{{ u.label }}</td>
                            <td
                                v-for="k in kelasList"
                                :key="`${u.label}-${k}`"
                                class="text-center font-mono text-xs"
                            >
                                {{ u.kelas[k]?.l ?? 0 }}/{{
                                    u.kelas[k]?.p ?? 0
                                }}
                            </td>
                            <td
                                class="text-center font-mono text-xs text-blue-600"
                            >
                                {{ u.total_l }}
                            </td>
                            <td
                                class="text-center font-mono text-xs text-pink-600"
                            >
                                {{ u.total_p }}
                            </td>
                            <td
                                class="bg-emerald-500/10 text-center font-bold tabular"
                            >
                                {{ u.jumlah }}
                            </td>
                            <td class="text-center font-mono text-xs">
                                {{ u.persen }}%
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-border bg-muted/50 font-bold">
                        <tr>
                            <td class="px-4 py-2.5 text-xs">
                                TOTAL USIA TERDATA
                            </td>
                            <td
                                v-for="k in kelasList"
                                :key="`ft-k-${k}`"
                                class="px-2 py-2.5 text-center font-mono text-xs"
                            >
                                {{ usiaKelasTotals[k]?.l ?? 0 }}/{{
                                    usiaKelasTotals[k]?.p ?? 0
                                }}
                            </td>
                            <td
                                class="px-2 py-2.5 text-center font-mono text-xs text-blue-700"
                            >
                                {{ usiaTotal.l }}
                            </td>
                            <td
                                class="px-2 py-2.5 text-center font-mono text-xs text-pink-700"
                            >
                                {{ usiaTotal.p }}
                            </td>
                            <td
                                class="bg-emerald-500/15 px-2 py-2.5 text-center text-xs tabular"
                            >
                                {{ usiaTotal.jumlah }}
                            </td>
                            <td
                                class="px-2 py-2.5 text-center font-mono text-xs"
                            >
                                {{ usiaTotal.persen }}%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <!-- 3A, 3B, 3C: Ringkasan Tempat Tinggal, Asal Sekolah & Status Keaktifan -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <section class="surface overflow-hidden">
                <div
                    class="border-b border-border/60 bg-muted/40 px-4 py-2.5 text-xs font-bold"
                >
                    3A. Tempat Tinggal (Siswa Aktif)
                </div>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-border/60">
                        <tr v-for="item in rekapTinggal" :key="item.label">
                            <td class="px-4 py-2.5">{{ item.label }}</td>
                            <td
                                class="px-4 py-2.5 text-right font-bold tabular"
                            >
                                {{ item.count }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="surface overflow-hidden">
                <div
                    class="border-b border-border/60 bg-muted/40 px-4 py-2.5 text-xs font-bold"
                >
                    3B. Jenjang Asal Sekolah (RA/TK)
                </div>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-border/60">
                        <tr v-for="item in rekapAsal" :key="item.label">
                            <td class="px-4 py-2.5">{{ item.label }}</td>
                            <td
                                class="px-4 py-2.5 text-right font-bold tabular"
                            >
                                {{ item.count }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="surface overflow-hidden">
                <div
                    class="border-b border-border/60 bg-muted/40 px-4 py-2.5 text-xs font-bold"
                >
                    3C. Status Keaktifan Siswa
                </div>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-border/60">
                        <tr v-for="item in rekapStatus" :key="item.label">
                            <td class="px-4 py-2.5">{{ item.label }}</td>
                            <td
                                class="px-4 py-2.5 text-right font-bold tabular"
                            >
                                {{ item.count }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        <!-- 4. Rekapitulasi Guru & GTK Aktif -->
        <section class="surface overflow-hidden">
            <div
                class="flex flex-col justify-between gap-2 border-b border-border/60 bg-muted/40 px-4 py-3 sm:flex-row sm:items-center"
            >
                <span class="text-xs font-bold">
                    4. Rekapitulasi Guru &amp; GTK Aktif —
                    {{ profile.nama_madrasah }}
                </span>
                <button
                    type="button"
                    class="chip gap-1.5 self-start sm:self-auto"
                    @click="exportRekapGuruExcel"
                >
                    <FileSpreadsheet class="size-3.5 text-emerald-600" />
                    Ekspor Rekap GTK (.xlsx)
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table min-w-[680px]">
                    <thead>
                        <tr>
                            <th>Status Kepegawaian</th>
                            <th class="text-center">Laki-laki (L)</th>
                            <th class="text-center">Perempuan (P)</th>
                            <th class="text-center">Jumlah GTK</th>
                            <th class="text-center">Sudah Sertifikasi</th>
                            <th class="text-center">Belum Sertifikasi</th>
                            <th class="text-center">% Sertifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rekapGuru" :key="row.status">
                            <td class="font-medium">{{ row.status }}</td>
                            <td class="text-center tabular">{{ row.l }}</td>
                            <td class="text-center tabular">{{ row.p }}</td>
                            <td class="text-center font-semibold tabular">
                                {{ row.jumlah }}
                            </td>
                            <td
                                class="text-center font-semibold tabular text-emerald-600"
                            >
                                {{ row.sudah_sertifikasi }}
                            </td>
                            <td class="text-center tabular text-amber-600">
                                {{ row.belum_sertifikasi }}
                            </td>
                            <td class="text-center tabular">
                                {{ row.persen_sertifikasi }}%
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-border bg-muted/50 font-bold">
                        <tr>
                            <td class="px-4 py-2.5 text-xs">
                                TOTAL KESELURUHAN
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ guruTotal.l }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ guruTotal.p }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ guruTotal.jumlah }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-center text-xs tabular text-emerald-700"
                            >
                                {{ guruTotal.sudah }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-center text-xs tabular text-amber-700"
                            >
                                {{ guruTotal.belum }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ guruTotal.persen }}%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
</template>
