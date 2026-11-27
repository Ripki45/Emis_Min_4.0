<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
    ArrowLeftRight,
    FileSpreadsheet,
    FileText,
    Printer,
    UserPlus,
} from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import SuratPindahSheet from "@/components/emis/SuratPindahSheet.vue";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { printElement } from "@/lib/print";
import type { MadrasahProfileData, MutasiStudentItem } from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Mutasi Masuk & Keluar", href: "/emis/mutasi" },
        ],
    },
});

const props = defineProps<{
    activeStudents: MutasiStudentItem[];
    mutasiMasuk: MutasiStudentItem[];
    mutasiKeluar: MutasiStudentItem[];
    profile: MadrasahProfileData;
    stats: {
        masuk: number;
        keluar: number;
        lulus: number;
        putus: number;
    };
}>();

// Form Proses Mutasi Keluar Cepat
const mutasiForm = useForm({
    student_id: (props.activeStudents[0]?.id ?? "") as number | "",
    alasan: "Mutasi / Pindah Sekolah",
    tgl_keluar: new Date().toISOString().slice(0, 10),
    no_surat: "",
    sekolah_tujuan: "",
    keterangan: "",
});

function submitMutasiKeluar() {
    if (!mutasiForm.student_id) {
        toast.error("Tidak ada siswa aktif yang dipilih.");
        return;
    }

    mutasiForm.post("/emis/mutasi/keluar", {
        preserveScroll: true,
        onSuccess: () => {
            mutasiForm.no_surat = "";
            mutasiForm.sekolah_tujuan = "";
            mutasiForm.keterangan = "";
            mutasiForm.student_id = props.activeStudents[0]?.id ?? "";
            toast.success("Mutasi keluar siswa berhasil dicatat.");
        },
        onError: (errors) => {
            const firstMsg = Object.values(errors)[0];
            toast.error(firstMsg || "Gagal memproses mutasi keluar.");
        },
    });
}

// Modal Surat Keterangan Pindah
const showSuratModal = ref(false);
const selectedSuratStudentId = ref<number | null>(null);
const spNomor = ref("B-001/Mi.10.07.01/PP.00.4/2026");
const spPermintaan = ref("Orang Tua / Wali Siswa");
const spNoEmis = ref("");
const spBerkas = ref(
    "Rapor Asli, Surat Keterangan Kelakuan Baik, dan Bukti Mutasi EMIS 4.0",
);
const suratPrintRef = ref<HTMLElement | null>(null);

const allSelectableStudents = computed<MutasiStudentItem[]>(() => {
    const map = new Map<number, MutasiStudentItem>();
    [...props.mutasiKeluar, ...props.activeStudents].forEach((s) =>
        map.set(s.id, s),
    );
    return Array.from(map.values());
});

const selectedSuratStudent = computed<MutasiStudentItem | null>(() => {
    if (!selectedSuratStudentId.value) return null;
    return (
        allSelectableStudents.value.find(
            (s) => s.id === selectedSuratStudentId.value,
        ) ?? null
    );
});

function openSuratPindah(student: MutasiStudentItem) {
    selectedSuratStudentId.value = student.id;
    spNoEmis.value = student.no_seri_ijazah_madrasah ?? "";
    showSuratModal.value = true;
}

function handlePrintSurat() {
    if (!selectedSuratStudent.value) return;
    printElement(
        suratPrintRef.value,
        `Surat Keterangan Pindah - ${selectedSuratStudent.value.nama}`,
    );
}

function statusBadgeClass(status: string): string {
    if (status === "Lulus") {
        return "bg-purple-500/15 text-purple-700 dark:text-purple-300";
    }
    if (status === "Putus Sekolah") {
        return "bg-red-500/15 text-red-700 dark:text-red-300";
    }
    return "bg-amber-500/15 text-amber-700 dark:text-amber-300";
}

