<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import {
    Download,
    FileSpreadsheet,
    GraduationCap,
    PencilLine,
    Printer,
    Save,
    Search,
    Upload,
} from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import TranskripRdmSheet from "@/components/emis/TranskripRdmSheet.vue";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { printElement } from "@/lib/print";
import type {
    MadrasahProfileData,
    RdmScoreMatrix,
    RdmStudentItem,
    RombelOption,
} from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Nilai RDM MI (Smt 1 - 12)", href: "/emis/rdm" },
        ],
    },
});

const props = defineProps<{
    students: RdmStudentItem[];
    rombels: RombelOption[];
    profile: MadrasahProfileData;
    subjects: string[];
    semesters: number[];
}>();

const semesterLabels: Record<number, string> = {
    1: "Semester 1 (Kls 1 Ganjil)",
    2: "Semester 2 (Kls 1 Genap)",
    3: "Semester 3 (Kls 2 Ganjil)",
    4: "Semester 4 (Kls 2 Genap)",
    5: "Semester 5 (Kls 3 Ganjil)",
    6: "Semester 6 (Kls 3 Genap)",
    7: "Semester 7 (Kls 4 Ganjil)",
    8: "Semester 8 (Kls 4 Genap)",
    9: "Semester 9 (Kls 5 Ganjil)",
    10: "Semester 10 (Kls 5 Genap)",
    11: "Semester 11 (Kls 6 Ganjil)",
    12: "Semester 12 (Kls 6 Genap)",
};

function semesterShortLabel(smt: number): string {
    const kls = Math.ceil(smt / 2);
    const half = smt % 2 === 1 ? 1 : 2;
    return `K${kls}.${half}`;
}

// Filter & Pencarian Tabel Leger
const search = ref("");
const filterRombel = ref("all");

const filteredStudents = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.students.filter((s) => {
        const matchQ =
            !q ||
            s.nama.toLowerCase().includes(q) ||
            (s.nisn ?? "").toLowerCase().includes(q);
        const matchR =
            filterRombel.value === "all" || s.rombel === filterRombel.value;
        return matchQ && matchR;
    });
});

function getSemesterAvg(student: RdmStudentItem, smt: number): number | null {
    const vals = props.subjects
        .map((subj) => student.scores?.[subj]?.[smt])
        .filter((v): v is number => typeof v === "number" && !Number.isNaN(v));
    if (vals.length === 0) return null;
    return vals.reduce((a, b) => a + b, 0) / vals.length;
}

function getOverallAvg(student: RdmStudentItem): string {
    const avgs = props.semesters
        .map((smt) => getSemesterAvg(student, smt))
        .filter((v): v is number => v !== null);
    if (avgs.length === 0) return "-";
    return (avgs.reduce((a, b) => a + b, 0) / avgs.length).toFixed(2);
}

// =========================================================================
// TEMPLATE, IMPORT & EXPORT EXCEL RDM MI
// =========================================================================
const templateSemester = ref<number>(1);
const importTargetSemester = ref<string>("AUTO");
const isImporting = ref(false);

function onTemplateSemesterChange() {
    importTargetSemester.value = String(templateSemester.value);
}

function downloadRdmTemplate() {
    const smt = templateSemester.value;
    const actives = props.students.filter((s) => s.status_siswa === "Aktif");
    const sourceList =
        actives.length > 0
            ? actives
            : [{ nisn: "0191234567", nama: "CONTOH SISWA MI", rombel: "1-A" }];

    const rows = sourceList.map((s) => {
        const row: Record<string, string | number> = {
            NISN: s.nisn,
            NAMA_SISWA: s.nama,
            ROMBEL: s.rombel ?? "",
            SEMESTER: smt,
        };
        props.subjects.forEach((subj) => {
            row[subj] = "";
        });
        return row;
    });

    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Template_RDM_MI");
    XLSX.writeFile(wb, `Template_Import_RDM_MI_Smt${smt}.xlsx`);
    toast.success(`Template RDM Semester ${smt} berhasil diunduh.`);
}

