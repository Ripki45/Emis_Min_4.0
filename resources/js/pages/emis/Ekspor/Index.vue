<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    BookMarked,
    Database,
    Download,
    FileSpreadsheet,
    Trash2,
    Upload,
} from "@lucide/vue";
import { ref } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type { StudentItem } from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Ekspor & Impor XLSX", href: "/emis/ekspor" },
        ],
    },
});

const props = defineProps<{
    headers: string[];
    counts: {
        students: number;
        gurus: number;
        rombels: number;
        rdm_scores: number;
    };
}>();

const isExporting = ref(false);
const isImportingExcel = ref(false);
const showKamusDialog = ref(false);
const showClearDialog = ref(false);
const isClearing = ref(false);

const restoreForm = useForm({
    file: null as File | null,
});

async function exportStudentsExcel() {
    isExporting.value = true;
    try {
        const res = await fetch("/emis/ekspor/students-json");
        const payload = (await res.json()) as { students: StudentItem[] };

        const rows = payload.students.map((s) => ({
            ID: s.id,
            STATUS_FOTO_3X4: s.foto ? "ADA_FOTO" : "KOSONG",
            NIS_LOKAL: s.nis_lokal ?? "",
            NISN: s.nisn ?? "",
            NIK: s.nik ?? "",
            NO_KK: s.no_kk ?? "",
            NAMA_LENGKAP: s.nama ?? "",
            TEMPAT_LAHIR: s.tempat_lahir ?? "",
            TANGGAL_LAHIR: s.tgl_lahir ?? "",
            JENIS_KELAMIN: s.jk ?? "",
            AGAMA: s.agama ?? "",
            KEWARGANEGARAAN: s.kewarganegaraan ?? "",
            ANAK_KE: s.anak_ke ?? 1,
            JML_SAUDARA: s.jml_saudara ?? 0,
            NO_HP: s.hp_siswa ?? "",
            HOBI: s.hobi ?? "",
            CITA_CITA: s.cita_cita ?? "",
            TINGKAT_KELAS: s.tingkat ?? "",
            NAMA_ROMBEL: s.rombel ?? "",
            STATUS_SISWA: s.status_siswa ?? "",
            TGL_MASUK: s.tgl_masuk ?? "",
            JENIS_PENDAFTARAN: s.jenis_pendaftaran ?? "",
            ASAL_SEKOLAH: s.asal_sekolah ?? "",
            NPSN_ASAL: s.npsn_asal ?? "",
            NO_SERI_IJAZAH_ASAL: s.no_ijazah_asal ?? "",
            NO_UN_SEBELUMNYA: s.no_un_sebelumnya ?? "",
            JENIS_TEMPAT_TINGGAL: s.tempat_tinggal ?? "",
            NSP_PESANTREN: s.nsp_pesantren ?? "",
            NAMA_PESANTREN: s.nama_pondok ?? "",
            ALAMAT_JALAN: s.alamat_jalan ?? "",
            RT: s.rt ?? "",
            RW: s.rw ?? "",
            KELURAHAN_DESA: s.desa ?? "",
            KECAMATAN: s.kecamatan ?? "",
            KABUPATEN_KOTA: s.kabupaten ?? "",
            PROVINSI: s.provinsi ?? "",
            KODE_POS: s.kode_pos ?? "",
            JARAK_KE_MADRASAH: s.jarak ?? "",
            TRANSPORTASI: s.transportasi ?? "",
            WAKTU_TEMPUH: s.waktu_tempuh ?? "",
            NAMA_AYAH: s.ayah_nama ?? "",
            STATUS_AYAH: s.ayah_status ?? "",
            NIK_AYAH: s.ayah_nik ?? "",
            TTL_AYAH: s.ayah_ttl ?? "",
            PENDIDIKAN_AYAH: s.ayah_pendidikan ?? "",
            PEKERJAAN_AYAH: s.ayah_pekerjaan ?? "",
            PENGHASILAN_AYAH: s.ayah_penghasilan ?? "",
            NAMA_IBU: s.ibu_nama ?? "",
            STATUS_IBU: s.ibu_status ?? "",
            NIK_IBU: s.ibu_nik ?? "",
            TTL_IBU: s.ibu_ttl ?? "",
            PENDIDIKAN_IBU: s.ibu_pendidikan ?? "",
            PEKERJAAN_IBU: s.ibu_pekerjaan ?? "",
            PENGHASILAN_IBU: s.ibu_penghasilan ?? "",
            ORTU_HP: s.ortu_hp ?? "",
            NAMA_WALI: s.wali_nama ?? "",
            NIK_WALI: s.wali_nik ?? "",
            PEKERJAAN_WALI: s.wali_pekerjaan ?? "",
            PENGHASILAN_WALI: s.wali_penghasilan ?? "",
            HUBUNGAN_WALI: s.wali_hubungan ?? "",
            WALI_HP: s.wali_hp ?? "",
            STATUS_PIP: s.status_pip ?? "",
            NO_KIP: s.no_kip ?? "",
            NO_REKENING_PIP: s.rek_pip ?? "",
            NAMA_REKENING_PIP: s.nama_rek_pip ?? "",
            STATUS_PKH: s.status_pkh ?? "",
            NO_PKH: s.no_pkh ?? "",
            STATUS_KKS: s.status_kks ?? "",
            NO_KKS: s.no_kks ?? "",
            TINGGI_BADAN: s.tb ?? "",
            BERAT_BADAN: s.bb ?? "",
            LINGKAR_KEPALA: s.lingkar_kepala ?? "",
            GOLONGAN_DARAH: s.gol_darah ?? "",
            KEBUTUHAN_KHUSUS: s.disabilitas ?? "",
            KELUAR_DARI_MADRASAH: s.keluar_dari_madrasah ?? "",
            TANGGAL_KELUAR: s.tgl_keluar ?? "",
            NO_SERI_IJAZAH_MADRASAH: s.no_seri_ijazah_madrasah ?? "",
            SEKOLAH_TUJUAN: s.sekolah_tujuan ?? "",
            KETERANGAN_KELUAR: s.keterangan_keluar ?? "",
        }));

        const ws = XLSX.utils.json_to_sheet(rows);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "EMIS_Siswa_MI");
        XLSX.writeFile(wb, "Data_Siswa_MIN1_Ciamis_EMIS4.xlsx");
        toast.success(
            `Berhasil mengekspor ${rows.length} data siswa ke Excel.`,
        );
    } catch {
        toast.error("Gagal mengekspor data siswa ke Excel.");
    } finally {
        isExporting.value = false;
    }
}

