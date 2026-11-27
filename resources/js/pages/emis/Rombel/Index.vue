<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    ArrowRightLeft,
    GraduationCap,
    Info,
    Layers,
    Pencil,
    Plus,
    Users,
    X,
} from "@lucide/vue";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type { GuruOption, RombelItem, RombelStudentItem } from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Rombel & Kenaikan Kelas MI", href: "/emis/rombel" },
        ],
    },
});

const props = defineProps<{
    rombels: RombelItem[];
    gurus: GuruOption[];
    students: RombelStudentItem[];
}>();

const tingkatOptions = [
    { value: "1", label: "Tingkat 1 (Kelas I - Fase A)" },
    { value: "2", label: "Tingkat 2 (Kelas II - Fase A)" },
    { value: "3", label: "Tingkat 3 (Kelas III - Fase B)" },
    { value: "4", label: "Tingkat 4 (Kelas IV - Fase B)" },
    { value: "5", label: "Tingkat 5 (Kelas V - Fase C)" },
    { value: "6", label: "Tingkat 6 (Kelas VI - Fase C)" },
];

// Form Tambah / Update Rombel
const rombelForm = useForm({
    tingkat: "1",
    nama: "",
    wali_guru_id: "" as string | number,
});

const namaPlaceholder = computed(
    () => `Contoh: C atau ${rombelForm.tingkat}-C`,
);

function submitRombel() {
    rombelForm.post("/emis/rombel", {
        preserveScroll: true,
        onSuccess: () => {
            rombelForm.nama = "";
            rombelForm.wali_guru_id = "";
            toast.success("Data rombel berhasil disimpan.");
        },
        onError: (errors) => {
            const firstMsg = Object.values(errors)[0];
            toast.error(firstMsg || "Gagal menyimpan rombel.");
        },
    });
}

function editRombelWali(item: RombelItem) {
    rombelForm.tingkat = item.tingkat;
    rombelForm.nama = item.kode;
    rombelForm.wali_guru_id = item.wali_guru_id ?? "";
    toast.info(
        `Mode edit ${item.kode}: pilih wali kelas lalu klik Simpan / Update Rombel.`,
    );
}

// Hapus Rombel
const deleteTarget = ref<RombelItem | null>(null);
const isDeleting = ref(false);

function requestDeleteRombel(item: RombelItem) {
    if (item.total_students_count > 0) {
        toast.error(
            `Rombel ${item.kode} masih memiliki ${item.total_students_count} siswa! Pindahkan siswa terlebih dahulu.`,
        );
        return;
    }
    deleteTarget.value = item;
}

