<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    CheckCircle2,
    CheckSquare,
    ClipboardCheck,
    Download,
    Eye,
    FileText,
    Pencil,
    Printer,
    Search,
    Trash2,
    UserPlus,
} from "@lucide/vue";
import { computed, nextTick, onUnmounted, ref, watch } from "vue";
import { toast } from "vue-sonner";
import * as XLSX from "xlsx";
import PageHeader from "@/components/PageHeader.vue";
import Pagination from "@/components/Pagination.vue";
import BuktiPendaftaranSheet from "@/components/pmb/BuktiPendaftaranSheet.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { printElement } from "@/lib/print";
import type { Paginated } from "@/types";
import type { MadrasahProfileData } from "@/types/emis";
import type {
    PmbRegistrationItem,
    PmbRegistrationTypeItem,
    PmbSettingData,
} from "@/types/pmb";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "PMB Madrasah", href: "/pmb/admin/calon-siswa" },
            { title: "Data Calon Siswa", href: "/pmb/admin/calon-siswa" },
        ],
    },
});

type SchoolOption = {
    id: number;
    nama_sekolah: string;
    jenjang: string;
    npsn: string | null;
};

const props = defineProps<{
    profile: MadrasahProfileData;
    setting: PmbSettingData;
    registrations: Paginated<PmbRegistrationItem>;
    schools: SchoolOption[];
    registrationTypes: PmbRegistrationTypeItem[];
    statusOptions: string[];
    filters: {
        search: string;
        school_id: string;
        type_id: string;
        status: string;
    };
    stats: {
        total: number;
        l: number;
        p: number;
        diterima: number;
        daftar_ulang: number;
        masuk_emis: number;
    };
    createdAccountNotice?: {
        nama: string;
        no_pendaftaran: string;
        password_awal: string;
        password_label: string;
    } | null;
}>();

const search = ref(props.filters.search);
const schoolFilter = ref(props.filters.school_id);
const typeFilter = ref(props.filters.type_id);
const statusFilter = ref(props.filters.status);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

// Checkbox massal
const selectedIds = ref<number[]>([]);
const isAllSelected = computed(
    () =>
        props.registrations.data.length > 0 &&
        props.registrations.data.every((item) =>
            selectedIds.value.includes(item.id),
        ),
);

const selectedItems = computed(() =>
    props.registrations.data.filter((item) =>
        selectedIds.value.includes(item.id),
    ),
);

