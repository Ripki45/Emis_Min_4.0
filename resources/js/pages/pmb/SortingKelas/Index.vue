<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import {
    CheckCircle2,
    CheckSquare,
    Database,
    Layers,
    RefreshCw,
    Search,
    Shuffle,
} from "@lucide/vue";
import { computed, onUnmounted, ref, watch } from "vue";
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
import type { PmbSettingData } from "@/types/pmb";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "PMB Madrasah", href: "/pmb/admin/calon-siswa" },
            {
                title: "Sorting Perkelas & EMIS",
                href: "/pmb/admin/sorting-kelas",
            },
        ],
    },
});

type SortingRow = {
    id: number;
    no_pendaftaran: string;
    nama: string;
    nik: string;
    nisn: string | null;
    jk: "L" | "P";
    tgl_lahir: string | null;
    tingkat_tujuan: string;
    asal_sekolah: string;
    jenis_pendaftar: string;
    status_pendaftaran: string;
    sudah_daftar_ulang: boolean;
    target_rombel_id: number | null;
    target_rombel_kode: string | null;
    student_id: number | null;
    emis_completion_percent: number;
    age_label: string;
    age_category: "ideal" | "cukup" | "kurang" | "unknown";
    can_plot_rombel: boolean;
    can_sync_emis: boolean;
};

type RombelOption = {
    id: number;
    kode: string;
    tingkat: string;
    wali_nama: string | null;
};

type RombelSummaryItem = RombelOption & {
    total: number;
    l: number;
    p: number;
    daftar_ulang: number;
    synced: number;
};

const props = defineProps<{
    setting: PmbSettingData;
    cutoffLabel: string;
    registrations: SortingRow[];
    rombels: RombelOption[];
    rombelSummary: RombelSummaryItem[];
    filters: {
        tingkat: string;
        rombel_id: string;
        only_daftar_ulang: boolean;
        search: string;
    };
    stats: {
        total: number;
        unassigned: number;
        ready_sync: number;
        synced: number;
    };
}>();

const tingkat = ref(props.filters.tingkat);
const rombelFilter = ref(props.filters.rombel_id);
const onlyDaftarUlang = ref(props.filters.only_daftar_ulang);
const search = ref(props.filters.search);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

// Checkbox massal (hanya untuk siswa yang sudah Daftar Ulang & belum masuk EMIS)
const selectedIds = ref<number[]>([]);
const selectableRows = computed(() =>
    props.registrations.filter((r) => r.can_plot_rombel),
);

const isAllSelected = computed(
    () =>
        selectableRows.value.length > 0 &&
        selectableRows.value.every((r) => selectedIds.value.includes(r.id)),
);

const selectedReadyForEmis = computed(() =>
    props.registrations.filter(
        (r) => selectedIds.value.includes(r.id) && r.can_sync_emis,
    ),
);

function toggleAll() {
    if (isAllSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = selectableRows.value.map((r) => r.id);
    }
}

function toggleSelect(id: number) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((i) => i !== id);
    } else {
        selectedIds.value.push(id);
    }
}

function applyFilters() {
    router.get(
        "/pmb/admin/sorting-kelas",
        {
            tingkat: tingkat.value,
            rombel_id:
                rombelFilter.value !== "all" ? rombelFilter.value : undefined,
            only_daftar_ulang: onlyDaftarUlang.value ? 1 : undefined,
            search: search.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

watch(
    () => props.registrations,
    () => {
        selectedIds.value = [];
    },
);

watch(
    () => props.rombels,
    (list) => {
        if (!list.some((r) => r.id === Number(manualRombelId.value))) {
            manualRombelId.value = list[0]?.id ?? "";
        }
    },
);

onUnmounted(() => clearTimeout(searchTimer));

// Plotting Manual ke 1 Rombel
const manualRombelId = ref<number | "">(props.rombels[0]?.id ?? "");
const isWorking = ref(false);

function assignManualRombel(rombelId: number | null) {
    if (selectedIds.value.length === 0) return;
    isWorking.value = true;
    router.post(
        "/pmb/admin/sorting-kelas/assign",
        {
            ids: selectedIds.value,
            target_rombel_id: rombelId,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
                toast.success("Pemetaan rombel berhasil diperbarui.");
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] ||
                        "Gagal memetakan rombel. Pastikan siswa sudah Daftar Ulang.",
                );
            },
            onFinish: () => {
                isWorking.value = false;
            },
        },
    );
}

