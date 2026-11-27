<script setup lang="ts">
import type { GuruItem } from "@/types/emis";
import { Head, Link, router } from "@inertiajs/vue3";
import {
    Download,
    FileSpreadsheet,
    Pencil,
    Search,
    Trash2,
    Upload,
    UserCheck,
    UserPlus,
} from "@lucide/vue";
import { computed, onUnmounted, ref, watch } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import PageHeader from "@/components/PageHeader.vue";
import Pagination from "@/components/Pagination.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type { Paginated } from "@/types";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Data Guru & GTK (EMIS 4.0)", href: "/emis/guru" },
        ],
    },
});

type RekapRow = {
    status: string;
    l: number;
    p: number;
    jumlah: number;
    sudah_sertifikasi: number;
    belum_sertifikasi: number;
    persen_sertifikasi: number;
};

const props = defineProps<{
    gurus: Paginated<GuruItem>;
    filters: {
        search: string;
        status_pegawai: string;
        status_sertifikasi: string;
    };
    stats: {
        total_aktif: number;
        l: number;
        p: number;
        asn: number;
        non_asn: number;
        sertifikasi: number;
        inpassing: number;
        layak_s1: number;
    };
    rekap: RekapRow[];
    statusPegawaiOptions: string[];
}>();

const search = ref(props.filters.search);
const statusPegawai = ref(props.filters.status_pegawai);
const statusSertifikasi = ref(props.filters.status_sertifikasi);

const deleteTarget = ref<GuruItem | null>(null);
const isDeleting = ref(false);
const isExporting = ref(false);
const isImporting = ref(false);

const rekapTotal = computed(() => {
    const tot = props.rekap.reduce(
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
        ...tot,
        persen: tot.jumlah > 0 ? Math.round((tot.sudah / tot.jumlah) * 100) : 0,
    };
});

let searchTimer: ReturnType<typeof setTimeout> | undefined;