function handleImportRdmExcel(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    isImporting.value = true;
    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const wb = XLSX.read(e.target?.result, { type: "array" });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const rawRows = XLSX.utils.sheet_to_json<
                Record<string, string | number | null>
            >(ws, { defval: "" });

            const payloadRows: Array<{
                nisn: string;
                semester: number;
                scores: Array<{ subject: string; score: number }>;
            }> = [];

            rawRows.forEach((r) => {
                const nisn = String(r.NISN ?? "").trim();
                if (!nisn) return;

                const smt =
                    importTargetSemester.value === "AUTO"
                        ? Number(r.SEMESTER || 1)
                        : Number(importTargetSemester.value);

                if (!Number.isInteger(smt) || smt < 1 || smt > 12) return;

                const scores: Array<{ subject: string; score: number }> = [];
                props.subjects.forEach((subj) => {
                    const rawVal = subj.startsWith("IPAS")
                        ? r[subj] !== "" && r[subj] !== undefined
                            ? r[subj]
                            : (r["IPAS"] ?? "")
                        : r[subj];

                    if (
                        rawVal !== "" &&
                        rawVal !== null &&
                        rawVal !== undefined
                    ) {
                        const num = Number(rawVal);
                        if (!Number.isNaN(num) && num >= 0 && num <= 100) {
                            scores.push({ subject: subj, score: num });
                        }
                    }
                });

                if (scores.length > 0) {
                    payloadRows.push({ nisn, semester: smt, scores });
                }
            });

            if (payloadRows.length === 0) {
                toast.error(
                    "Tidak ada data nilai valid (0–100) pada file Excel tersebut.",
                );
                isImporting.value = false;
                return;
            }

            router.post(
                "/emis/rdm/import",
                { rows: payloadRows },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        toast.success(
                            `Impor nilai RDM selesai (${payloadRows.length} baris diproses).`,
                        );
                    },
                    onError: () => {
                        toast.error("Gagal mengimpor nilai RDM ke server.");
                    },
                    onFinish: () => {
                        isImporting.value = false;
                    },
                },
            );
        } catch {
            toast.error("File Excel RDM tidak valid atau rusak.");
            isImporting.value = false;
        } finally {
            input.value = "";
        }
    };
    reader.readAsArrayBuffer(file);
}

function exportAllRdmExcel() {
    if (props.students.length === 0) {
        toast.error("Belum ada data siswa untuk diekspor.");
        return;
    }

    const rows = props.students.map((s, idx) => {
        const row: Record<string, string | number> = {
            NO: idx + 1,
            NISN: s.nisn,
            NAMA_SISWA: s.nama,
            ROMBEL: s.rombel ?? "",
        };
        props.semesters.forEach((smt) => {
            const avg = getSemesterAvg(s, smt);
            row[`SMT_${smt}`] = avg !== null ? Number(avg.toFixed(2)) : "";
        });
        const overall = getOverallAvg(s);
        row.RATA_RATA = overall !== "-" ? Number(overall) : "";
        return row;
    });

    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Leger_RDM_MI");
    XLSX.writeFile(wb, "Leger_RDM_MIN1_Ciamis_12Smt.xlsx");
    toast.success("Leger RDM MI 12 Semester berhasil diekspor.");
}

// =========================================================================
// MODAL DETAIL & EDIT MATRIKS NILAI (13 MAPEL x 12 SEMESTER)
// =========================================================================
const editingStudent = ref<RdmStudentItem | null>(null);
const editGrid = ref<Record<string, Record<number, string>>>({});
const isSavingModal = ref(false);
const singlePrintRef = ref<HTMLElement | null>(null);