// Ekspor Excel Mutasi
function exportMutasiExcel(type: "ALL" | "MASUK" | "KELUAR") {
    let list: MutasiStudentItem[] = [];

    if (type === "MASUK") {
        list = props.mutasiMasuk;
    } else if (type === "KELUAR") {
        list = props.mutasiKeluar;
    } else {
        const map = new Map<number, MutasiStudentItem>();
        [...props.mutasiMasuk, ...props.mutasiKeluar].forEach((s) =>
            map.set(s.id, s),
        );
        list = Array.from(map.values());
    }

    if (list.length === 0) {
        toast.error("Belum ada data mutasi untuk diekspor.");
        return;
    }

    const rows = list.map((s, idx) => ({
        NO: idx + 1,
        NAMA_SISWA: s.nama,
        NISN: s.nisn,
        ROMBEL: s.rombel ?? "",
        STATUS_SISWA: s.status_siswa,
        JENIS_PENDAFTARAN: s.jenis_pendaftaran,
        TGL_MASUK: s.tgl_masuk ?? "",
        ASAL_SEKOLAH: s.asal_sekolah ?? "",
        TGL_KELUAR: s.tgl_keluar ?? "",
        SEKOLAH_TUJUAN: s.sekolah_tujuan ?? "",
        NO_SURAT_IJAZAH: s.no_seri_ijazah_madrasah ?? "",
        KETERANGAN_KELUAR: s.keterangan_keluar ?? "",
    }));

    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Mutasi_MI");
    XLSX.writeFile(wb, `Rekap_Mutasi_MIN1_Ciamis_${type}.xlsx`);
    toast.success(`Berhasil mengekspor ${rows.length} baris rekap mutasi.`);
}
</script>