function toggleAll() {
    if (isAllSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = props.registrations.data.map((i) => i.id);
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
        "/pmb/admin/calon-siswa",
        {
            search: search.value || undefined,
            school_id:
                schoolFilter.value !== "all" ? schoolFilter.value : undefined,
            type_id: typeFilter.value !== "all" ? typeFilter.value : undefined,
            status:
                statusFilter.value !== "all" ? statusFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

watch(
    () => props.registrations.data,
    () => {
        selectedIds.value = [];
    },
);

onUnmounted(() => clearTimeout(searchTimer));

// Download Excel (.xlsx) mengikuti filter aktif
const isExporting = ref(false);

async function handleExportExcel() {
    isExporting.value = true;
    try {
        const params = new URLSearchParams();
        if (search.value) params.set("search", search.value);
        if (schoolFilter.value !== "all")
            params.set("school_id", schoolFilter.value);
        if (typeFilter.value !== "all") params.set("type_id", typeFilter.value);
        if (statusFilter.value !== "all")
            params.set("status", statusFilter.value);

        const res = await fetch(
            `/pmb/admin/calon-siswa/export-json?${params.toString()}`,
            { headers: { Accept: "application/json" } },
        );
        const json = (await res.json()) as {
            registrations: PmbRegistrationItem[];
        };

        if (!json.registrations || json.registrations.length === 0) {
            toast.error("Tidak ada data calon siswa untuk diunduh.");
            return;
        }

        const rows = json.registrations.map((r, idx) => ({
            NO: idx + 1,
            NO_PENDAFTARAN: r.no_pendaftaran,
            TAHUN_PELAJARAN: r.tahun_pelajaran,
            STATUS: r.status_pendaftaran,
            DAFTAR_ULANG: r.sudah_daftar_ulang ? "Sudah" : "Belum",
            ROMBEL_PLOTTING: r.target_rombel?.kode || "-",
            JENIS_PENDAFTAR: r.registration_type?.nama || "Murid Baru",
            TINGKAT_TUJUAN: r.tingkat_tujuan,
            NAMA_LENGKAP: r.nama,
            NIK: r.nik,
            NO_KK: r.no_kk || "",
            NISN: r.nisn || "",
            JK: r.jk,
            TEMPAT_LAHIR: r.tempat_lahir || "",
            TANGGAL_LAHIR: r.tgl_lahir || "",
            ASAL_SEKOLAH: r.asal_sekolah || r.master_school?.nama_sekolah || "",
            ALAMAT: [r.dusun, r.alamat_jalan, r.desa, r.kecamatan]
                .filter(Boolean)
                .join(", "),
            NAMA_AYAH: r.ayah_nama || "",
            NAMA_IBU: r.ibu_nama || "",
            NO_WA_ORTU: r.ortu_hp || r.ayah_hp || r.ibu_hp || "",
            STATUS_PIP: r.status_pip,
            STATUS_PKH: r.status_pkh,
            STATUS_KKS: r.status_kks,
            KELENGKAPAN_EMIS: `${r.emis_completion_percent}%`,
        }));

        const ws = XLSX.utils.json_to_sheet(rows);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Calon_Siswa_PMB");
        XLSX.writeFile(
            wb,
            `Data_Calon_Siswa_PMB_${new Date().toISOString().slice(0, 10)}.xlsx`,
        );
        toast.success(
            `Berhasil mengunduh ${rows.length} data calon siswa ke Excel.`,
        );
    } catch {
        toast.error("Gagal mengunduh file Excel.");
    } finally {
        isExporting.value = false;
    }
}

// Modal Tambah Calon Siswa
const showCreateModal = ref(false);
const createForm = useForm({
    pmb_registration_type_id: props.registrationTypes[0]?.id ?? "",
    master_school_id: "" as number | "",
    asal_sekolah: "",
    tingkat_tujuan: "1",
    nama: "",
    nik: "",
    no_kk: "",
    nisn: "",
    jk: "L",
    tempat_lahir: "Ciamis",
    tgl_lahir: "",
    ayah_nama: "",
    ibu_nama: "",
    ortu_hp: "",
    alamat_jalan: "",
    desa: "Maparah",
    kecamatan: "Panjalu",
});

const isCreatePindahan = computed(() => {
    const selected = props.registrationTypes.find(
        (t) => Number(t.id) === Number(createForm.pmb_registration_type_id),
    );
    return selected?.emis_mapping === "Pindahan";
});

function openCreateModal() {
    createForm.reset();
    createForm.clearErrors();
    createForm.pmb_registration_type_id = props.registrationTypes[0]?.id ?? "";
    createForm.tingkat_tujuan = "1";
    createForm.jk = "L";
    createForm.tempat_lahir = "Ciamis";
    createForm.desa = "Maparah";
    createForm.kecamatan = "Panjalu";
    showCreateModal.value = true;
}

function submitCreate() {
    createForm.post("/pmb/admin/calon-siswa", {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            toast.success("Calon siswa berhasil ditambahkan.");
        },
    });
}

// Modal Show Detail + Verifikasi Daftar Ulang + Checklist Berkas Fisik
const showDetailModal = ref(false);
const activeItem = ref<PmbRegistrationItem | null>(null);

const verifyForm = useForm({
    status_pendaftaran: "Mendaftar",
    cek_berkas_fisik: {
        kk: false,
        akta: false,
        ijazah_ra: false,
        foto: false,
        bantuan: false,
    },
    catatan_panitia: "",
});

function openDetailModal(item: PmbRegistrationItem) {
    activeItem.value = item;
    verifyForm.status_pendaftaran =
        item.status_pendaftaran === "Sudah Masuk EMIS"
            ? "Daftar Ulang"
            : item.status_pendaftaran;
    const cek = item.cek_berkas_fisik ?? {};
    verifyForm.cek_berkas_fisik = {
        kk: Boolean(cek.kk),
        akta: Boolean(cek.akta),
        ijazah_ra: Boolean(cek.ijazah_ra),
        foto: Boolean(cek.foto),
        bantuan: Boolean(cek.bantuan),
    };
    verifyForm.catatan_panitia = item.catatan_panitia ?? "";
    showDetailModal.value = true;
}

const checklistKeys = [
    "kk",
    "akta",
    "ijazah_ra",
    "foto",
    "bantuan",
] as const;

const checkedChecklistCount = computed(
    () =>
        checklistKeys.filter((k) => Boolean(verifyForm.cek_berkas_fisik[k]))
            .length,
);

const isChecklistComplete = computed(
    () => checkedChecklistCount.value === checklistKeys.length,
);

const canSubmitVerification = computed(
    () =>
        verifyForm.status_pendaftaran !== "Daftar Ulang" ||
        isChecklistComplete.value,
);

function submitVerification() {
    if (!activeItem.value) return;
    if (!canSubmitVerification.value) {
        toast.error(
            "Semua persyaratan berkas fisik (5/5) wajib diceklis terlebih dahulu sebelum menyimpan status Daftar Ulang.",
        );
        return;
    }
    verifyForm.post(
        `/pmb/admin/calon-siswa/${activeItem.value.id}/verifikasi`,
        {
            preserveScroll: true,
            onSuccess: () => {
                showDetailModal.value = false;
                toast.success(
                    "Status & verifikasi berkas fisik berhasil disimpan.",
                );
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] || "Gagal memperbarui status.",
                );
            },
        },
    );
}