function applyFilters() {
    router.get(
        "/emis/guru",
        {
            search: search.value || undefined,
            status_pegawai:
                statusPegawai.value !== "all" ? statusPegawai.value : undefined,
            status_sertifikasi:
                statusSertifikasi.value !== "all"
                    ? statusSertifikasi.value
                    : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilters() {
    search.value = "";
    statusPegawai.value = "all";
    statusSertifikasi.value = "all";
    applyFilters();
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    const nama = deleteTarget.value.nama_lengkap_gelar;
    router.delete(`/emis/guru/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            toast.success(`Data GTK ${nama} telah dihapus.`);
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}

function downloadTemplateXlsx() {
    const sample = [
        {
            GELAR_DEPAN: "",
            NAMA_LENGKAP: "CONTOH NAMA GURU MI",
            GELAR_BELAKANG: "S.Pd.I.",
            NIK: "3207140101850001",
            NO_KK: "3207140101120001",
            JENIS_KELAMIN: "L",
            AGAMA: "Islam",
            TEMPAT_LAHIR: "Ciamis",
            TANGGAL_LAHIR: "1985-01-01",
            NAMA_IBU_KANDUNG: "Siti Aminah",
            STATUS_PERKAWINAN: "Kawin",
            NO_HP: "081234567890",
            EMAIL: "guru@min1ciamis.sch.id",
            ALAMAT: "Desa Maparah Kec. Panjalu Kab. Ciamis",
            PEGID: "60708447185001",
            NPK: "8851230045001",
            NUPTK: "1234567890123456",
            NIP: "",
            STATUS_PEGAWAI: "GTY",
            JENIS_PTK: "Guru Kelas MI",
            GOLONGAN: "-",
            TMT_AWAL: "2015-07-15",
            TMT_MADRASAH: "2015-07-15",
            INPASSING: "Belum",
            STATUS_AKTIF: "Aktif",
            NO_SK: "001/SK/2015",
            PENDIDIKAN_TERAKHIR: "D4/S1",
            PROGRAM_STUDI: "PGMI",
            PERGURUAN_TINGGI: "UIN SGD Bandung",
            TAHUN_LULUS: "2008",
            STATUS_SERTIFIKASI: "Belum Sertifikasi",
            NRG: "",
            NO_SERTIFIKAT_PENDIDIK: "",
            BIDANG_STUDI_SERTIFIKASI: "",
            TAHUN_SERTIFIKASI: "",
            SATMINKAL: "Satminkal (Induk)",
            MAPEL_UTAMA: "Guru Kelas 2-A",
            JTM_PER_MINGGU: 24,
            TUGAS_TAMBAHAN: "Wali Kelas",
            REKENING_TPG: "",
            NPWP: "",
        },
    ];
    const ws = XLSX.utils.json_to_sheet(sample);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Template_GTK_MI");
    XLSX.writeFile(wb, "Template_Import_GTK_MIN1_Ciamis.xlsx");
}

async function exportGuruXlsx() {
    isExporting.value = true;
    try {
        const response = await fetch("/emis/guru/export-json");
        const payload = (await response.json()) as { gurus: GuruItem[] };
        const rows = payload.gurus.map((g, idx) => ({
            NO: idx + 1,
            GELAR_DEPAN: g.gelar_depan ?? "",
            NAMA_LENGKAP: g.nama ?? "",
            GELAR_BELAKANG: g.gelar_belakang ?? "",
            NIK: g.nik ?? "",
            NO_KK: g.no_kk ?? "",
            JENIS_KELAMIN: g.jk ?? "",
            AGAMA: g.agama ?? "",
            TEMPAT_LAHIR: g.tempat_lahir ?? "",
            TANGGAL_LAHIR: g.tgl_lahir ?? "",
            NAMA_IBU_KANDUNG: g.nama_ibu ?? "",
            STATUS_PERKAWINAN: g.status_nikah ?? "",
            NO_HP: g.hp ?? "",
            EMAIL: g.email ?? "",
            ALAMAT: g.alamat ?? "",
            PEGID: g.pegid ?? "",
            NPK: g.npk ?? "",
            NUPTK: g.nuptk ?? "",
            NIP: g.nip ?? "",
            STATUS_PEGAWAI: g.status_pegawai ?? "",
            JENIS_PTK: g.jenis_ptk ?? "",
            GOLONGAN: g.golongan ?? "",
            TMT_AWAL: g.tmt_awal ?? "",
            TMT_MADRASAH: g.tmt_madrasah ?? "",
            INPASSING: g.inpassing ?? "",
            STATUS_AKTIF: g.status_aktif ?? "Aktif",
            NO_SK: g.no_sk ?? "",
            PENDIDIKAN_TERAKHIR: g.pendidikan ?? "",
            PROGRAM_STUDI: g.prodi ?? "",
            PERGURUAN_TINGGI: g.kampus ?? "",
            TAHUN_LULUS: g.tahun_lulus ?? "",
            STATUS_SERTIFIKASI: g.status_sertifikasi ?? "",
            NRG: g.nrg ?? "",
            NO_SERTIFIKAT_PENDIDIK: g.no_serdik ?? "",
            BIDANG_STUDI_SERTIFIKASI: g.mapel_sertifikasi ?? "",
            TAHUN_SERTIFIKASI: g.tahun_sertifikasi ?? "",
            SATMINKAL: g.satminkal ?? "",
            MAPEL_UTAMA: g.mapel_utama ?? "",
            JTM_PER_MINGGU: g.jtm ?? 0,
            TUGAS_TAMBAHAN: g.tugas_tambahan ?? "",
            REKENING_TPG: g.rekening ?? "",
            NPWP: g.npwp ?? "",
        }));
        const ws = XLSX.utils.json_to_sheet(rows);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Data_GTK_MI");
        XLSX.writeFile(wb, "Data_Guru_GTK_MIN1_Ciamis_EMIS4.xlsx");
        toast.success(`Berhasil mengekspor ${rows.length} data GTK.`);
    } catch {
        toast.error("Gagal mengekspor data GTK ke Excel.");
    } finally {
        isExporting.value = false;
    }
}

function exportRekapXlsx() {
    const rows = props.rekap.map((r) => ({
        STATUS_KEPEGAWAIAN: r.status,
        LAKI_LAKI: r.l,
        PEREMPUAN: r.p,
        JUMLAH_GTK: r.jumlah,
        SUDAH_SERTIFIKASI: r.sudah_sertifikasi,
        BELUM_SERTIFIKASI: r.belum_sertifikasi,
        PERSEN_SERTIFIKASI: `${r.persen_sertifikasi}%`,
    }));
    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Rekap_GTK_MI");
    XLSX.writeFile(wb, "Rekapitulasi_GTK_MIN1_Ciamis.xlsx");
}

function handleImportXlsx(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    isImporting.value = true;
    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const wb = XLSX.read(e.target?.result, { type: "array" });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const rows = XLSX.utils.sheet_to_json<
                Record<string, string | number | boolean | null>
            >(ws, { defval: "" });

            if (!rows.length) {
                toast.error("File Excel tidak berisi baris data.");
                isImporting.value = false;
                return;
            }

            router.post(
                "/emis/guru/import",
                { rows },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        toast.success("Impor data GTK selesai diproses.");
                    },
                    onError: () => {
                        toast.error("Gagal memproses impor Excel GTK.");
                    },
                    onFinish: () => {
                        isImporting.value = false;
                    },
                },
            );
        } catch {
            toast.error("Berkas Excel tidak valid atau rusak.");
            isImporting.value = false;
        } finally {
            input.value = "";
        }
    };
    reader.readAsArrayBuffer(file);
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

onUnmounted(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Data Guru & GTK (EMIS 4.0)" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Data Guru & Tenaga Kependidikan (EMIS 4.0)"
            description="Pendataan GTK sesuai standar EMIS 4.0 Kemenag RI (NPK, NUPTK, PegID, NIP, Sertifikasi/NRG, Inpassing & JTM)."
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="downloadTemplateXlsx"
                >
                    <Download class="size-3.5" />
                    Template (.xlsx)
                </button>
                <label
                    class="chip cursor-pointer gap-1.5"
                    :class="{ 'pointer-events-none opacity-60': isImporting }"
                >
                    <Upload class="size-3.5" />
                    {{ isImporting ? "Mengimpor…" : "Import (.xlsx)" }}
                    <input
                        type="file"
                        accept=".xlsx,.xls"
                        class="hidden"
                        @change="handleImportXlsx"
                    />
                </label>
                <button
                    type="button"
                    :disabled="isExporting"
                    class="chip gap-1.5"
                    @click="exportGuruXlsx"
                >
                    <FileSpreadsheet class="size-3.5 text-emerald-600" />
                    {{ isExporting ? "Mengekspor…" : "Ekspor (.xlsx)" }}
                </button>
                <Link
                    href="/emis/guru/create"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white shadow-sm transition-opacity hover:bg-emerald-700"
                >
                    <UserPlus class="size-4" />
                    Tambah Guru / GTK
                </Link>
            </template>
        </PageHeader>

        <!-- 4 Kartu Ringkasan GTK -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total GTK Aktif</p>
                <p class="mt-1 text-2xl font-bold tabular">
                    {{ stats.total_aktif }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {{ stats.l }} Laki-laki / {{ stats.p }} Perempuan
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">ASN (PNS / PPPK)</p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ stats.asn }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    Non-ASN: {{ stats.non_asn }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Sudah Sertifikasi</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ stats.sertifikasi }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    Inpassing: {{ stats.inpassing }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Kualifikasi S1 / S2 / S3
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-purple-600">
                    {{ stats.layak_s1 }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    Layak Mengajar EMIS
                </p>
            </div>
        </div>

        <!-- Tabel Rekapitulasi GTK -->
        <section class="surface overflow-hidden">
            <div
                class="flex flex-col justify-between gap-2 border-b border-border/60 px-4 py-3 sm:flex-row sm:items-center"
            >
                <h2 class="text-xs font-semibold">
                    Rekapitulasi GTK Aktif Berdasarkan Status Pegawai, Jenis
                    Kelamin (L/P) & Sertifikasi
                </h2>
                <button
                    type="button"
                    class="chip gap-1.5 self-start sm:self-auto"
                    @click="exportRekapXlsx"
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
                        <tr v-for="row in rekap" :key="row.status">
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
                    <tfoot class="border-t border-border bg-muted/40 font-bold">
                        <tr>
                            <td class="px-4 py-2.5 text-xs">
                                TOTAL KESELURUHAN
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rekapTotal.l }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rekapTotal.p }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rekapTotal.jumlah }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-center text-xs tabular text-emerald-700"
                            >
                                {{ rekapTotal.sudah }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-center text-xs tabular text-amber-700"
                            >
                                {{ rekapTotal.belum }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs tabular">
                                {{ rekapTotal.persen }}%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <!-- Filter & Daftar Master GTK -->
        <section class="surface overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-border/60 p-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="relative w-full lg:max-w-md">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="search"
                        class="field pl-9"
                        placeholder="Cari Nama, NPK, NUPTK, PegID, NIP, NIK, atau Mapel…"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="statusPegawai"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Status Pegawai</option>
                        <option
                            v-for="opt in statusPegawaiOptions"
                            :key="opt"
                            :value="opt"
                        >
                            {{ opt }}
                        </option>
                    </select>

                    <select
                        v-model="statusSertifikasi"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Sertifikasi</option>
                        <option value="Sudah Sertifikasi">
                            Sudah Sertifikasi
                        </option>
                        <option value="Belum Sertifikasi">
                            Belum Sertifikasi
                        </option>
                    </select>

                    <button type="button" class="chip" @click="resetFilters">
                        Reset
                    </button>
                </div>
            </div>

            <div v-if="gurus.data.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[920px]">
                    <thead>
                        <tr>
                            <th>Nama Lengkap & NIK</th>
                            <th>NPK / NUPTK / NIP</th>
                            <th>Status & Jenis PTK</th>
                            <th>Pendidikan</th>
                            <th>Mapel & JTM</th>
                            <th>Sertifikasi</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="g in gurus.data" :key="g.id">
                            <td>
                                <p class="font-semibold">
                                    {{ g.nama_lengkap_gelar }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    NIK: {{ g.nik }} ({{ g.jk }})
                                </p>
                            </td>
                            <td class="font-mono text-[11px]">
                                <div>
                                    NPK: <strong>{{ g.npk || "-" }}</strong>
                                </div>
                                <div class="text-muted-foreground">
                                    NUPTK: {{ g.nuptk || "-" }}
                                </div>
                                <div v-if="g.nip" class="text-blue-600">
                                    NIP: {{ g.nip }}
                                </div>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded-md bg-blue-500/10 px-2 py-0.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300"
                                >
                                    {{ g.status_pegawai }}
                                </span>
                                <p
                                    class="mt-0.5 text-[11px] text-muted-foreground"
                                >
                                    {{ g.jenis_ptk }}
                                </p>
                            </td>
                            <td>
                                <p class="font-semibold">{{ g.pendidikan }}</p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ g.prodi || "-" }}
                                </p>
                            </td>
                            <td>
                                <p class="font-medium">
                                    {{ g.mapel_utama || "-" }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-emerald-600"
                                >
                                    {{ g.jtm }} JTM/mgg
                                </p>
                            </td>
                            <td>
                                <template
                                    v-if="
                                        g.status_sertifikasi ===
                                        'Sudah Sertifikasi'
                                    "
                                >
                                    <span
                                        class="inline-flex rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300"
                                    >
                                        Sudah
                                    </span>
                                    <p
                                        class="mt-0.5 font-mono text-[10px] text-muted-foreground"
                                    >
                                        NRG: {{ g.nrg || "-" }}
                                    </p>
                                </template>
                                <span
                                    v-else
                                    class="inline-flex rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:text-amber-300"
                                >
                                    Belum
                                </span>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                    :class="
                                        g.status_aktif === 'Aktif'
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{ g.status_aktif }}
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <Link
                                        :href="`/emis/guru/${g.id}/edit`"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 transition-colors hover:bg-emerald-500/10"
                                        title="Edit GTK"
                                    >
                                        <Pencil class="size-4" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 transition-colors hover:bg-red-500/10"
                                        title="Hapus GTK"
                                        @click="deleteTarget = g"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center gap-2 px-6 py-16 text-center"
            >
                <span
                    class="flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
                >
                    <UserCheck class="size-5" />
                </span>
                <p class="text-sm font-semibold">
                    Tidak ada data GTK yang sesuai filter
                </p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Ubah kata kunci pencarian, reset filter, atau tambahkan data
                    guru baru.
                </p>
                <button type="button" class="chip mt-2" @click="resetFilters">
                    Reset Filter
                </button>
            </div>

            <Pagination :paginator="gurus" />
        </section>

        <!-- Dialog Konfirmasi Hapus GTK -->
        <Dialog
            :open="deleteTarget !== null"
            @update:open="(val) => !val && (deleteTarget = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus Data Guru / GTK?</DialogTitle>
                    <DialogDescription>
                        Data GTK
                        <strong>{{ deleteTarget?.nama_lengkap_gelar }}</strong>
                        akan dihapus permanen dari sistem EMIS.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="deleteTarget = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
                        @click="confirmDelete"
                    >
                        {{ isDeleting ? "Menghapus…" : "Ya, Hapus" }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