<template>
    <Head title="Mutasi Masuk & Keluar" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Mutasi Masuk, Mutasi Keluar & Surat Keterangan Pindah"
            description="Kelola siswa pindahan masuk, mutasi keluar, cetak surat pindah ber-kop resmi madrasah, dan ekspor laporan mutasi ke Excel."
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="exportMutasiExcel('ALL')"
                >
                    <FileSpreadsheet class="size-3.5 text-emerald-600" />
                    Export Rekap Mutasi (.xlsx)
                </button>
                <Link
                    href="/emis/siswa/create?jenis_pendaftaran=Pindahan&step=2"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-600 px-3.5 text-sm font-medium text-white shadow-sm hover:bg-blue-700"
                >
                    <UserPlus class="size-4" />
                    Input Mutasi Masuk
                </Link>
            </template>
        </PageHeader>

        <!-- 4 Kartu Ringkasan Mutasi -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Mutasi Masuk (Pindahan)
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ stats.masuk }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Mutasi Keluar / Pindah
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-amber-600">
                    {{ stats.keluar }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Lulus / Alumni MI</p>
                <p class="mt-1 text-2xl font-bold tabular text-purple-600">
                    {{ stats.lulus }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Putus Sekolah / Lainnya
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-red-600">
                    {{ stats.putus }}
                </p>
            </div>
        </div>

        <!-- Form Proses Mutasi Keluar / Lulus Cepat -->
        <form
            class="surface space-y-4 p-5 text-xs"
            @submit.prevent="submitMutasiKeluar"
        >
            <div class="flex items-center gap-2 border-b border-border/60 pb-3">
                <ArrowLeftRight class="size-4 text-amber-600" />
                <h2 class="text-sm font-semibold">
                    Proses Mutasi Keluar / Lulus Cepat
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1.5 block font-semibold">
                        Pilih Siswa Aktif
                    </label>
                    <select
                        v-model="mutasiForm.student_id"
                        class="field font-semibold"
                        :disabled="activeStudents.length === 0"
                    >
                        <option v-if="activeStudents.length === 0" value="">
                            Tidak ada siswa aktif
                        </option>
                        <option
                            v-for="s in activeStudents"
                            :key="s.id"
                            :value="s.id"
                        >
                            {{ s.nama }} (Kelas {{ s.rombel || "-" }})
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Alasan Keluar
                    </label>
                    <select
                        v-model="mutasiForm.alasan"
                        class="field font-semibold"
                    >
                        <option value="Mutasi / Pindah Sekolah">
                            Mutasi / Pindah Sekolah
                        </option>
                        <option value="Lulus">Lulus</option>
                        <option value="Mengundurkan Diri">
                            Mengundurkan Diri
                        </option>
                        <option value="Putus Sekolah">Putus Sekolah</option>
                        <option value="Wafat">Wafat</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Tanggal Keluar
                    </label>
                    <input
                        v-model="mutasiForm.tgl_keluar"
                        type="date"
                        class="field"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        No. Surat Pindah / Seri Ijazah MI
                    </label>
                    <input
                        v-model="mutasiForm.no_surat"
                        type="text"
                        placeholder="Contoh: B-001/... atau MI-26/..."
                        class="field font-mono"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Sekolah / Madrasah Tujuan
                    </label>
                    <input
                        v-model="mutasiForm.sekolah_tujuan"
                        type="text"
                        placeholder="Contoh: MIN 2 Ciamis / MTsN 1 Ciamis"
                        class="field"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Keterangan
                    </label>
                    <input
                        v-model="mutasiForm.keterangan"
                        type="text"
                        placeholder="Alasan pindah / catatan tambahan"
                        class="field"
                    />
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="
                        mutasiForm.processing || activeStudents.length === 0
                    "
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-amber-600 px-5 text-xs font-bold text-white shadow-sm hover:bg-amber-700 disabled:opacity-60"
                >
                    {{
                        mutasiForm.processing
                            ? "Memproses…"
                            : "Simpan & Proses Mutasi Keluar"
                    }}
                </button>
            </div>
        </form>

        <!-- Dua Tabel Riwayat Mutasi Masuk & Keluar -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Daftar Mutasi Masuk -->
            <section class="surface overflow-hidden">
                <div
                    class="flex items-center justify-between border-b border-border/60 bg-blue-500/5 px-4 py-3"
                >
                    <h3 class="text-xs font-bold">
                        Daftar Mutasi Masuk ({{ mutasiMasuk.length }})
                    </h3>
                    <button
                        type="button"
                        class="chip gap-1 text-[11px]"
                        @click="exportMutasiExcel('MASUK')"
                    >
                        <FileSpreadsheet class="size-3.5 text-emerald-600" />
                        Export Excel
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Rombel</th>
                                <th>Tgl Masuk &amp; Asal</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="mutasiMasuk.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    Belum ada data siswa mutasi masuk.
                                </td>
                            </tr>
                            <tr v-for="s in mutasiMasuk" :key="s.id">
                                <td>
                                    <p class="font-bold uppercase">
                                        {{ s.nama }}
                                    </p>
                                    <p
                                        class="font-mono text-[10px] text-muted-foreground"
                                    >
                                        {{ s.nisn }}
                                    </p>
                                </td>
                                <td class="font-semibold">
                                    {{ s.rombel || "-" }}
                                </td>
                                <td>
                                    <p>{{ s.tgl_masuk || "-" }}</p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ s.asal_sekolah || "-" }}
                                    </p>
                                </td>
                                <td class="text-right">
                                    <Link
                                        :href="`/emis/siswa/${s.id}/edit`"
                                        class="text-xs font-semibold text-blue-600 hover:underline"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Daftar Mutasi Keluar & Lulus -->
            <section class="surface overflow-hidden">
                <div
                    class="flex items-center justify-between border-b border-border/60 bg-amber-500/5 px-4 py-3"
                >
                    <h3 class="text-xs font-bold">
                        Daftar Mutasi Keluar &amp; Lulus ({{
                            mutasiKeluar.length
                        }})
                    </h3>
                    <button
                        type="button"
                        class="chip gap-1 text-[11px]"
                        @click="exportMutasiExcel('KELUAR')"
                    >
                        <FileSpreadsheet class="size-3.5 text-emerald-600" />
                        Export Excel
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Status</th>
                                <th>Tgl &amp; Tujuan</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="mutasiKeluar.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    Belum ada data mutasi keluar atau lulus.
                                </td>
                            </tr>
                            <tr v-for="s in mutasiKeluar" :key="s.id">
                                <td>
                                    <p class="font-bold uppercase">
                                        {{ s.nama }}
                                    </p>
                                    <p
                                        class="font-mono text-[10px] text-muted-foreground"
                                    >
                                        {{ s.nisn }}
                                    </p>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="
                                            statusBadgeClass(s.status_siswa)
                                        "
                                    >
                                        {{ s.status_siswa }}
                                    </span>
                                </td>
                                <td>
                                    <p>{{ s.tgl_keluar || "-" }}</p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        &rarr; {{ s.sekolah_tujuan || "-" }}
                                    </p>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:underline dark:text-amber-400"
                                        @click="openSuratPindah(s)"
                                    >
                                        <FileText class="size-3.5" />
                                        Surat Pindah
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- MODAL SURAT KETERANGAN PINDAH -->
        <Dialog v-model:open="showSuratModal">
            <DialogContent
                class="flex max-h-[92vh] max-w-4xl flex-col overflow-hidden p-0"
            >
                <DialogHeader
                    class="flex flex-row items-center justify-between border-b border-border px-5 py-3.5"
                >
                    <div>
                        <DialogTitle class="text-sm">
                            Cetak Surat Keterangan Pindah Madrasah
                        </DialogTitle>
                        <DialogDescription class="text-xs">
                            Sesuaikan nomor surat, nomor bukti EMIS, dan
                            lampiran sebelum mencetak.
                        </DialogDescription>
                    </div>
                    <button
                        type="button"
                        class="mr-6 inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-700"
                        @click="handlePrintSurat"
                    >
                        <Printer class="size-3.5" />
                        Cetak Surat
                    </button>
                </DialogHeader>

                <!-- Pengaturan Field Surat Real-Time -->
                <div
                    class="grid grid-cols-1 gap-2.5 border-b border-border bg-muted/40 p-4 text-xs sm:grid-cols-4"
                >
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pilih Siswa
                        </label>
                        <select
                            v-model="selectedSuratStudentId"
                            class="field py-1.5"
                        >
                            <option
                                v-for="s in allSelectableStudents"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{ s.nama }} ({{ s.status_siswa }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Nomor Surat
                        </label>
                        <input
                            v-model="spNomor"
                            type="text"
                            class="field py-1.5 font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Permintaan Dari
                        </label>
                        <input
                            v-model="spPermintaan"
                            type="text"
                            class="field py-1.5"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. Bukti Mutasi EMIS
                        </label>
                        <input
                            v-model="spNoEmis"
                            type="text"
                            class="field py-1.5 font-mono"
                        />
                    </div>
                    <div class="sm:col-span-4">
                        <label class="mb-1 block font-semibold">
                            Berkas Lampiran
                        </label>
                        <input
                            v-model="spBerkas"
                            type="text"
                            class="field py-1.5"
                        />
                    </div>
                </div>

                <!-- Area Pratinjau Cetak -->
                <div
                    ref="suratPrintRef"
                    class="overflow-y-auto bg-slate-100 p-4 dark:bg-slate-900"
                >
                    <SuratPindahSheet
                        v-if="selectedSuratStudent"
                        :student="selectedSuratStudent"
                        :profile="profile"
                        :nomor-surat="spNomor"
                        :permintaan-dari="spPermintaan"
                        :no-mutasi-emis="spNoEmis"
                        :berkas-lampiran="spBerkas"
                    />
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
