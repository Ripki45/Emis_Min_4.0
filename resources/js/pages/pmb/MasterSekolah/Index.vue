<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    Building2,
    CheckSquare,
    ListChecks,
    Pencil,
    Plus,
    Search,
    Trash2,
} from "@lucide/vue";
import { computed, onUnmounted, ref, watch } from "vue";
import { toast } from "vue-sonner";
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
import type { MasterSchoolItem, PmbRegistrationTypeItem } from "@/types/pmb";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "PMB Madrasah", href: "/pmb/admin/master-sekolah" },
            {
                title: "Master Sekolah & Jenis Pendaftar",
                href: "/pmb/admin/master-sekolah",
            },
        ],
    },
});

const props = defineProps<{
    schools: Paginated<MasterSchoolItem>;
    registrationTypes: PmbRegistrationTypeItem[];
    jenjangOptions: string[];
    filters: {
        search: string;
        jenjang: string;
    };
    stats: {
        total_schools: number;
        active_schools: number;
        total_types: number;
    };
}>();

const activeTab = ref<"schools" | "types">("schools");
const search = ref(props.filters.search);
const jenjang = ref(props.filters.jenjang);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

// Checkbox massal Sekolah Asal
const selectedSchoolIds = ref<number[]>([]);
const isAllSchoolsSelected = computed(
    () =>
        props.schools.data.length > 0 &&
        props.schools.data.every((s) => selectedSchoolIds.value.includes(s.id)),
);

function toggleAllSchools() {
    if (isAllSchoolsSelected.value) {
        selectedSchoolIds.value = [];
    } else {
        selectedSchoolIds.value = props.schools.data.map((s) => s.id);
    }
}

function toggleSchoolSelection(id: number) {
    if (selectedSchoolIds.value.includes(id)) {
        selectedSchoolIds.value = selectedSchoolIds.value.filter(
            (i) => i !== id,
        );
    } else {
        selectedSchoolIds.value.push(id);
    }
}