function downloadBlankTemplate() {
    const emptyRow: Record<string, string> = {};
    props.headers.forEach((h) => {
        emptyRow[h] = "";
    });
    emptyRow.TINGKAT_KELAS = "1";
    emptyRow.NAMA_ROMBEL = "1-A";
    emptyRow.STATUS_SISWA = "Aktif";
    emptyRow.JENIS_KELAMIN = "L";
    emptyRow.AGAMA = "Islam";

    const ws = XLSX.utils.json_to_sheet([emptyRow]);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Template_EMIS_MI");
    XLSX.writeFile(wb, "Template_Kosong_Siswa_MIN1_Ciamis.xlsx");
    toast.success("Template Excel EMIS berhasil diunduh.");
}

function handleImportStudentsExcel(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    isImportingExcel.value = true;
    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const wb = XLSX.read(e.target?.result, { type: "array" });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const rows = XLSX.utils.sheet_to_json<
                Record<string, string | number | boolean | null>
            >(ws, { defval: "" });

            if (!rows.length) {
                toast.error("Berkas Excel tidak memiliki baris data.");
                isImportingExcel.value = false;
                return;
            }

            router.post(
                "/emis/ekspor/import-students",
                { rows },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        toast.success("Impor data siswa dari Excel selesai.");
                    },
                    onError: () => {
                        toast.error("Gagal memproses impor Excel siswa.");
                    },
                    onFinish: () => {
                        isImportingExcel.value = false;
                    },
                },
            );
        } catch {
            toast.error("Berkas Excel tidak valid atau rusak.");
            isImportingExcel.value = false;
        } finally {
            input.value = "";
        }
    };
    reader.readAsArrayBuffer(file);
}

function downloadBackupJson() {
    window.location.href = "/emis/ekspor/backup-json";
    toast.success("Mengunduh file backup penuh database (.json)…");
}

function handleRestoreJson(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    restoreForm.file = file;
    restoreForm.post("/emis/ekspor/restore-json", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            restoreForm.file = null;
            toast.success(
                "Database berhasil dipulihkan dari file backup JSON.",
            );
        },
        onError: (errors) => {
            toast.error(errors.file || "File backup JSON tidak valid.");
        },
        onFinish: () => {
            input.value = "";
        },
    });
}