// Modal Auto-Plotting Seimbang (L/P & Asal Sekolah)
const showAutoPlotModal = ref(false);
const autoPlotRombelIds = ref<number[]>(props.rombels.map((r) => r.id));

function openAutoPlotModal() {
    if (selectedIds.value.length === 0) {
        // Jika belum ada yang dicentang, otomatis pilih semua siswa Daftar Ulang yang belum punya rombel
        selectedIds.value = props.registrations
            .filter((r) => !r.target_rombel_id && r.can_plot_rombel)
            .map((r) => r.id);
    }
    if (selectedIds.value.length === 0) {
        toast.error(
            "Belum ada siswa berstatus Daftar Ulang yang siap di-plot ke kelas. Selesaikan verifikasi Daftar Ulang terlebih dahulu.",
        );
        return;
    }
    autoPlotRombelIds.value = props.rombels.map((r) => r.id);
    showAutoPlotModal.value = true;
}

function toggleAutoPlotRombel(id: number) {
    if (autoPlotRombelIds.value.includes(id)) {
        autoPlotRombelIds.value = autoPlotRombelIds.value.filter(
            (i) => i !== id,
        );
    } else {
        autoPlotRombelIds.value.push(id);
    }
}

function submitAutoPlot() {
    if (autoPlotRombelIds.value.length === 0) {
        toast.error("Pilih minimal 1 Rombel tujuan.");
        return;
    }
    isWorking.value = true;
    router.post(
        "/pmb/admin/sorting-kelas/auto-plot",
        {
            ids: selectedIds.value,
            rombel_ids: autoPlotRombelIds.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showAutoPlotModal.value = false;
                selectedIds.value = [];
                toast.success("Auto-Plotting seimbang berhasil dijalankan.");
            },
            onError: (errors) => {
                toast.error(Object.values(errors)[0] || "Gagal Auto-Plotting.");
            },
            onFinish: () => {
                isWorking.value = false;
            },
        },
    );
}

// Konfirmasi Sinkronisasi 1-Klik ke Buku Induk EMIS
const showSyncModal = ref(false);

function openSyncModal() {
    if (selectedReadyForEmis.value.length === 0) {
        toast.error(
            "Pilih minimal 1 siswa yang sudah berstatus Daftar Ulang dan sudah memiliki Rombel.",
        );
        return;
    }
    showSyncModal.value = true;
}

function submitSyncToEmis() {
    isWorking.value = true;
    router.post(
        "/pmb/admin/sorting-kelas/sync-emis",
        {
            ids: selectedReadyForEmis.value.map((r) => r.id),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showSyncModal.value = false;
                selectedIds.value = [];
                toast.success(
                    "Siswa berhasil dipindahkan ke Buku Induk EMIS 4.0!",
                );
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] || "Gagal sinkronisasi ke EMIS.",
                );
            },
            onFinish: () => {
                isWorking.value = false;
            },
        },
    );
}

function ageBadgeClass(cat: SortingRow["age_category"]): string {
    if (cat === "ideal")
        return "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300";
    if (cat === "cukup")
        return "bg-blue-500/15 text-blue-700 dark:text-blue-300";
    if (cat === "kurang")
        return "bg-amber-500/15 text-amber-700 dark:text-amber-300";
    return "bg-muted text-muted-foreground";
}
</script>