function confirmDeleteRombel() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    const kode = deleteTarget.value.kode;

    router.delete(`/emis/rombel/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            toast.success(`Rombel ${kode} berhasil dihapus.`);
        },
        onError: (errors) => {
            deleteTarget.value = null;
            toast.error(errors.rombel || "Gagal menghapus rombel.");
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}

// Batch Kenaikan Kelas / Pindah Rombel / Kelulusan
const sourceRombel = ref<string>(props.rombels[0]?.kode ?? "ALL");
const targetAction = ref<string>(
    props.rombels[1]?.kode ?? props.rombels[0]?.kode ?? "UPDATE_TINGKAT_BATCH",
);
const batchNewTingkat = ref<string>("2");
const batchTglLulus = ref<string>(new Date().toISOString().slice(0, 10));
const batchKetLulus = ref<string>("Lulus Ujian Madrasah Ibtidaiyah");

const selectedIds = ref<number[]>([]);
const isProcessingBatch = ref(false);
const showBatchConfirmDialog = ref(false);
const pendingBatchIds = ref<number[]>([]);

const filteredRoster = computed(() => {
    if (sourceRombel.value === "ALL") {
        return props.students;
    }
    return props.students.filter((s) => s.rombel === sourceRombel.value);
});

const allSelected = computed(() => {
    if (filteredRoster.value.length === 0) return false;
    return filteredRoster.value.every((s) => selectedIds.value.includes(s.id));
});

const batchConfirmDescription = computed(() => {
    const count = pendingBatchIds.value.length;
    if (targetAction.value === "LULUS_BATCH") {
        return `Sebanyak ${count} siswa aktif akan diproses menjadi LULUS (Alumni MI) pada tanggal ${batchTglLulus.value}.`;
    }
    if (targetAction.value === "UPDATE_TINGKAT_BATCH") {
        return `Sebanyak ${count} siswa aktif akan dinaikkan ke Tingkat ${batchNewTingkat.value} (Kelas ${batchNewTingkat.value} MI) dan rombel menyesuaikan otomatis jika tersedia.`;
    }
    return `Sebanyak ${count} siswa aktif akan dipindahkan ke Kelas ${targetAction.value}.`;
});

watch(sourceRombel, () => {
    selectedIds.value = [];
});

function toggleSelectAll(event: Event) {
    const checked = (event.target as HTMLInputElement).checked;
    selectedIds.value = checked ? filteredRoster.value.map((s) => s.id) : [];
}

function toggleStudent(id: number) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function openBatchConfirm(mode: "selected" | "all") {
    const ids =
        mode === "all"
            ? filteredRoster.value.map((s) => s.id)
            : [...selectedIds.value];

    if (ids.length === 0) {
        toast.error("Pilih minimal satu siswa terlebih dahulu!");
        return;
    }

    pendingBatchIds.value = ids;
    showBatchConfirmDialog.value = true;
}

function executeBatch() {
    if (pendingBatchIds.value.length === 0) return;
    isProcessingBatch.value = true;

    router.post(
        "/emis/rombel/batch",
        {
            student_ids: pendingBatchIds.value,
            target: targetAction.value,
            new_tingkat:
                targetAction.value === "UPDATE_TINGKAT_BATCH"
                    ? batchNewTingkat.value
                    : null,
            tgl_lulus:
                targetAction.value === "LULUS_BATCH"
                    ? batchTglLulus.value
                    : null,
            ket_lulus:
                targetAction.value === "LULUS_BATCH"
                    ? batchKetLulus.value
                    : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
                pendingBatchIds.value = [];
                showBatchConfirmDialog.value = false;
                toast.success("Proses rombel / kenaikan kelas berhasil.");
            },
            onError: (errors) => {
                const firstMsg = Object.values(errors)[0];
                toast.error(firstMsg || "Gagal memproses rombel massal.");
            },
            onFinish: () => {
                isProcessingBatch.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Rombel & Kenaikan Kelas MI" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Rombongan Belajar (Rombel) & Kenaikan Kelas MI"
            description="Kelola rombel Kelas 1 - 6, tentukan wali kelas dari data GTK, serta proses kenaikan tingkat atau kelulusan Kelas 6 secara massal."
        />

        <!-- BAGIAN 1: FORM TAMBAH / UPDATE ROMBEL & DAFTAR TAG ROMBEL -->
        <section class="surface space-y-4 p-5">
            <div class="flex items-center gap-2 border-b border-border/60 pb-3">
                <Layers class="size-4 text-emerald-600" />
                <h2 class="text-sm font-semibold">
                    Manajemen Rombel & Wali Kelas MI
                </h2>
            </div>

            <form
                class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 bg-muted/30 p-4 text-xs sm:grid-cols-2 lg:grid-cols-4"
                @submit.prevent="submitRombel"
            >
                <div>
                    <label class="mb-1.5 block font-semibold">
                        Tingkat Kelas MI
                    </label>
                    <select
                        v-model="rombelForm.tingkat"
                        class="field font-semibold"
                    >
                        <option
                            v-for="opt in tingkatOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Nama / Kode Rombel
                    </label>
                    <input
                        v-model="rombelForm.nama"
                        type="text"
                        :placeholder="namaPlaceholder"
                        class="field font-semibold uppercase"
                    />
                    <p
                        v-if="rombelForm.errors.nama"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ rombelForm.errors.nama }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        Wali Kelas (Dari Data GTK Aktif)
                    </label>
                    <select
                        v-model="rombelForm.wali_guru_id"
                        class="field font-medium"
                    >
                        <option value="">
                            -- Pilih Wali Kelas (Opsional) --
                        </option>
                        <option
                            v-for="guru in gurus"
                            :key="guru.id"
                            :value="guru.id"
                        >
                            {{ guru.nama_lengkap_gelar }}
                        </option>
                    </select>
                </div>

                <div class="flex items-end">
                    <button
                        type="submit"
                        :disabled="rombelForm.processing"
                        class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                    >
                        <Plus class="size-4" />
                        {{
                            rombelForm.processing
                                ? "Menyimpan…"
                                : "Simpan / Update Rombel"
                        }}
                    </button>
                </div>
            </form>

            <!-- Daftar Rombel Terdaftar -->
            <div class="flex flex-wrap gap-2">
                <div
                    v-for="item in rombels"
                    :key="item.id"
                    class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-1.5 text-xs shadow-2xs"
                >
                    <span
                        class="font-bold text-emerald-700 dark:text-emerald-400"
                    >
                        {{ item.kode }}
                    </span>
                    <span class="text-muted-foreground tabular">
                        ({{ item.active_students_count }} siswa)
                    </span>
                    <span
                        v-if="item.wali_nama"
                        class="border-l border-border pl-2 text-[11px] font-medium text-blue-700 dark:text-blue-400"
                    >
                        Wali: {{ item.wali_nama }}
                    </span>
                    <button
                        type="button"
                        class="text-muted-foreground transition-colors hover:text-blue-600"
                        title="Ubah Wali Kelas"
                        @click="editRombelWali(item)"
                    >
                        <Pencil class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        class="text-muted-foreground transition-colors hover:text-red-600"
                        title="Hapus Rombel"
                        @click="requestDeleteRombel(item)"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>

                <p
                    v-if="rombels.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    Belum ada rombel terdaftar. Tambahkan rombel baru melalui
                    formulir di atas.
                </p>
            </div>
        </section>

        <!-- BAGIAN 2: BATCH KENAIKAN KELAS, PINDAH ROMBEL & KELULUSAN -->
        <section class="surface space-y-4 p-5 text-xs">
            <div class="flex items-center gap-2 border-b border-border/60 pb-3">
                <ArrowRightLeft class="size-4 text-emerald-600" />
                <h2 class="text-sm font-semibold">
                    Proses Massal Pindah Rombel, Naik Tingkat & Kelulusan Kelas
                    6
                </h2>
            </div>

            <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1.5 block font-semibold">
                        1. Pilih Rombel Asal
                    </label>
                    <select v-model="sourceRombel" class="field font-semibold">
                        <option
                            v-for="item in rombels"
                            :key="item.kode"
                            :value="item.kode"
                        >
                            Rombel Asal: Kelas {{ item.kode }} ({{
                                item.active_students_count
                            }}
                            aktif)
                        </option>
                        <option value="ALL">
                            Tampilkan Semua Rombel Aktif
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">
                        2. Rombel Tujuan / Naik Tingkat / Kelulusan
                    </label>
                    <select v-model="targetAction" class="field font-semibold">
                        <option
                            v-for="item in rombels"
                            :key="`target-${item.kode}`"
                            :value="item.kode"
                        >
                            Pindah / Naik ke Kelas {{ item.kode }}
                        </option>
                        <option value="UPDATE_TINGKAT_BATCH">
                            Naik Tingkat Kelas MI Otomatis…
                        </option>
                        <option value="LULUS_BATCH">
                            Proses KELULUSAN Kelas 6 (Alumni)
                        </option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button
                        type="button"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                        @click="openBatchConfirm('selected')"
                    >
                        Proses Terpilih ({{ selectedIds.length }})
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-foreground px-3 text-xs font-semibold text-background hover:opacity-90"
                        @click="openBatchConfirm('all')"
                    >
                        Semua Rombel Ini
                    </button>
                </div>
            </div>

            <!-- Opsi Tambahan: Naik Tingkat Otomatis -->
            <div
                v-if="targetAction === 'UPDATE_TINGKAT_BATCH'"
                class="grid grid-cols-1 gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 sm:grid-cols-2 dark:border-blue-900/60 dark:bg-blue-950/30"
            >
                <div>
                    <label
                        class="mb-1.5 block font-bold text-blue-900 dark:text-blue-200"
                    >
                        Pilih Tingkat Kelas MI Baru
                    </label>
                    <select
                        v-model="batchNewTingkat"
                        class="field font-semibold"
                    >
                        <option value="1">Tingkat 1 (Kelas I)</option>
                        <option value="2">Tingkat 2 (Kelas II)</option>
                        <option value="3">Tingkat 3 (Kelas III)</option>
                        <option value="4">Tingkat 4 (Kelas IV)</option>
                        <option value="5">Tingkat 5 (Kelas V)</option>
                        <option value="6">Tingkat 6 (Kelas VI)</option>
                    </select>
                </div>
                <div
                    class="flex items-center gap-2 text-[11px] text-blue-900 dark:text-blue-200"
                >
                    <Info class="size-4 shrink-0 text-blue-600" />
                    <span>
                        Siswa terpilih akan naik ke tingkat baru dan otomatis
                        menyesuaikan kode rombel (misal
                        <strong>1-A &rarr; 2-A</strong>) jika rombel tujuan
                        sudah terdaftar.
                    </span>
                </div>
            </div>

            <!-- Opsi Tambahan: Kelulusan Kelas 6 -->
            <div
                v-if="targetAction === 'LULUS_BATCH'"
                class="grid grid-cols-1 gap-3 rounded-xl border border-purple-200 bg-purple-50/70 p-3.5 sm:grid-cols-2 dark:border-purple-900/60 dark:bg-purple-950/30"
            >
                <div>
                    <label
                        class="mb-1.5 block font-bold text-purple-900 dark:text-purple-200"
                    >
                        Tanggal Kelulusan Kelas 6
                    </label>
                    <input v-model="batchTglLulus" type="date" class="field" />
                </div>
                <div>
                    <label
                        class="mb-1.5 block font-bold text-purple-900 dark:text-purple-200"
                    >
                        Keterangan Kelulusan
                    </label>
                    <input v-model="batchKetLulus" type="text" class="field" />
                </div>
            </div>

            <!-- Checklist Daftar Siswa -->
            <div class="overflow-hidden rounded-xl border border-border">
                <div
                    class="flex items-center justify-between border-b border-border bg-muted/50 px-3.5 py-2.5"
                >
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 font-semibold"
                    >
                        <input
                            type="checkbox"
                            :checked="allSelected"
                            :disabled="filteredRoster.length === 0"
                            class="rounded text-emerald-600 focus:ring-emerald-500"
                            @change="toggleSelectAll"
                        />
                        <span>
                            Pilih Semua Siswa di
                            <strong
                                class="text-emerald-700 dark:text-emerald-400"
                            >
                                {{
                                    sourceRombel === "ALL"
                                        ? "Semua Rombel Aktif"
                                        : `Kelas ${sourceRombel}`
                                }}
                            </strong>
                        </span>
                    </label>
                    <span class="font-mono text-muted-foreground">
                        Total:
                        <strong class="text-foreground">{{
                            filteredRoster.length
                        }}</strong>
                        siswa
                    </span>
                </div>

                <div
                    v-if="filteredRoster.length > 0"
                    class="max-h-96 space-y-2 overflow-y-auto p-3"
                >
                    <label
                        v-for="student in filteredRoster"
                        :key="student.id"
                        class="flex cursor-pointer items-center justify-between rounded-lg border border-border/70 px-3 py-2.5 transition-colors hover:bg-muted/40"
                    >
                        <span class="flex items-center gap-2.5">
                            <input
                                type="checkbox"
                                :checked="selectedIds.includes(student.id)"
                                class="rounded text-emerald-600 focus:ring-emerald-500"
                                @change="toggleStudent(student.id)"
                            />
                            <span class="font-bold uppercase">
                                {{ student.nama }}
                            </span>
                            <span class="font-mono text-muted-foreground">
                                ({{ student.nisn }})
                            </span>
                            <span
                                class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-semibold"
                            >
                                {{ student.jk }}
                            </span>
                        </span>
                        <span
                            class="rounded-md bg-emerald-500/10 px-2 py-0.5 font-bold text-emerald-700 dark:text-emerald-400"
                        >
                            {{ student.rombel || "-" }}
                        </span>
                    </label>
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center gap-1.5 py-10 text-center text-muted-foreground"
                >
                    <Users class="size-6 opacity-60" />
                    <p>Tidak ada siswa aktif pada rombel ini.</p>
                </div>
            </div>
        </section>

        <!-- Dialog Konfirmasi Hapus Rombel -->
        <Dialog
            :open="deleteTarget !== null"
            @update:open="(val) => !val && (deleteTarget = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Hapus Rombel {{ deleteTarget?.kode }}?
                    </DialogTitle>
                    <DialogDescription>
                        Rombel <strong>{{ deleteTarget?.kode }}</strong> akan
                        dihapus dari daftar rombongan belajar madrasah.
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
                        @click="confirmDeleteRombel"
                    >
                        {{ isDeleting ? "Menghapus…" : "Ya, Hapus" }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Dialog Konfirmasi Proses Massal -->
        <Dialog v-model:open="showBatchConfirmDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <GraduationCap
                            v-if="targetAction === 'LULUS_BATCH'"
                            class="size-5 text-purple-600"
                        />
                        <span>Konfirmasi Proses Massal Rombel</span>
                    </DialogTitle>
                    <DialogDescription>
                        {{ batchConfirmDescription }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showBatchConfirmDialog = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isProcessingBatch"
                        class="inline-flex h-9 items-center rounded-lg px-4 text-sm font-medium text-white disabled:opacity-60"
                        :class="
                            targetAction === 'LULUS_BATCH'
                                ? 'bg-purple-600 hover:bg-purple-700'
                                : 'bg-emerald-600 hover:bg-emerald-700'
                        "
                        @click="executeBatch"
                    >
                        {{
                            isProcessingBatch
                                ? "Memproses…"
                                : "Ya, Jalankan Proses"
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