function confirmClearData() {
    isClearing.value = true;
    router.post(
        "/emis/ekspor/clear-data",
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                showClearDialog.value = false;
                toast.success(
                    "Seluruh data siswa, RDM, dan GTK berhasil dikosongkan.",
                );
            },
            onFinish: () => {
                isClearing.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Ekspor, Impor & Cadangan Database EMIS" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Ekspor, Impor & Cadangan Database EMIS 4.0"
            description="Unduh seluruh data siswa dalam format Excel (.xlsx) standar EMIS, backup/restore JSON, lihat kamus kolom, atau kosongkan data sampel."
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="showKamusDialog = true"
                >
                    <BookMarked class="size-3.5 text-emerald-600" />
                    Kamus Kolom EMIS ({{ headers.length }})
                </button>
            </template>
        </PageHeader>

        <!-- Ringkasan Isi Database Saat Ini -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total Siswa</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ counts.students }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total GTK</p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ counts.gurus }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Rombel Terdaftar</p>
                <p class="mt-1 text-2xl font-bold tabular">
                    {{ counts.rombels }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Entri Nilai RDM</p>
                <p class="mt-1 text-2xl font-bold tabular text-purple-600">
                    {{ counts.rdm_scores }}
                </p>
            </div>
        </div>

        <!-- Panel Ekspor & Impor Excel -->
        <div class="grid grid-cols-1 gap-4 text-xs md:grid-cols-2">
            <section
                class="surface space-y-3 border-emerald-200/80 bg-emerald-50/40 p-5 dark:border-emerald-900/50 dark:bg-emerald-950/20"
            >
                <div class="flex items-center gap-2 text-sm font-bold">
                    <FileSpreadsheet class="size-4 text-emerald-600" />
                    <span>Ekspor &amp; Template Excel (.xlsx)</span>
                </div>
                <p class="text-muted-foreground">
                    Mengekspor seluruh atribut siswa sesuai kamus kolom standar
                    EMIS Kemenag RI (NISN, NIK, No. KK, Orang Tua, PIP/PKH/KKS,
                    dan Ijazah MI).
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <button
                        type="button"
                        :disabled="isExporting"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                        @click="exportStudentsExcel"
                    >
                        <Download class="size-4" />
                        {{
                            isExporting
                                ? "Mengekspor…"
                                : "Unduh Excel Data Siswa (.xlsx)"
                        }}
                    </button>
                    <button
                        type="button"
                        class="chip h-9"
                        @click="downloadBlankTemplate"
                    >
                        Template Kosong (.xlsx)
                    </button>
                </div>
            </section>

            <section
                class="surface space-y-3 border-blue-200/80 bg-blue-50/40 p-5 dark:border-blue-900/50 dark:bg-blue-950/20"
            >
                <div class="flex items-center gap-2 text-sm font-bold">
                    <Upload class="size-4 text-blue-600" />
                    <span>Impor Data Siswa dari Excel (.xlsx)</span>
                </div>
                <p class="text-muted-foreground">
                    Unggah berkas Excel sesuai format template EMIS untuk
                    menambah atau memperbarui data siswa secara massal (berbasis
                    10 digit NISN &amp; 16 digit NIK).
                </p>
                <div class="pt-1">
                    <label
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-blue-600 px-4 font-bold text-white shadow-sm hover:bg-blue-700"
                        :class="{
                            'pointer-events-none opacity-60': isImportingExcel,
                        }"
                    >
                        <Upload class="size-4" />
                        {{
                            isImportingExcel
                                ? "Mengimpor…"
                                : "Pilih File Excel (.xlsx)"
                        }}
                        <input
                            type="file"
                            accept=".xlsx,.xls"
                            class="hidden"
                            @change="handleImportStudentsExcel"
                        />
                    </label>
                </div>
            </section>
        </div>

        <!-- Cadangan Penuh Database JSON -->
        <section
            class="surface flex flex-col justify-between gap-4 p-5 text-xs sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2 text-sm font-bold">
                    <Database class="size-4 text-muted-foreground" />
                    <span>
                        Cadangan Penuh Database JSON (Siswa, Nilai RDM, Data
                        GTK, Rombel &amp; Profil Madrasah)
                    </span>
                </div>
                <p class="text-muted-foreground">
                    Cadangkan seluruh isi database ke berkas <code>.json</code>
                    agar mudah dipulihkan kapan saja. Mendukung restore file
                    backup dari Laravel maupun dari versi HTML sebelumnya.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-foreground px-3.5 font-bold text-background hover:opacity-90"
                    @click="downloadBackupJson"
                >
                    <Download class="size-3.5" />
                    Backup Database (.json)
                </button>
                <label
                    class="chip h-9 cursor-pointer gap-1.5 font-semibold"
                    :class="{
                        'pointer-events-none opacity-60':
                            restoreForm.processing,
                    }"
                >
                    <Upload class="size-3.5" />
                    {{
                        restoreForm.processing
                            ? "Memulihkan…"
                            : "Restore Database (.json)"
                    }}
                    <input
                        type="file"
                        accept=".json"
                        class="hidden"
                        @change="handleRestoreJson"
                    />
                </label>
            </div>
        </section>

        <!-- Zona Berbahaya: Kosongkan Data Sampel -->
        <section
            class="surface flex flex-col justify-between gap-4 border-red-200/80 bg-red-50/50 p-5 text-xs sm:flex-row sm:items-center dark:border-red-900/50 dark:bg-red-950/20"
        >
            <div class="space-y-1">
                <div
                    class="flex items-center gap-2 text-sm font-bold text-red-800 dark:text-red-300"
                >
                    <Trash2 class="size-4 text-red-600" />
                    <span>Mulai dari Awal (Kosongkan Data Sampel)</span>
                </div>
                <p class="text-red-800/80 dark:text-red-200/80">
                    Menghapus seluruh data siswa, nilai RDM, dan data GTK saat
                    ini agar operator dapat menginput atau mengimpor data asli
                    madrasah dari nol. Profil madrasah &amp; daftar rombel tetap
                    dipertahankan.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-red-600 px-4 font-bold text-white shadow-sm hover:bg-red-700"
                @click="showClearDialog = true"
            >
                <Trash2 class="size-3.5" />
                Kosongkan Data Siswa &amp; Guru
            </button>
        </section>

        <!-- MODAL KAMUS KOLOM EMIS -->
        <Dialog v-model:open="showKamusDialog">
            <DialogContent
                class="flex max-h-[85vh] max-w-3xl flex-col overflow-hidden p-0"
            >
                <DialogHeader class="border-b border-border px-5 py-3.5">
                    <DialogTitle class="text-sm">
                        Kamus Referensi Kolom Excel EMIS 4.0 ({{
                            headers.length
                        }}
                        Kolom)
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Gunakan nama header tepat seperti daftar di bawah saat
                        menyiapkan berkas impor Excel.
                    </DialogDescription>
                </DialogHeader>
                <div class="overflow-y-auto p-4 text-xs">
                    <table
                        class="w-full border-collapse border border-border text-left"
                    >
                        <thead class="bg-muted font-bold">
                            <tr>
                                <th class="w-12 border border-border p-2">
                                    No
                                </th>
                                <th class="border border-border p-2">
                                    Nama Header Kolom
                                </th>
                                <th class="border border-border p-2">
                                    Standar Data
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(h, idx) in headers" :key="h">
                                <td
                                    class="border border-border p-1.5 font-mono text-muted-foreground"
                                >
                                    {{ idx + 1 }}
                                </td>
                                <td
                                    class="border border-border p-1.5 font-mono font-bold text-emerald-700 dark:text-emerald-400"
                                >
                                    {{ h }}
                                </td>
                                <td class="border border-border p-1.5">
                                    EMIS 4.0 MI Kemenag RI
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </DialogContent>
        </Dialog>

        <!-- MODAL KONFIRMASI KOSONGKAN DATA -->
        <Dialog v-model:open="showClearDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Kosongkan Seluruh Data Siswa &amp; Guru?
                    </DialogTitle>
                    <DialogDescription>
                        Seluruh data siswa ({{ counts.students }}), nilai RDM
                        ({{ counts.rdm_scores }}), dan data GTK ({{
                            counts.gurus
                        }}) akan dihapus permanen. Pastikan kamu sudah mengunduh
                        Backup JSON terlebih dahulu jika masih diperlukan.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showClearDialog = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isClearing"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
                        @click="confirmClearData"
                    >
                        {{
                            isClearing ? "Mengosongkan…" : "Ya, Kosongkan Semua"
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