function openDetailModal(student: RdmStudentItem) {
    const grid: Record<string, Record<number, string>> = {};
    props.subjects.forEach((subj) => {
        grid[subj] = {};
        props.semesters.forEach((smt) => {
            const val = student.scores?.[subj]?.[smt];
            grid[subj][smt] =
                typeof val === "number" && !Number.isNaN(val)
                    ? String(val)
                    : "";
        });
    });
    editGrid.value = grid;
    editingStudent.value = student;
}

function getEditSubjectAvg(subject: string): string {
    const row = editGrid.value[subject];
    if (!row) return "-";
    const nums = props.semesters
        .map((smt) => row[smt])
        .filter((v) => v !== "" && !Number.isNaN(Number(v)))
        .map(Number);
    if (nums.length === 0) return "-";
    return (nums.reduce((a, b) => a + b, 0) / nums.length).toFixed(1);
}

const liveEditedStudent = computed<RdmStudentItem | null>(() => {
    if (!editingStudent.value) return null;
    const matrix: RdmScoreMatrix = {};
    props.subjects.forEach((subj) => {
        props.semesters.forEach((smt) => {
            const raw = editGrid.value[subj]?.[smt] ?? "";
            if (raw !== "" && !Number.isNaN(Number(raw))) {
                if (!matrix[subj]) matrix[subj] = {};
                matrix[subj][smt] = Number(raw);
            }
        });
    });
    return {
        ...editingStudent.value,
        scores: matrix,
    };
});

function saveModalScores() {
    if (!editingStudent.value) return;
    isSavingModal.value = true;

    const entries: Array<{
        subject: string;
        semester: number;
        score: number | null;
    }> = [];

    for (const subj of props.subjects) {
        for (const smt of props.semesters) {
            const raw = String(editGrid.value[subj]?.[smt] ?? "").trim();
            if (raw === "") {
                entries.push({ subject: subj, semester: smt, score: null });
            } else {
                const num = Number(raw);
                if (Number.isNaN(num) || num < 0 || num > 100) {
                    toast.error(
                        `Nilai tidak valid pada ${subj} Semester ${smt} (harus 0 - 100).`,
                    );
                    isSavingModal.value = false;
                    return;
                }
                entries.push({ subject: subj, semester: smt, score: num });
            }
        }
    }

    router.put(
        `/emis/rdm/${editingStudent.value.id}`,
        { scores: entries },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Nilai RDM MI berhasil disimpan permanen.");
                editingStudent.value = null;
            },
            onError: (errors) => {
                const firstMsg = Object.values(errors)[0];
                toast.error(firstMsg || "Gagal menyimpan nilai RDM.");
            },
            onFinish: () => {
                isSavingModal.value = false;
            },
        },
    );
}

function handlePrintSingleTranskrip() {
    if (!editingStudent.value) return;
    printElement(
        singlePrintRef.value,
        `Transkrip RDM MI - ${editingStudent.value.nama}`,
    );
}

// =========================================================================
// MODAL CETAK TRANSKRIP RDM MASSAL
// =========================================================================
const showBulkModal = ref(false);
const bulkFilter = ref<string>("AKTIF");
const bulkSort = ref<"AZ" | "ROMBEL_AZ">("AZ");
const bulkPrintRef = ref<HTMLElement | null>(null);

const bulkStudents = computed(() => {
    let list = [...props.students];
    if (bulkFilter.value === "AKTIF") {
        list = list.filter((s) => s.status_siswa === "Aktif");
    } else if (bulkFilter.value === "LULUS") {
        list = list.filter((s) => s.status_siswa === "Lulus");
    } else if (bulkFilter.value !== "ALL") {
        list = list.filter((s) => s.rombel === bulkFilter.value);
    }

    if (bulkSort.value === "ROMBEL_AZ") {
        list.sort(
            (a, b) =>
                (a.rombel ?? "").localeCompare(b.rombel ?? "", "id", {
                    numeric: true,
                }) || a.nama.localeCompare(b.nama, "id"),
        );
    } else {
        list.sort((a, b) => a.nama.localeCompare(b.nama, "id"));
    }

    return list;
});