// Aksi Massal Ceklis
const isBulkProcessing = ref(false);
const showBulkDeleteModal = ref(false);

function runBulkAction(
    action: "delete" | "mark_verified" | "mark_accepted" | "mark_daftar_ulang",
) {
    if (selectedIds.value.length === 0) return;
    isBulkProcessing.value = true;
    router.post(
        "/pmb/admin/calon-siswa/bulk-action",
        { action, ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
                showBulkDeleteModal.value = false;
                toast.success("Aksi massal berhasil dijalankan.");
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] || "Gagal memproses aksi massal.",
                );
            },
            onFinish: () => {
                isBulkProcessing.value = false;
            },
        },
    );
}

function deleteSingle(item: PmbRegistrationItem) {
    if (
        !confirm(
            `Hapus permanen calon siswa ${item.nama} (${item.no_pendaftaran}) beserta akun Orang Tuanya?`,
        )
    )
        return;

    router.delete(`/pmb/admin/calon-siswa/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success(`Calon siswa ${item.nama} dihapus.`),
    });
}

// Cetak Kartu Bukti
const printRef = ref<HTMLElement | null>(null);
const printTargets = ref<PmbRegistrationItem[]>([]);

async function handlePrint(items: PmbRegistrationItem[]) {
    if (items.length === 0) return;
    printTargets.value = items;
    await nextTick();
    printElement(printRef.value, "Kartu Bukti Pendaftaran PMB");
}

function statusBadge(status: string): string {
    if (status === "Sudah Masuk EMIS")
        return "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300";
    if (status === "Daftar Ulang")
        return "bg-blue-500/15 text-blue-700 dark:text-blue-300";
    if (status === "Diterima" || status === "Diverifikasi")
        return "bg-cyan-500/15 text-cyan-700 dark:text-cyan-300";
    if (status === "Ditolak")
        return "bg-red-500/15 text-red-700 dark:text-red-300";
    return "bg-amber-500/15 text-amber-700 dark:text-amber-300";
}
</script>

<template>
    <Head title="Data Calon Siswa PMB Madrasah" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Data Calon Siswa PMB Madrasah (PPMBM)"
            :description="`Kelola seluruh pendaftar T.P. ${setting.tahun_pelajaran}, verifikasi berkas fisik Daftar Ulang, dan unduh rekap Excel.`"
        >
            <template #actions>
                <button
                    type="button"
                    :disabled="isExporting"
                    class="chip gap-1.5 font-semibold"
                    @click="handleExportExcel"
                >
                    <Download class="size-3.5 text-emerald-600" />
                    {{ isExporting ? "Mengunduh…" : "Download Excel" }}
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="openCreateModal"
                >
                    <UserPlus class="size-4" />
                    Tambah Calon Siswa
                </button>
            </template>
        </PageHeader>

        <!-- Info Akun Orang Tua yang baru dibuat -->
        <div
            v-if="createdAccountNotice"
            class="surface border-emerald-500/50 bg-emerald-500/10 p-4 text-xs"
        >
            <div
                class="flex items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-300"
            >
                <CheckCircle2 class="size-5" />
                Calon Siswa {{ createdAccountNotice.nama }} Berhasil
                Ditambahkan!
            </div>
            <div
                class="mt-2 flex flex-wrap gap-6 rounded-lg bg-card p-3 font-mono text-sm"
            >
                <div>
                    No. Pendaftaran:
                    <strong class="text-emerald-600">{{
                        createdAccountNotice.no_pendaftaran
                    }}</strong>
                </div>
                <div>
                    Password Ortu ({{ createdAccountNotice.password_label }}):
                    <strong class="text-emerald-600">{{
                        createdAccountNotice.password_awal
                    }}</strong>
                </div>
            </div>
        </div>

        <!-- 4 Kartu KPI -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total Pendaftar</p>
                <p class="mt-1 text-2xl font-bold tabular">{{ stats.total }}</p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    L: {{ stats.l }} · P: {{ stats.p }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Diterima / Proses</p>
                <p class="mt-1 text-2xl font-bold tabular text-cyan-600">
                    {{ stats.diterima }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Sudah Daftar Ulang (Siap EMIS)
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ stats.daftar_ulang }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Resmi Masuk EMIS</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ stats.masuk_emis }}
                </p>
            </div>
        </div>

        <!-- Tabel & Filter -->
        <section class="surface overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-border/60 p-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="search"
                            type="search"
                            class="field pl-9"
                            placeholder="Cari nama, no. daftar, NIK, asal…"
                        />
                    </div>

                    <select
                        v-model="schoolFilter"
                        class="field w-auto max-w-[220px]"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Asal Sekolah</option>
                        <option value="manual">Input Manual / Mandiri</option>
                        <option
                            v-for="s in schools"
                            :key="s.id"
                            :value="String(s.id)"
                        >
                            {{ s.nama_sekolah }}
                        </option>
                    </select>

                    <select
                        v-model="typeFilter"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Jenis Daftar</option>
                        <option
                            v-for="t in registrationTypes"
                            :key="t.id"
                            :value="String(t.id)"
                        >
                            {{ t.nama }}
                        </option>
                    </select>

                    <select
                        v-model="statusFilter"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Status</option>
                        <option
                            v-for="st in statusOptions"
                            :key="st"
                            :value="st"
                        >
                            {{ st }}
                        </option>
                    </select>
                </div>

                <!-- Bar Aksi Ceklis Massal -->
                <div
                    v-if="selectedIds.length > 0"
                    class="flex flex-wrap items-center gap-2 rounded-lg border border-border bg-muted/60 px-3 py-2 text-xs"
                >
                    <CheckSquare class="size-4 text-emerald-600" />
                    <span class="font-bold">
                        {{ selectedIds.length }} pendaftar dipilih:
                    </span>
                    <button
                        type="button"
                        :disabled="isBulkProcessing"
                        class="rounded-md bg-cyan-600 px-2.5 py-1 font-semibold text-white hover:bg-cyan-700"
                        @click="runBulkAction('mark_accepted')"
                    >
                        Tandai Diterima
                    </button>
                    <button
                        type="button"
                        :disabled="isBulkProcessing"
                        class="rounded-md bg-blue-600 px-2.5 py-1 font-semibold text-white hover:bg-blue-700"
                        @click="runBulkAction('mark_daftar_ulang')"
                    >
                        Tandai Daftar Ulang
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-700"
                        @click="handlePrint(selectedItems)"
                    >
                        <Printer class="size-3.5" />
                        Cetak Bukti
                    </button>
                    <button
                        type="button"
                        :disabled="isBulkProcessing"
                        class="inline-flex items-center gap-1 rounded-md bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700"
                        @click="showBulkDeleteModal = true"
                    >
                        <Trash2 class="size-3.5" />
                        Hapus Massal
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-[980px]">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="isAllSelected"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleAll"
                                />
                            </th>
                            <th>No. Daftar &amp; Jenis</th>
                            <th>Nama Calon Siswa &amp; NIK</th>
                            <th>Asal Sekolah</th>
                            <th>L/P &amp; Tgl Lahir</th>
                            <th class="text-center">Rombel / EMIS</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="registrations.data.length === 0">
                            <td
                                colspan="8"
                                class="py-12 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data calon siswa sesuai filter.
                            </td>
                        </tr>
                        <tr v-for="item in registrations.data" :key="item.id">
                            <td class="text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.includes(item.id)"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleSelect(item.id)"
                                />
                            </td>
                            <td>
                                <p class="font-mono font-bold text-emerald-600">
                                    {{ item.no_pendaftaran }}
                                </p>
                                <p class="text-[10px] text-muted-foreground">
                                    {{
                                        item.registration_type?.nama ||
                                        "Murid Baru"
                                    }}
                                    (Kls {{ item.tingkat_tujuan }})
                                </p>
                            </td>
                            <td>
                                <p class="font-bold uppercase">
                                    {{ item.nama }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    NIK: {{ item.nik }}
                                </p>
                            </td>
                            <td class="text-xs">
                                {{
                                    item.asal_sekolah ||
                                    item.master_school?.nama_sekolah ||
                                    "-"
                                }}
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded px-1.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        item.jk === 'P'
                                            ? 'bg-pink-500/15 text-pink-600'
                                            : 'bg-blue-500/15 text-blue-600'
                                    "
                                >
                                    {{ item.jk }}
                                </span>
                                <span class="ml-1.5 font-mono text-[11px]">
                                    {{ item.tgl_lahir || "-" }}
                                </span>
                            </td>
                            <td class="text-center">
                                <p class="font-mono text-xs font-bold">
                                    {{
                                        item.target_rombel?.kode || "Belum Plot"
                                    }}
                                </p>
                                <p class="text-[10px] text-muted-foreground">
                                    EMIS {{ item.emis_completion_percent }}%
                                </p>
                            </td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        statusBadge(item.status_pendaftaran)
                                    "
                                >
                                    {{ item.status_pendaftaran }}
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-500/10"
                                        title="Lihat Detail & Verifikasi Daftar Ulang"
                                        @click="openDetailModal(item)"
                                    >
                                        <Eye class="size-4" />
                                    </button>
                                    <Link
                                        :href="`/pmb/admin/calon-siswa/${item.id}/edit`"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-500/10"
                                        title="Edit Data 6-Step"
                                    >
                                        <Pencil class="size-4" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-slate-500 hover:bg-muted"
                                        title="Cetak Bukti Pendaftaran"
                                        @click="handlePrint([item])"
                                    >
                                        <Printer class="size-4" />
                                    </button>
                                    <button
                                        v-if="
                                            item.status_pendaftaran !==
                                            'Sudah Masuk EMIS'
                                        "
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 hover:bg-red-500/10"
                                        title="Hapus Pendaftar"
                                        @click="deleteSingle(item)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="registrations" />
        </section>

        <!-- MODAL SHOW DETAIL + VERIFIKASI DAFTAR ULANG -->
        <Dialog v-model:open="showDetailModal">
            <DialogContent
                v-if="activeItem"
                class="max-h-[90vh] max-w-2xl overflow-y-auto text-xs"
            >
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ClipboardCheck class="size-5 text-emerald-600" />
                        Detail &amp; Verifikasi Daftar Ulang:
                        {{ activeItem.nama }}
                    </DialogTitle>
                    <DialogDescription>
                        No. Pendaftaran: {{ activeItem.no_pendaftaran }} · NIK:
                        {{ activeItem.nik }} · Kelengkapan EMIS:
                        {{ activeItem.emis_completion_percent }}%
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <!-- Ringkasan Biodata -->
                    <div
                        class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 bg-muted/20 p-4 sm:grid-cols-2"
                    >
                        <div>
                            <p class="text-muted-foreground">TTL &amp; JK</p>
                            <p class="font-semibold">
                                {{ activeItem.tempat_lahir || "-" }},
                                {{ activeItem.tgl_lahir || "-" }} ({{
                                    activeItem.jk
                                }})
                            </p>
                        </div>
                        <div>
                            <p class="text-muted-foreground">Sekolah Asal</p>
                            <p class="font-semibold">
                                {{ activeItem.asal_sekolah || "-" }}
                            </p>
                        </div>
                        <div>
                            <p class="text-muted-foreground">
                                Ayah / Ibu Kandung
                            </p>
                            <p class="font-semibold">
                                {{ activeItem.ayah_nama || "-" }} /
                                {{ activeItem.ibu_nama || "-" }}
                            </p>
                        </div>
                        <div>
                            <p class="text-muted-foreground">No. WhatsApp</p>
                            <p class="font-mono font-semibold">
                                {{ activeItem.ortu_hp || "-" }}
                            </p>
                        </div>
                    </div>

                    <!-- Preview Berkas Digital yang Diunggah -->
                    <div class="space-y-2">
                        <p class="font-bold">Berkas Digital Terunggah:</p>
                        <div class="flex flex-wrap gap-2">
                            <a
                                v-if="activeItem.foto_url"
                                :href="activeItem.foto_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Pas Foto 3x4
                            </a>
                            <a
                                v-if="activeItem.file_kk_url"
                                :href="activeItem.file_kk_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Scan KK
                            </a>
                            <a
                                v-if="activeItem.file_akta_url"
                                :href="activeItem.file_akta_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Scan Akta
                            </a>
                            <a
                                v-if="activeItem.file_ijazah_ra_url"
                                :href="activeItem.file_ijazah_ra_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Ijazah/SKL RA
                            </a>
                            <a
                                v-if="activeItem.file_kip_url"
                                :href="activeItem.file_kip_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Kartu PIP
                            </a>
                            <a
                                v-if="activeItem.file_pkh_url"
                                :href="activeItem.file_pkh_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Kartu PKH
                            </a>
                            <a
                                v-if="activeItem.file_kks_url"
                                :href="activeItem.file_kks_url"
                                target="_blank"
                                class="chip gap-1 text-emerald-600"
                            >
                                <FileText class="size-3.5" /> Kartu KKS
                            </a>
                            <span
                                v-if="
                                    !activeItem.foto_url &&
                                    !activeItem.file_kk_url &&
                                    !activeItem.file_akta_url
                                "
                                class="text-muted-foreground"
                            >
                                Belum ada berkas digital yang diunggah.
                            </span>
                        </div>
                    </div>

                    <!-- Form Verifikasi Daftar Ulang (Gerbang EMIS) -->
                    <form
                        v-if="
                            activeItem.status_pendaftaran !== 'Sudah Masuk EMIS'
                        "
                        class="space-y-3 rounded-xl border border-emerald-500/40 bg-emerald-500/5 p-4"
                        @submit.prevent="submitVerification"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p
                                class="font-bold text-emerald-700 dark:text-emerald-300"
                            >
                                Verifikasi Panitia &amp; Checklist Berkas Fisik
                                Daftar Ulang
                            </p>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                :class="
                                    isChecklistComplete
                                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                        : 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                "
                            >
                                Syarat Terceklis:
                                {{ checkedChecklistCount }}/5
                            </span>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                Status Pendaftaran
                            </label>
                            <select
                                v-model="verifyForm.status_pendaftaran"
                                class="field font-bold"
                            >
                                <option value="Mendaftar">Mendaftar</option>
                                <option value="Diverifikasi">
                                    Diverifikasi
                                </option>
                                <option value="Diterima">Diterima</option>
                                <option value="Daftar Ulang">
                                    Daftar Ulang (Siap Masuk EMIS)
                                </option>
                                <option value="Cadangan">Cadangan</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="verifyForm.cek_berkas_fisik.kk"
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Fotokopi KK Diterima
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="verifyForm.cek_berkas_fisik.akta"
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Fotokopi Akta Kelahiran
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="
                                        verifyForm.cek_berkas_fisik.ijazah_ra
                                    "
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Ijazah / SKL RA / TK
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="verifyForm.cek_berkas_fisik.foto"
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Pas Foto 3x4 Fisik
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="
                                        verifyForm.cek_berkas_fisik.bantuan
                                    "
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Verifikasi Berkas KIP/PKH/KKS (atau Tidak Ada)
                            </label>
                        </div>

                        <p
                            v-if="
                                verifyForm.status_pendaftaran ===
                                    'Daftar Ulang' && !isChecklistComplete
                            "
                            class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-[11px] font-semibold text-rose-700 dark:text-rose-300"
                        >
                            Semua persyaratan berkas fisik (5/5) wajib diceklis
                            terlebih dahulu agar siswa dapat masuk ke tahap
                            Daftar Ulang.
                        </p>

                        <div>
                            <label class="mb-1 block font-semibold">
                                Catatan Panitia (tampil di Dashboard Orang Tua)
                            </label>
                            <textarea
                                v-model="verifyForm.catatan_panitia"
                                rows="2"
                                class="field"
                                placeholder="Contoh: Harap bawa fotokopi KK terbaru saat daftar ulang."
                            />
                        </div>

                        <div class="flex justify-end gap-2">
                            <button
                                type="button"
                                class="chip"
                                @click="showDetailModal = false"
                            >
                                Tutup
                            </button>
                            <button
                                type="submit"
                                :disabled="
                                    verifyForm.processing ||
                                    !canSubmitVerification
                                "
                                class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Simpan Verifikasi
                            </button>
                        </div>
                    </form>
                </div>
            </DialogContent>
        </Dialog>

        <!-- MODAL TAMBAH CALON SISWA -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Tambah Calon Siswa Baru</DialogTitle>
                    <DialogDescription>
                        Nomor Pendaftaran &amp; Akun Orang Tua langsung dibuat
                        otomatis oleh sistem.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-3 text-xs" @submit.prevent="submitCreate">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Jenis Pendaftaran *
                            </label>
                            <select
                                v-model="createForm.pmb_registration_type_id"
                                class="field font-semibold"
                                required
                            >
                                <option
                                    v-for="t in registrationTypes"
                                    :key="`add-${t.id}`"
                                    :value="t.id"
                                >
                                    {{ t.nama }}
                                </option>
                            </select>
                        </div>
                        <div v-if="isCreatePindahan">
                            <label class="mb-1 block font-semibold">
                                Mendaftar ke Kelas *
                            </label>
                            <select
                                v-model="createForm.tingkat_tujuan"
                                class="field font-semibold"
                            >
                                <option value="1">Kelas 1 MI</option>
                                <option value="2">Kelas 2 MI</option>
                                <option value="3">Kelas 3 MI</option>
                                <option value="4">Kelas 4 MI</option>
                                <option value="5">Kelas 5 MI</option>
                                <option value="6">Kelas 6 MI</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Asal Sekolah (Dropdown)
                            </label>
                            <select
                                v-model="createForm.master_school_id"
                                class="field"
                            >
                                <option value="">-- Ketik Manual --</option>
                                <option
                                    v-for="s in schools"
                                    :key="`as-${s.id}`"
                                    :value="s.id"
                                >
                                    {{ s.nama_sekolah }}
                                </option>
                            </select>
                        </div>
                        <div v-if="createForm.master_school_id === ''">
                            <label class="mb-1 block font-semibold">
                                Nama Asal Sekolah (Manual)
                            </label>
                            <input
                                v-model="createForm.asal_sekolah"
                                class="field uppercase"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold">
                                Nama Lengkap Calon Siswa *
                            </label>
                            <input
                                v-model="createForm.nama"
                                class="field font-bold uppercase"
                                required
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                NIK (16 Digit) *
                            </label>
                            <input
                                v-model="createForm.nik"
                                maxlength="16"
                                class="field font-mono"
                                required
                            />
                            <p
                                v-if="createForm.errors.nik"
                                class="mt-1 text-red-500"
                            >
                                {{ createForm.errors.nik }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                NISN (Opsional, 10 Digit)
                            </label>
                            <input
                                v-model="createForm.nisn"
                                maxlength="10"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Tempat Lahir *
                            </label>
                            <input
                                v-model="createForm.tempat_lahir"
                                class="field"
                                required
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Tanggal Lahir *
                            </label>
                            <input
                                v-model="createForm.tgl_lahir"
                                type="date"
                                class="field"
                                required
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Jenis Kelamin *
                            </label>
                            <select v-model="createForm.jk" class="field">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                No. WA Orang Tua *
                            </label>
                            <input
                                v-model="createForm.ortu_hp"
                                class="field font-mono"
                                required
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Nama Ayah
                            </label>
                            <input
                                v-model="createForm.ayah_nama"
                                class="field uppercase"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Nama Ibu Kandung *
                            </label>
                            <input
                                v-model="createForm.ibu_nama"
                                class="field uppercase"
                                required
                            />
                        </div>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <button
                            type="button"
                            class="chip"
                            @click="showCreateModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-5 font-bold text-white hover:bg-emerald-700"
                        >
                            Simpan Pendaftar
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL KONFIRMASI HAPUS MASSAL -->
        <Dialog v-model:open="showBulkDeleteModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Hapus {{ selectedIds.length }} Calon Siswa Terpilih?
                    </DialogTitle>
                    <DialogDescription>
                        Calon siswa yang sudah masuk EMIS otomatis dilindungi
                        dan tidak akan terhapus.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showBulkDeleteModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isBulkProcessing"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700"
                        @click="runBulkAction('delete')"
                    >
                        Ya, Hapus Massal
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <div ref="printRef" class="hidden">
            <BuktiPendaftaranSheet
                v-for="item in printTargets"
                :key="`p-${item.id}`"
                :registration="item"
                :profile="profile"
            />
        </div>
    </div>
</template>
