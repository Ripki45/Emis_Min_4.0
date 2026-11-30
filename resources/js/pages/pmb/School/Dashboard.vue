<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from "@inertiajs/vue3";
import {
    CheckCircle2,
    CheckSquare,
    KeyRound,
    Pencil,
    Printer,
    Search,
    Ticket,
    Trash2,
    UserPlus,
} from "@lucide/vue";
import { computed, nextTick, onUnmounted, ref, watch } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import Pagination from "@/components/Pagination.vue";
import BuktiPendaftaranSheet from "@/components/pmb/BuktiPendaftaranSheet.vue";
import SlipAkunKolektifSheet from "@/components/pmb/SlipAkunKolektifSheet.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import SchoolLayout from "@/layouts/SchoolLayout.vue";
import { printElement } from "@/lib/print";
import type { Paginated } from "@/types";
import type { MadrasahProfileData } from "@/types/emis";
import type {
    MasterSchoolItem,
    PmbRegistrationItem,
    PmbRegistrationTypeItem,
    PmbSettingData,
} from "@/types/pmb";

defineOptions({
    layout: SchoolLayout,
});

setLayoutProps({ title: "Dashboard & Input Calon Siswa" });

const props = defineProps<{
    profile: MadrasahProfileData;
    setting: PmbSettingData;
    school: MasterSchoolItem;
    registrations: Paginated<PmbRegistrationItem>;
    registrationTypes: PmbRegistrationTypeItem[];
    statusOptions: string[];
    filters: {
        search: string;
        status: string;
        type_id: string;
    };
    stats: {
        total: number;
        l: number;
        p: number;
        daftar_ulang: number;
        masuk_emis: number;
        lengkap_80: number;
    };
    createdAccountNotice?: {
        type: "created" | "reset";
        nama: string;
        no_pendaftaran: string;
        password_awal: string;
        password_label: string;
    } | null;
}>();

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const typeFilter = ref(props.filters.type_id);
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
        "/pmb/sekolah/dashboard",
        {
            search: search.value || undefined,
            status:
                statusFilter.value !== "all" ? statusFilter.value : undefined,
            type_id: typeFilter.value !== "all" ? typeFilter.value : undefined,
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

// Modal Tambah Calon Siswa Cepat
const showCreateModal = ref(false);
const createForm = useForm({
    pmb_registration_type_id: props.registrationTypes[0]?.id ?? "",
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
    desa: props.school.desa ?? "Maparah",
    kecamatan: props.school.kecamatan ?? "Panjalu",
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
    createForm.desa = props.school.desa ?? "Maparah";
    createForm.kecamatan = props.school.kecamatan ?? "Panjalu";
    showCreateModal.value = true;
}

function submitCreate() {
    createForm.post("/pmb/sekolah/calon-siswa", {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            toast.success(
                "Calon siswa didaftarkan & akun Orang Tua otomatis dibuat.",
            );
        },
    });
}

// Hapus satuan & massal
const showBulkDeleteModal = ref(false);
const isBulkDeleting = ref(false);

function deleteSingle(item: PmbRegistrationItem) {
    if (
        !confirm(
            `Hapus calon siswa ${item.nama} beserta akun Orang Tuanya (${item.no_pendaftaran})?`,
        )
    )
        return;

    router.delete(`/pmb/sekolah/calon-siswa/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success(`Data ${item.nama} berhasil dihapus.`),
    });
}

function confirmBulkDelete() {
    isBulkDeleting.value = true;
    router.post(
        "/pmb/sekolah/calon-siswa/bulk-destroy",
        { ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                showBulkDeleteModal.value = false;
                selectedIds.value = [];
                toast.success("Calon siswa terpilih berhasil dihapus.");
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] || "Gagal menghapus data.",
                );
            },
            onFinish: () => {
                isBulkDeleting.value = false;
            },
        },
    );
}

function resetPassword(item: PmbRegistrationItem) {
    if (
        !confirm(
            `Reset password akun Orang Tua ${item.nama} (${item.no_pendaftaran}) ke default (NISN / Tanggal Lahir)?`,
        )
    )
        return;

    router.post(
        `/pmb/sekolah/calon-siswa/${item.id}/reset-password`,
        {},
        {
            preserveScroll: true,
            onSuccess: () =>
                toast.success("Password akun Orang Tua berhasil direset."),
        },
    );
}

// Cetak Kartu Bukti A4 & Slip Akun Kolektif
const printBuktiRef = ref<HTMLElement | null>(null);
const printSlipRef = ref<HTMLElement | null>(null);
const printTargets = ref<PmbRegistrationItem[]>([]);

async function handlePrintBukti(items: PmbRegistrationItem[]) {
    if (items.length === 0) return;
    printTargets.value = items;
    await nextTick();
    printElement(
        printBuktiRef.value,
        `Kartu Bukti PMB - ${props.school.nama_sekolah}`,
    );
}

async function handlePrintSlips(items: PmbRegistrationItem[]) {
    if (items.length === 0) return;
    printTargets.value = items;
    await nextTick();
    printElement(
        printSlipRef.value,
        `Slip Akun Orang Tua - ${props.school.nama_sekolah}`,
    );
}

function statusBadge(status: string): string {
    if (status === "Sudah Masuk EMIS")
        return "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300";
    if (status === "Daftar Ulang" || status === "Diterima")
        return "bg-blue-500/15 text-blue-700 dark:text-blue-300";
    if (status === "Ditolak")
        return "bg-red-500/15 text-red-700 dark:text-red-300";
    return "bg-amber-500/15 text-amber-700 dark:text-amber-300";
}
</script>

<template>
    <Head :title="`Admin Sekolah — ${school.nama_sekolah}`" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="`Pendaftaran Kolektif — ${school.nama_sekolah}`"
            :description="`Kelola calon peserta didik dari ${school.nama_sekolah} menuju ${profile.nama_madrasah} (T.P. ${setting.tahun_pelajaran}).`"
        >
            <template #actions>
                <button
                    v-if="registrations.data.length > 0"
                    type="button"
                    class="chip gap-1.5"
                    @click="handlePrintSlips(registrations.data)"
                >
                    <Ticket class="size-3.5 text-blue-600" />
                    Cetak Semua Slip Akun Ortu
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="openCreateModal"
                >
                    <UserPlus class="size-4" />
                    Daftarkan Calon Siswa
                </button>
            </template>
        </PageHeader>

        <!-- Notifikasi Kredensial Akun Orang Tua (Baru dibuat / Direset) -->
        <div
            v-if="createdAccountNotice"
            class="surface border-emerald-500/50 bg-emerald-500/10 p-4 text-xs"
        >
            <div
                class="flex items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-300"
            >
                <CheckCircle2 class="size-5" />
                {{
                    createdAccountNotice.type === "reset"
                        ? `Password Akun Orang Tua ${createdAccountNotice.nama} Berhasil Direset:`
                        : `Calon Siswa ${createdAccountNotice.nama} Terdaftar! Berikut Akses Login Orang Tua:`
                }}
            </div>
            <div
                class="mt-2 flex flex-wrap items-center gap-6 rounded-lg bg-card p-3 font-mono text-sm"
            >
                <div>
                    No. Pendaftaran:
                    <strong class="text-emerald-600">
                        {{ createdAccountNotice.no_pendaftaran }}
                    </strong>
                </div>
                <div>
                    Password ({{ createdAccountNotice.password_label }}):
                    <strong class="text-emerald-600">
                        {{ createdAccountNotice.password_awal }}
                    </strong>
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
                <p class="text-xs text-muted-foreground">
                    Biodata Siap (&ge;80%)
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-amber-500">
                    {{ stats.lengkap_80 }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Sudah Daftar Ulang</p>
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

        <!-- Tabel Calon Siswa + Filter + Ceklis Massal -->
        <section class="surface overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-border/60 p-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="search"
                            type="search"
                            class="field pl-9"
                            placeholder="Cari nama, no. daftar, NIK, ibu…"
                        />
                    </div>
                    <select
                        v-model="typeFilter"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Jenis</option>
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
                    class="flex flex-wrap items-center gap-2 rounded-lg border border-border bg-muted/60 px-3 py-1.5 text-xs"
                >
                    <CheckSquare class="size-4 text-emerald-600" />
                    <span class="font-bold">
                        {{ selectedIds.length }} dipilih:
                    </span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md bg-blue-600 px-2.5 py-1 font-semibold text-white hover:bg-blue-700"
                        @click="handlePrintSlips(selectedItems)"
                    >
                        <Ticket class="size-3.5" />
                        Cetak Slip Akun
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-700"
                        @click="handlePrintBukti(selectedItems)"
                    >
                        <Printer class="size-3.5" />
                        Cetak Kartu Bukti
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700"
                        @click="showBulkDeleteModal = true"
                    >
                        <Trash2 class="size-3.5" />
                        Hapus
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-[920px]">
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
                            <th>No. Pendaftaran &amp; Akun Ortu</th>
                            <th>Nama Calon Siswa &amp; NIK</th>
                            <th>L/P &amp; Tgl Lahir</th>
                            <th>Orang Tua &amp; WA</th>
                            <th class="text-center">Kelengkapan</th>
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
                                Belum ada calon siswa dari
                                {{ school.nama_sekolah }}. Klik
                                <strong>Daftarkan Calon Siswa</strong> untuk
                                mulai menginput.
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
                                    <span v-if="item.nisn">
                                        · NISN: {{ item.nisn }}
                                    </span>
                                </p>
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
                            <td>
                                <p class="text-xs">
                                    Ibu: {{ item.ibu_nama || "-" }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    {{ item.ortu_hp || "-" }}
                                </p>
                            </td>
                            <td class="text-center">
                                <span
                                    class="font-mono text-xs font-bold"
                                    :class="
                                        item.emis_completion_percent >= 80
                                            ? 'text-emerald-600'
                                            : 'text-amber-500'
                                    "
                                >
                                    {{ item.emis_completion_percent }}%
                                </span>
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
                                        title="Cetak Kartu Bukti Pendaftaran"
                                        @click="handlePrintBukti([item])"
                                    >
                                        <Printer class="size-4" />
                                    </button>
                                    <Link
                                        :href="`/pmb/sekolah/calon-siswa/${item.id}/edit`"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-500/10"
                                        title="Lengkapi / Edit 6-Step Biodata"
                                    >
                                        <Pencil class="size-4" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-amber-600 hover:bg-amber-500/10"
                                        title="Reset Password Akun Ortu ke Default"
                                        @click="resetPassword(item)"
                                    >
                                        <KeyRound class="size-4" />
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

        <!-- MODAL DAFTARKAN CALON SISWA BARU -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        Daftarkan Calon Siswa dari {{ school.nama_sekolah }}
                    </DialogTitle>
                    <DialogDescription>
                        Nomor Pendaftaran dan akun Orang Tua (password default
                        NISN / Tanggal Lahir DDMMYYYY) langsung terbentuk
                        otomatis.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="space-y-3.5 text-xs"
                    @submit.prevent="submitCreate"
                >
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
                                    :key="`c-${t.id}`"
                                    :value="t.id"
                                >
                                    {{ t.nama }}
                                </option>
                            </select>
                        </div>

                        <div v-if="isCreatePindahan">
                            <label class="mb-1 block font-semibold">
                                Mendaftar Pindahan ke Kelas *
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

                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold">
                                Nama Lengkap Calon Siswa *
                            </label>
                            <input
                                v-model="createForm.nama"
                                type="text"
                                class="field font-bold uppercase"
                                required
                            />
                            <p
                                v-if="createForm.errors.nama"
                                class="mt-1 text-red-500"
                            >
                                {{ createForm.errors.nama }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                NIK Siswa (16 Digit) *
                            </label>
                            <input
                                v-model="createForm.nik"
                                type="text"
                                maxlength="16"
                                inputmode="numeric"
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
                                No. Kartu Keluarga (16 Digit, Opsional)
                            </label>
                            <input
                                v-model="createForm.no_kk"
                                type="text"
                                maxlength="16"
                                inputmode="numeric"
                                class="field font-mono"
                            />
                            <p
                                v-if="createForm.errors.no_kk"
                                class="mt-1 text-red-500"
                            >
                                {{ createForm.errors.no_kk }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                NISN (10 Digit, kosongkan jika belum punya)
                            </label>
                            <input
                                v-model="createForm.nisn"
                                type="text"
                                maxlength="10"
                                inputmode="numeric"
                                class="field font-mono"
                            />
                            <p
                                v-if="createForm.errors.nisn"
                                class="mt-1 text-red-500"
                            >
                                {{ createForm.errors.nisn }}
                            </p>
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
                                Tempat Lahir *
                            </label>
                            <input
                                v-model="createForm.tempat_lahir"
                                type="text"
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
                                Nama Ayah Kandung
                            </label>
                            <input
                                v-model="createForm.ayah_nama"
                                type="text"
                                class="field uppercase"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                Nama Ibu Kandung *
                            </label>
                            <input
                                v-model="createForm.ibu_nama"
                                type="text"
                                class="field uppercase"
                                required
                            />
                            <p
                                v-if="createForm.errors.ibu_nama"
                                class="mt-1 text-red-500"
                            >
                                {{ createForm.errors.ibu_nama }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                No. WhatsApp Orang Tua *
                            </label>
                            <input
                                v-model="createForm.ortu_hp"
                                type="text"
                                placeholder="08xxxxxxxxxx"
                                class="field font-mono"
                                required
                            />
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                Alamat / Dusun
                            </label>
                            <input
                                v-model="createForm.alamat_jalan"
                                type="text"
                                class="field"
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
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-5 font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {{
                                createForm.processing
                                    ? "Mendaftarkan…"
                                    : "Simpan & Buat Akun Ortu"
                            }}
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
                        Data pendaftar beserta akun login Orang Tuanya akan
                        dihapus. Siswa yang sudah masuk EMIS otomatis
                        dilindungi.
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
                        :disabled="isBulkDeleting"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700"
                        @click="confirmBulkDelete"
                    >
                        {{
                            isBulkDeleting ? "Menghapus…" : "Ya, Hapus Terpilih"
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- KONTAINER CETAK KARTU BUKTI (SATUAN / MASSAL) -->
        <div ref="printBuktiRef" class="hidden">
            <BuktiPendaftaranSheet
                v-for="item in printTargets"
                :key="`bukti-${item.id}`"
                :registration="item"
                :profile="profile"
            />
        </div>

        <!-- KONTAINER CETAK SLIP AKUN ORANG TUA KOLEKTIF -->
        <div ref="printSlipRef" class="hidden">
            <SlipAkunKolektifSheet
                :registrations="printTargets"
                :profile="profile"
                :school-name="school.nama_sekolah"
            />
        </div>
    </div>
</template>