<template>
    <Head title="Sorting Perkelas & Sinkronisasi EMIS" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Sorting Perkelas &amp; Sinkronisasi Buku Induk EMIS 4.0"
            :description="`Pemetaan rombel (A, B, C, D) dengan kalkulator usia per ${cutoffLabel} dan migrasi 1-klik bagi siswa Daftar Ulang.`"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 text-xs font-bold text-white shadow-sm hover:bg-blue-700"
                    @click="openAutoPlotModal"
                >
                    <Shuffle class="size-4" />
                    Auto-Plotting Seimbang
                </button>
                <button
                    type="button"
                    :disabled="selectedReadyForEmis.length === 0"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50"
                    @click="openSyncModal"
                >
                    <Database class="size-4" />
                    Kirim ke EMIS ({{ selectedReadyForEmis.length }})
                </button>
            </template>
        </PageHeader>

        <!-- Ringkasan Sebaran Per Rombel (A, B, C, D) -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="surface p-3.5">
                <p class="text-[11px] text-muted-foreground">
                    Belum Dapat Kelas
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-amber-500">
                    {{ stats.unassigned }}
                </p>
                <p class="mt-0.5 text-[10px] text-muted-foreground">
                    Siap Kirim EMIS: <strong>{{ stats.ready_sync }}</strong>
                </p>
            </div>

            <div
                v-for="rmb in rombelSummary"
                :key="rmb.id"
                class="surface cursor-pointer p-3.5 transition hover:border-emerald-500/60"
                :class="{
                    'border-emerald-500 ring-1 ring-emerald-500/40':
                        rombelFilter === String(rmb.id),
                }"
                @click="
                    rombelFilter =
                        rombelFilter === String(rmb.id)
                            ? 'all'
                            : String(rmb.id);
                    applyFilters();
                "
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-600">
                        Kelas {{ rmb.kode }}
                    </span>
                    <Layers class="size-3.5 text-muted-foreground" />
                </div>
                <p class="mt-1 text-2xl font-bold tabular">{{ rmb.total }}</p>
                <p class="mt-0.5 text-[10px] text-muted-foreground">
                    L: {{ rmb.l }} · P: {{ rmb.p }} · EMIS:
                    <strong>{{ rmb.synced }}</strong>
                </p>
            </div>
        </div>

        <!-- Filter & Bar Ceklis Massal -->
        <section class="surface overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-border/60 p-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[210px] flex-1 sm:max-w-xs">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="search"
                            type="search"
                            class="field pl-9"
                            placeholder="Cari nama, no. daftar, asal RA/TK…"
                        />
                    </div>

                    <select
                        v-model="tingkat"
                        class="field w-auto font-semibold"
                        @change="
                            rombelFilter = 'all';
                            applyFilters();
                        "
                    >
                        <option value="1">Kelas 1 MI (Utama)</option>
                        <option value="2">Kelas 2 MI</option>
                        <option value="3">Kelas 3 MI</option>
                        <option value="4">Kelas 4 MI</option>
                        <option value="5">Kelas 5 MI</option>
                        <option value="6">Kelas 6 MI</option>
                        <option value="all">Semua Tingkat</option>
                    </select>

                    <select
                        v-model="rombelFilter"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Plotting</option>
                        <option value="unassigned">Belum Dapat Rombel</option>
                        <option
                            v-for="rmb in rombels"
                            :key="rmb.id"
                            :value="String(rmb.id)"
                        >
                            Kelas {{ rmb.kode }}
                        </option>
                    </select>

                    <label
                        class="inline-flex items-center gap-2 text-xs font-semibold"
                    >
                        <input
                            v-model="onlyDaftarUlang"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                            @change="applyFilters"
                        />
                        Hanya Sudah Daftar Ulang
                    </label>
                </div>

                <!-- Bar Aksi Ceklis Massal -->
                <div
                    v-if="selectedIds.length > 0"
                    class="flex flex-wrap items-center gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs"
                >
                    <CheckSquare class="size-4 text-emerald-600" />
                    <span class="font-bold">
                        {{ selectedIds.length }} siswa dipilih:
                    </span>

                    <select
                        v-model="manualRombelId"
                        class="field h-8 w-auto py-1 font-bold"
                    >
                        <option
                            v-for="rmb in rombels"
                            :key="`m-${rmb.id}`"
                            :value="rmb.id"
                        >
                            Kelas {{ rmb.kode }}
                        </option>
                    </select>

                    <button
                        type="button"
                        :disabled="isWorking || !manualRombelId"
                        class="rounded-md bg-emerald-600 px-3 py-1.5 font-bold text-white hover:bg-emerald-700"
                        @click="assignManualRombel(Number(manualRombelId))"
                    >
                        Masukkan ke Kelas
                    </button>

                    <button
                        type="button"
                        :disabled="isWorking"
                        class="inline-flex items-center gap-1 rounded-md bg-blue-600 px-3 py-1.5 font-bold text-white hover:bg-blue-700"
                        @click="openAutoPlotModal"
                    >
                        <Shuffle class="size-3.5" />
                        Auto-Plot
                    </button>

                    <button
                        type="button"
                        :disabled="isWorking"
                        class="inline-flex items-center gap-1 rounded-md bg-slate-600 px-2.5 py-1.5 font-semibold text-white hover:bg-slate-700"
                        @click="assignManualRombel(null)"
                    >
                        <RefreshCw class="size-3.5" />
                        Reset Kelas
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-[940px]">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="isAllSelected"
                                    :disabled="selectableRows.length === 0"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleAll"
                                />
                            </th>
                            <th>Nama Calon Siswa &amp; No. Daftar</th>
                            <th class="text-center">L/P</th>
                            <th>Usia per {{ cutoffLabel }}</th>
                            <th>Asal Sekolah</th>
                            <th class="text-center">
                                Status &amp; Daftar Ulang
                            </th>
                            <th class="text-center">Plotting Rombel</th>
                            <th class="text-center">Sinkron EMIS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="registrations.length === 0">
                            <td
                                colspan="8"
                                class="py-12 text-center text-xs text-muted-foreground"
                            >
                                Tidak ada calon siswa pada filter ini.
                            </td>
                        </tr>
                        <tr v-for="item in registrations" :key="item.id">
                            <td class="text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.includes(item.id)"
                                    :disabled="!item.can_plot_rombel"
                                    :title="
                                        item.can_plot_rombel
                                            ? 'Pilih untuk plotting kelas'
                                            : item.status_pendaftaran ===
                                                'Sudah Masuk EMIS'
                                              ? 'Sudah tersinkron ke EMIS'
                                              : 'Wajib berstatus Daftar Ulang sebelum plotting kelas'
                                    "
                                    class="size-4 rounded border-border accent-emerald-600 disabled:cursor-not-allowed disabled:opacity-40"
                                    @change="toggleSelect(item.id)"
                                />
                            </td>
                            <td>
                                <p class="font-bold uppercase">
                                    {{ item.nama }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    {{ item.no_pendaftaran }} · NIK
                                    {{ item.nik }}
                                </p>
                            </td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded px-2 py-0.5 text-[10px] font-bold"
                                    :class="
                                        item.jk === 'P'
                                            ? 'bg-pink-500/15 text-pink-600'
                                            : 'bg-blue-500/15 text-blue-600'
                                    "
                                >
                                    {{ item.jk }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="ageBadgeClass(item.age_category)"
                                >
                                    {{ item.age_label }}
                                </span>
                                <p
                                    class="mt-0.5 font-mono text-[10px] text-muted-foreground"
                                >
                                    Lahir: {{ item.tgl_lahir || "-" }}
                                </p>
                            </td>
                            <td class="text-xs">{{ item.asal_sekolah }}</td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        item.sudah_daftar_ulang
                                            ? 'bg-blue-500/15 text-blue-700 dark:text-blue-300'
                                            : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                    "
                                >
                                    {{ item.status_pendaftaran }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    v-if="item.target_rombel_kode"
                                    class="inline-flex rounded-md bg-emerald-500/15 px-2.5 py-0.5 font-mono text-xs font-bold text-emerald-700 dark:text-emerald-300"
                                >
                                    Kelas {{ item.target_rombel_kode }}
                                </span>
                                <span
                                    v-else-if="
                                        !item.can_plot_rombel &&
                                        item.status_pendaftaran !==
                                            'Sudah Masuk EMIS'
                                    "
                                    class="inline-flex rounded-md bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:text-amber-300"
                                >
                                    Wajib Daftar Ulang
                                </span>
                                <span
                                    v-else
                                    class="text-[11px] text-muted-foreground"
                                >
                                    Belum Plot
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    v-if="
                                        item.status_pendaftaran ===
                                        'Sudah Masuk EMIS'
                                    "
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold text-white"
                                >
                                    <CheckCircle2 class="size-3" />
                                    Tersinkron
                                </span>
                                <span
                                    v-else-if="item.can_sync_emis"
                                    class="text-[11px] font-bold text-blue-600"
                                >
                                    Siap Kirim
                                </span>
                                <span
                                    v-else
                                    class="text-[10px] text-muted-foreground"
                                >
                                    {{
                                        !item.sudah_daftar_ulang
                                            ? "Belum Daftar Ulang"
                                            : "Belum Plot Rombel"
                                    }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- MODAL AUTO-PLOTTING SEIMBANG -->
        <Dialog v-model:open="showAutoPlotModal">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>Auto-Plotting Seimbang Perkelas</DialogTitle>
                    <DialogDescription>
                        Sebarkan <strong>{{ selectedIds.length }}</strong> calon
                        siswa terpilih secara otomatis dan merata (berdasarkan
                        L/P, asal RA/TK, dan usia) ke rombel yang dicentang:
                    </DialogDescription>
                </DialogHeader>

                <div class="grid grid-cols-2 gap-2.5 py-2 text-xs">
                    <label
                        v-for="rmb in rombels"
                        :key="`ap-${rmb.id}`"
                        class="flex cursor-pointer items-center gap-2 rounded-lg border border-border p-3 hover:bg-muted/40"
                    >
                        <input
                            type="checkbox"
                            :checked="autoPlotRombelIds.includes(rmb.id)"
                            class="size-4 accent-emerald-600"
                            @change="toggleAutoPlotRombel(rmb.id)"
                        />
                        <span class="font-bold">Kelas {{ rmb.kode }}</span>
                    </label>
                </div>

                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showAutoPlotModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isWorking || autoPlotRombelIds.length === 0"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700"
                        @click="submitAutoPlot"
                    >
                        <Shuffle class="size-4" />
                        Jalankan Auto-Plotting
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL KONFIRMASI SINKRONISASI 1-KLIK KE EMIS -->
        <Dialog v-model:open="showSyncModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Kirim {{ selectedReadyForEmis.length }} Siswa ke Buku
                        Induk EMIS 4.0?
                    </DialogTitle>
                    <DialogDescription>
                        Data calon siswa yang sudah Daftar Ulang dan sudah
                        memiliki Plotting Rombel akan langsung masuk ke tabel
                        <strong>Data Induk Siswa MI</strong> sesuai rombelnya
                        masing-masing. Siswa tanpa NISN akan diberi NISN
                        sementara berawalan <code>00</code> hingga terbit dari
                        VervalPD.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showSyncModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isWorking"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-5 text-xs font-bold text-white hover:bg-emerald-700"
                        @click="submitSyncToEmis"
                    >
                        <Database class="size-4" />
                        {{
                            isWorking
                                ? "Menyinkronkan…"
                                : "Ya, Kirim ke EMIS Sekarang"
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