function applyFilters() {
    router.get(
        "/pmb/admin/master-sekolah",
        {
            search: search.value || undefined,
            jenjang: jenjang.value !== "all" ? jenjang.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

watch(
    () => props.schools.data,
    () => {
        selectedSchoolIds.value = [];
    },
);

onUnmounted(() => clearTimeout(searchTimer));

// Modal CRUD Sekolah Asal
const showSchoolModal = ref(false);
const editingSchool = ref<MasterSchoolItem | null>(null);
const schoolForm = useForm({
    nama_sekolah: "",
    npsn: "",
    jenjang: "RA",
    alamat: "",
    desa: "",
    kecamatan: "Panjalu",
    kepala_sekolah: "",
    no_hp: "",
    is_active: true,
});

function openCreateSchool() {
    editingSchool.value = null;
    schoolForm.reset();
    schoolForm.clearErrors();
    schoolForm.jenjang = "RA";
    schoolForm.kecamatan = "Panjalu";
    schoolForm.is_active = true;
    showSchoolModal.value = true;
}

function openEditSchool(item: MasterSchoolItem) {
    editingSchool.value = item;
    schoolForm.clearErrors();
    schoolForm.nama_sekolah = item.nama_sekolah;
    schoolForm.npsn = item.npsn ?? "";
    schoolForm.jenjang = item.jenjang;
    schoolForm.alamat = item.alamat ?? "";
    schoolForm.desa = item.desa ?? "";
    schoolForm.kecamatan = item.kecamatan ?? "";
    schoolForm.kepala_sekolah = item.kepala_sekolah ?? "";
    schoolForm.no_hp = item.no_hp ?? "";
    schoolForm.is_active = item.is_active;
    showSchoolModal.value = true;
}

function submitSchool() {
    if (editingSchool.value) {
        schoolForm.put(`/pmb/admin/master-sekolah/${editingSchool.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showSchoolModal.value = false;
                toast.success("Sekolah asal berhasil diperbarui.");
            },
        });
    } else {
        schoolForm.post("/pmb/admin/master-sekolah", {
            preserveScroll: true,
            onSuccess: () => {
                showSchoolModal.value = false;
                toast.success("Sekolah asal berhasil ditambahkan.");
            },
        });
    }
}

const showBulkDeleteModal = ref(false);
const isBulkDeleting = ref(false);

function confirmBulkDeleteSchools() {
    isBulkDeleting.value = true;
    router.post(
        "/pmb/admin/master-sekolah/bulk-destroy",
        { ids: selectedSchoolIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                showBulkDeleteModal.value = false;
                selectedSchoolIds.value = [];
                toast.success("Sekolah asal terpilih berhasil dihapus.");
            },
            onFinish: () => {
                isBulkDeleting.value = false;
            },
        },
    );
}

function deleteSingleSchool(item: MasterSchoolItem) {
    if (!confirm(`Hapus sekolah asal ${item.nama_sekolah}?`)) return;
    router.delete(`/pmb/admin/master-sekolah/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success("Sekolah asal dihapus."),
    });
}

// Modal CRUD Jenis Pendaftar
const showTypeModal = ref(false);
const editingType = ref<PmbRegistrationTypeItem | null>(null);
const typeForm = useForm({
    kode: "",
    nama: "",
    emis_mapping: "Siswa Baru" as "Siswa Baru" | "Pindahan",
    deskripsi: "",
    is_active: true,
});

function openCreateType() {
    editingType.value = null;
    typeForm.reset();
    typeForm.clearErrors();
    typeForm.emis_mapping = "Siswa Baru";
    typeForm.is_active = true;
    showTypeModal.value = true;
}

function openEditType(item: PmbRegistrationTypeItem) {
    editingType.value = item;
    typeForm.clearErrors();
    typeForm.kode = item.kode;
    typeForm.nama = item.nama;
    typeForm.emis_mapping = item.emis_mapping;
    typeForm.deskripsi = item.deskripsi ?? "";
    typeForm.is_active = item.is_active;
    showTypeModal.value = true;
}

function submitType() {
    if (editingType.value) {
        typeForm.put(`/pmb/admin/jenis-pendaftar/${editingType.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showTypeModal.value = false;
                toast.success("Jenis pendaftar berhasil diperbarui.");
            },
        });
    } else {
        typeForm.post("/pmb/admin/jenis-pendaftar", {
            preserveScroll: true,
            onSuccess: () => {
                showTypeModal.value = false;
                toast.success("Jenis pendaftar berhasil ditambahkan.");
            },
        });
    }
}

function deleteType(item: PmbRegistrationTypeItem) {
    if (!confirm(`Hapus jenis pendaftar ${item.nama}?`)) return;
    router.delete(`/pmb/admin/jenis-pendaftar/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success("Jenis pendaftar dihapus."),
    });
}
</script>

<template>
    <Head title="Master Sekolah & Jenis Pendaftar PMB" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Master Sekolah Asal & Jenis Pendaftar (PPMBM)"
            description="Kelola daftar RA/TK/PAUD/SD/MI mitra untuk dropdown login Admin Sekolah serta kategori pendaftaran."
        >
            <template #actions>
                <button
                    v-if="activeTab === 'schools'"
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="openCreateSchool"
                >
                    <Plus class="size-4" />
                    Tambah Sekolah Asal
                </button>
                <button
                    v-else
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="openCreateType"
                >
                    <Plus class="size-4" />
                    Tambah Jenis Pendaftar
                </button>
            </template>
        </PageHeader>

        <!-- Ringkasan -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total Sekolah Asal</p>
                <p class="mt-1 text-2xl font-bold tabular">
                    {{ stats.total_schools }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Sekolah Mitra Aktif</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ stats.active_schools }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Jenis Pendaftar</p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ stats.total_types }}
                </p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="surface flex gap-2 p-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
                :class="
                    activeTab === 'schools'
                        ? 'bg-emerald-600 text-white'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="activeTab = 'schools'"
            >
                <Building2 class="size-4" />
                Sekolah Asal ({{ stats.total_schools }})
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
                :class="
                    activeTab === 'types'
                        ? 'bg-emerald-600 text-white'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="activeTab = 'types'"
            >
                <ListChecks class="size-4" />
                Jenis Pendaftar ({{ stats.total_types }})
            </button>
        </div>

        <!-- TAB 1: MASTER SEKOLAH ASAL -->
        <section v-if="activeTab === 'schools'" class="surface overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-border/60 p-4 sm:flex-row sm:items-center sm:justify-between"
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
                            placeholder="Cari nama sekolah, NPSN, desa…"
                        />
                    </div>
                    <select
                        v-model="jenjang"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Jenjang</option>
                        <option v-for="j in jenjangOptions" :key="j" :value="j">
                            {{ j }}
                        </option>
                    </select>
                </div>

                <!-- Bar Aksi Massal Ceklis -->
                <div
                    v-if="selectedSchoolIds.length > 0"
                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs dark:border-red-900/50 dark:bg-red-950/30"
                >
                    <CheckSquare class="size-4 text-red-600" />
                    <span class="font-semibold">
                        {{ selectedSchoolIds.length }} dipilih
                    </span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md bg-red-600 px-2.5 py-1 font-bold text-white hover:bg-red-700"
                        @click="showBulkDeleteModal = true"
                    >
                        <Trash2 class="size-3.5" />
                        Hapus Terpilih
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-[820px]">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="isAllSchoolsSelected"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleAllSchools"
                                />
                            </th>
                            <th>Nama Sekolah Asal &amp; NPSN</th>
                            <th>Jenjang</th>
                            <th>Wilayah (Desa / Kec)</th>
                            <th>Kepala / Kontak</th>
                            <th class="text-center">Akun / Pendaftar</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="schools.data.length === 0">
                            <td
                                colspan="8"
                                class="py-12 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data sekolah asal yang sesuai filter.
                            </td>
                        </tr>
                        <tr v-for="s in schools.data" :key="s.id">
                            <td class="text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedSchoolIds.includes(s.id)"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleSchoolSelection(s.id)"
                                />
                            </td>
                            <td>
                                <p class="font-bold uppercase">
                                    {{ s.nama_sekolah }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    NPSN: {{ s.npsn || "-" }}
                                </p>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded bg-muted px-2 py-0.5 text-[11px] font-bold"
                                >
                                    {{ s.jenjang }}
                                </span>
                            </td>
                            <td>
                                {{ s.desa || "-" }}, Kec.
                                {{ s.kecamatan || "-" }}
                            </td>
                            <td>
                                <p>{{ s.kepala_sekolah || "-" }}</p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    {{ s.no_hp || "-" }}
                                </p>
                            </td>
                            <td class="text-center font-mono text-xs">
                                {{ s.users_count ?? 0 }} akun /
                                <strong>{{
                                    s.registrations_count ?? 0
                                }}</strong>
                                siswa
                            </td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        s.is_active
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-slate-500/15 text-slate-600'
                                    "
                                >
                                    {{ s.is_active ? "Aktif" : "Nonaktif" }}
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-500/10"
                                        title="Edit Sekolah"
                                        @click="openEditSchool(s)"
                                    >
                                        <Pencil class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 hover:bg-red-500/10"
                                        title="Hapus Sekolah"
                                        @click="deleteSingleSchool(s)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="schools" />
        </section>

        <!-- TAB 2: JENIS PENDAFTAR -->
        <section v-else class="surface overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table min-w-[680px]">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Jenis Pendaftar</th>
                            <th>Sinkron EMIS</th>
                            <th>Keterangan</th>
                            <th class="text-center">Pendaftar</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="t in registrationTypes" :key="t.id">
                            <td class="font-mono font-bold">{{ t.kode }}</td>
                            <td class="font-semibold">{{ t.nama }}</td>
                            <td>
                                <span
                                    class="inline-flex rounded bg-blue-500/15 px-2 py-0.5 text-[11px] font-bold text-blue-700 dark:text-blue-300"
                                >
                                    {{ t.emis_mapping }}
                                </span>
                            </td>
                            <td class="text-muted-foreground">
                                {{ t.deskripsi || "-" }}
                            </td>
                            <td class="text-center font-mono font-bold">
                                {{ t.registrations_count ?? 0 }}
                            </td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        t.is_active
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-slate-500/15 text-slate-600'
                                    "
                                >
                                    {{ t.is_active ? "Aktif" : "Nonaktif" }}
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-500/10"
                                        @click="openEditType(t)"
                                    >
                                        <Pencil class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 hover:bg-red-500/10"
                                        @click="deleteType(t)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- MODAL TAMBAH / EDIT SEKOLAH ASAL -->
        <Dialog v-model:open="showSchoolModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingSchool
                                ? "Edit Sekolah Asal"
                                : "Tambah Sekolah Asal Mitra"
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Sekolah aktif akan otomatis muncul pada dropdown login
                        Admin Sekolah dan form pendaftaran PMB.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-3 text-xs" @submit.prevent="submitSchool">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold">
                                Nama Sekolah *
                            </label>
                            <input
                                v-model="schoolForm.nama_sekolah"
                                type="text"
                                class="field uppercase"
                                placeholder="Contoh: RA AL-HUDA MAPARAH"
                                required
                            />
                            <p
                                v-if="schoolForm.errors.nama_sekolah"
                                class="mt-1 text-red-500"
                            >
                                {{ schoolForm.errors.nama_sekolah }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Jenjang *
                            </label>
                            <select v-model="schoolForm.jenjang" class="field">
                                <option
                                    v-for="j in jenjangOptions"
                                    :key="`m-${j}`"
                                    :value="j"
                                >
                                    {{ j }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-semibold">NPSN</label>
                            <input
                                v-model="schoolForm.npsn"
                                type="text"
                                class="field font-mono"
                            />
                            <p
                                v-if="schoolForm.errors.npsn"
                                class="mt-1 text-red-500"
                            >
                                {{ schoolForm.errors.npsn }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                No. HP / WA Operator
                            </label>
                            <input
                                v-model="schoolForm.no_hp"
                                type="text"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Desa / Kelurahan
                            </label>
                            <input
                                v-model="schoolForm.desa"
                                type="text"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Kecamatan
                            </label>
                            <input
                                v-model="schoolForm.kecamatan"
                                type="text"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold">
                            Nama Kepala Sekolah
                        </label>
                        <input
                            v-model="schoolForm.kepala_sekolah"
                            type="text"
                            class="field"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold">Alamat</label>
                        <input
                            v-model="schoolForm.alamat"
                            type="text"
                            class="field"
                        />
                    </div>

                    <label class="flex items-center gap-2 pt-1 font-semibold">
                        <input
                            v-model="schoolForm.is_active"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                        />
                        Aktif (tampil di dropdown login Admin Sekolah)
                    </label>

                    <DialogFooter class="gap-2 pt-2">
                        <button
                            type="button"
                            class="chip"
                            @click="showSchoolModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="schoolForm.processing"
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {{
                                schoolForm.processing
                                    ? "Menyimpan…"
                                    : "Simpan Sekolah"
                            }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL TAMBAH / EDIT JENIS PENDAFTAR -->
        <Dialog v-model:open="showTypeModal">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingType
                                ? "Edit Jenis Pendaftar"
                                : "Tambah Jenis Pendaftar"
                        }}
                    </DialogTitle>
                </DialogHeader>

                <form class="space-y-3 text-xs" @submit.prevent="submitType">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Kode *
                            </label>
                            <input
                                v-model="typeForm.kode"
                                type="text"
                                class="field font-mono uppercase"
                                placeholder="BARU / PINDAHAN"
                                required
                            />
                            <p
                                v-if="typeForm.errors.kode"
                                class="mt-1 text-red-500"
                            >
                                {{ typeForm.errors.kode }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Sinkron ke EMIS *
                            </label>
                            <select
                                v-model="typeForm.emis_mapping"
                                class="field"
                            >
                                <option value="Siswa Baru">Siswa Baru</option>
                                <option value="Pindahan">Pindahan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold">
                            Nama Jenis Pendaftar *
                        </label>
                        <input
                            v-model="typeForm.nama"
                            type="text"
                            class="field"
                            required
                        />
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold">
                            Deskripsi
                        </label>
                        <input
                            v-model="typeForm.deskripsi"
                            type="text"
                            class="field"
                        />
                    </div>

                    <label class="flex items-center gap-2 font-semibold">
                        <input
                            v-model="typeForm.is_active"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                        />
                        Aktif
                    </label>

                    <DialogFooter class="gap-2 pt-2">
                        <button
                            type="button"
                            class="chip"
                            @click="showTypeModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="typeForm.processing"
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700"
                        >
                            Simpan
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL KONFIRMASI HAPUS MASSAL SEKOLAH -->
        <Dialog v-model:open="showBulkDeleteModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Hapus {{ selectedSchoolIds.length }} Sekolah Asal?
                    </DialogTitle>
                    <DialogDescription>
                        Data sekolah asal terpilih akan dihapus permanen.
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
                        @click="confirmBulkDeleteSchools"
                    >
                        {{ isBulkDeleting ? "Menghapus…" : "Ya, Hapus Massal" }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