function handlePrintBulkTranskrip() {
    if (bulkStudents.value.length === 0) {
        toast.error("Tidak ada data transkrip untuk dicetak.");
        return;
    }
    printElement(bulkPrintRef.value, "Transkrip Nilai RDM MI Massal");
}
</script>

<template>
    <Head title="Nilai RDM MI (Smt 1 - 12)" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Rapor Digital Madrasah (RDM) Khusus MI — 13 Mapel + IPAS"
            description="Impor nilai RDM via Excel, input/edit nilai tiap mata pelajaran MI (Semester 1 - 12 / Kelas 1 - 6), serta cetak transkrip satuan & massal."
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="exportAllRdmExcel"
                >
                    <FileSpreadsheet class="size-3.5 text-emerald-600" />
                    Ekspor Leger RDM (.xlsx)
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-purple-700 px-3.5 text-sm font-medium text-white shadow-sm hover:bg-purple-800"
                    @click="showBulkModal = true"
                >
                    <Printer class="size-4" />
                    Cetak Transkrip Massal
                </button>
            </template>
        </PageHeader>

        <!-- Bar Impor & Template Excel RDM -->
        <section
            class="surface grid grid-cols-1 items-end gap-3 p-4 text-xs md:grid-cols-3"
        >
            <div>
                <label class="mb-1.5 block font-semibold">
                    1. Unduh Template Excel RDM MI (13 Mapel)
                </label>
                <div class="flex gap-2">
                    <select
                        v-model.number="templateSemester"
                        class="field flex-1 font-medium"
                        @change="onTemplateSemesterChange"
                    >
                        <option
                            v-for="smt in semesters"
                            :key="smt"
                            :value="smt"
                        >
                            {{ semesterLabels[smt] }}
                        </option>
                    </select>
                    <button
                        type="button"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-semibold text-background hover:opacity-90"
                        @click="downloadRdmTemplate"
                    >
                        <Download class="size-3.5" />
                        Template MI
                    </button>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">
                    2. Target Semester Impor
                </label>
                <select
                    v-model="importTargetSemester"
                    class="field font-medium"
                >
                    <option value="AUTO">Otomatis dari Kolom SEMESTER</option>
                    <option
                        v-for="smt in semesters"
                        :key="`imp-${smt}`"
                        :value="String(smt)"
                    >
                        {{ semesterLabels[smt] }}
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">
                    3. Unggah File Excel Nilai RDM MI
                </label>
                <label
                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    :class="{ 'pointer-events-none opacity-60': isImporting }"
                >
                    <Upload class="size-3.5" />
                    {{
                        isImporting
                            ? "Mengimpor Nilai…"
                            : "Pilih & Impor File RDM (.xlsx)"
                    }}
                    <input
                        type="file"
                        accept=".xlsx,.xls"
                        class="hidden"
                        @change="handleImportRdmExcel"
                    />
                </label>
            </div>
        </section>

        <!-- Filter & Tabel Leger RDM 12 Semester -->
        <section class="surface overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-border/60 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="relative w-full sm:max-w-sm">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="search"
                        class="field pl-9"
                        placeholder="Cari Nama Siswa atau NISN…"
                    />
                </div>

                <select v-model="filterRombel" class="field w-full sm:w-52">
                    <option value="all">Semua Rombel MI</option>
                    <option v-for="r in rombels" :key="r.id" :value="r.kode">
                        Kelas {{ r.kode }}
                    </option>
                </select>
            </div>

            <div v-if="filteredStudents.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[1060px]">
                    <thead>
                        <tr>
                            <th class="w-10">No</th>
                            <th>Nama Siswa / NISN</th>
                            <th>Rombel</th>
                            <th
                                v-for="smt in semesters"
                                :key="`th-${smt}`"
                                :title="semesterLabels[smt]"
                                class="px-1.5 text-center"
                            >
                                S{{ smt }}
                            </th>
                            <th class="bg-emerald-500/10 text-center">Rata2</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(s, idx) in filteredStudents" :key="s.id">
                            <td class="font-mono text-muted-foreground">
                                {{ idx + 1 }}
                            </td>
                            <td>
                                <p class="font-bold uppercase">{{ s.nama }}</p>
                                <p
                                    class="font-mono text-[10px] text-muted-foreground"
                                >
                                    {{ s.nisn }}
                                </p>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded-md bg-muted px-2 py-0.5 text-xs font-bold"
                                >
                                    {{ s.rombel || "-" }}
                                </span>
                            </td>
                            <td
                                v-for="smt in semesters"
                                :key="`${s.id}-${smt}`"
                                class="px-1.5 text-center font-mono text-[11px]"
                            >
                                {{
                                    getSemesterAvg(s, smt) !== null
                                        ? getSemesterAvg(s, smt)?.toFixed(1)
                                        : "-"
                                }}
                            </td>
                            <td
                                class="bg-emerald-500/10 text-center font-mono font-bold text-emerald-700 dark:text-emerald-300"
                            >
                                {{ getOverallAvg(s) }}
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700"
                                    @click="openDetailModal(s)"
                                >
                                    <PencilLine class="size-3.5" />
                                    Input / Detail
                                </button>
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
                    <GraduationCap class="size-5" />
                </span>
                <p class="text-sm font-semibold">
                    Tidak ada data siswa yang sesuai filter
                </p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Ubah pencarian nama/NISN atau pilih rombel lain.
                </p>
            </div>
        </section>

        <!-- MODAL 1: INPUT & EDIT MATRIKS NILAI RDM (13 MAPEL x 12 SEMESTER) -->
        <Dialog
            :open="editingStudent !== null"
            @update:open="(val) => !val && (editingStudent = null)"
        >
            <DialogContent
                class="flex max-h-[92vh] max-w-7xl flex-col overflow-hidden p-0"
            >
                <DialogHeader
                    class="flex flex-col justify-between gap-3 border-b border-border px-5 py-3.5 sm:flex-row sm:items-center"
                >
                    <div>
                        <DialogTitle class="text-sm uppercase">
                            {{ editingStudent?.nama }}
                        </DialogTitle>
                        <DialogDescription class="font-mono text-xs">
                            NISN: {{ editingStudent?.nisn }} | Rombel: Kelas
                            {{ editingStudent?.rombel || "-" }}
                        </DialogDescription>
                    </div>
                    <div class="mr-6 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-purple-700 px-3 text-xs font-bold text-white hover:bg-purple-800"
                            @click="handlePrintSingleTranskrip"
                        >
                            <Printer class="size-3.5" />
                            Cetak Transkrip
                        </button>
                        <button
                            type="button"
                            :disabled="isSavingModal"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                            @click="saveModalScores"
                        >
                            <Save class="size-3.5" />
                            {{ isSavingModal ? "Menyimpan…" : "Simpan Nilai" }}
                        </button>
                    </div>
                </DialogHeader>

                <div class="overflow-auto p-4 text-xs">
                    <table
                        class="w-full min-w-[980px] border-collapse border border-border"
                    >
                        <thead class="bg-muted/60 font-bold">
                            <tr>
                                <th class="w-8 border border-border p-1.5">
                                    No
                                </th>
                                <th
                                    class="min-w-[200px] border border-border p-1.5 text-left"
                                >
                                    Mata Pelajaran MI (Kurikulum Merdeka)
                                </th>
                                <th
                                    v-for="smt in semesters"
                                    :key="`m-th-${smt}`"
                                    :title="semesterLabels[smt]"
                                    class="border border-border p-1 text-center"
                                >
                                    <div>S{{ smt }}</div>
                                    <div
                                        class="text-[9px] font-normal text-muted-foreground"
                                    >
                                        {{ semesterShortLabel(smt) }}
                                    </div>
                                </th>
                                <th
                                    class="border border-border bg-emerald-500/10 p-1.5 text-center"
                                >
                                    Rata2
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(subj, idx) in subjects" :key="subj">
                                <td
                                    class="border border-border p-1.5 text-center font-mono"
                                >
                                    {{ idx + 1 }}
                                </td>
                                <td
                                    class="border border-border p-1.5 font-semibold"
                                >
                                    {{ subj }}
                                </td>
                                <td
                                    v-for="smt in semesters"
                                    :key="`inp-${subj}-${smt}`"
                                    class="border border-border p-1 text-center"
                                >
                                    <input
                                        v-if="editGrid[subj]"
                                        v-model="editGrid[subj][smt]"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.1"
                                        class="w-12 rounded border border-border bg-background p-1 text-center font-mono text-[11px] focus:border-emerald-500 focus:outline-none"
                                    />
                                </td>
                                <td
                                    class="border border-border bg-emerald-500/10 p-1.5 text-center font-mono font-bold"
                                >
                                    {{ getEditSubjectAvg(subj) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Kontainer Cetak Tersembunyi untuk Transkrip Satuan -->
                <div ref="singlePrintRef" class="hidden">
                    <TranskripRdmSheet
                        v-if="liveEditedStudent"
                        :student="liveEditedStudent"
                        :profile="profile"
                        :subjects="subjects"
                        :semesters="semesters"
                    />
                </div>
            </DialogContent>
        </Dialog>

        <!-- MODAL 2: CETAK TRANSKRIP RDM MASSAL -->
        <Dialog v-model:open="showBulkModal">
            <DialogContent
                class="flex max-h-[92vh] max-w-5xl flex-col overflow-hidden p-0"
            >
                <DialogHeader
                    class="flex flex-col justify-between gap-2 border-b border-border px-5 py-3.5 sm:flex-row sm:items-center"
                >
                    <div>
                        <DialogTitle class="text-sm">
                            Cetak Transkrip Nilai RDM MI Massal ({{
                                bulkStudents.length
                            }}
                            Lembar)
                        </DialogTitle>
                        <DialogDescription class="text-xs">
                            Filter berdasarkan rombel atau status siswa, lalu
                            cetak sekaligus.
                        </DialogDescription>
                    </div>
                    <div class="mr-6 flex flex-wrap items-center gap-2 text-xs">
                        <select
                            v-model="bulkFilter"
                            class="field w-auto py-1.5 font-semibold"
                        >
                            <option value="ALL">Semua Siswa</option>
                            <option value="AKTIF">Siswa Aktif</option>
                            <option
                                v-for="r in rombels"
                                :key="`bulk-${r.id}`"
                                :value="r.kode"
                            >
                                Kelas {{ r.kode }}
                            </option>
                            <option value="LULUS">Alumni / Lulus MI</option>
                        </select>

                        <select
                            v-model="bulkSort"
                            class="field w-auto py-1.5 font-semibold"
                        >
                            <option value="AZ">Alfabet (A - Z)</option>
                            <option value="ROMBEL_AZ">Rombel + Alfabet</option>
                        </select>

                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-700"
                            @click="handlePrintBulkTranskrip"
                        >
                            <Printer class="size-3.5" />
                            Cetak Semua
                        </button>
                    </div>
                </DialogHeader>

                <div
                    ref="bulkPrintRef"
                    class="space-y-4 overflow-y-auto bg-slate-100 p-4 dark:bg-slate-900"
                >
                    <TranskripRdmSheet
                        v-for="s in bulkStudents"
                        :key="`sheet-${s.id}`"
                        :student="s"
                        :profile="profile"
                        :subjects="subjects"
                        :semesters="semesters"
                    />

                    <p
                        v-if="bulkStudents.length === 0"
                        class="py-12 text-center text-xs text-muted-foreground"
                    >
                        Tidak ada siswa yang sesuai filter cetak massal.
                    </p>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
