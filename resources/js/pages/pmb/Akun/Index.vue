<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    CheckCircle2,
    CheckSquare,
    Pencil,
    Search,
    ShieldCheck,
    Trash2,
    UserPlus,
    XCircle,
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
import type { ManagedUserItem, ManagedUserRole } from "@/types/pmb";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "PMB Madrasah", href: "/pmb/admin/master-sekolah" },
            { title: "Manajemen Akun", href: "/pmb/admin/akun" },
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
    users: Paginated<ManagedUserItem>;
    schools: SchoolOption[];
    currentUserId: number | null;
    filters: {
        search: string;
        role: string;
        school_id: string;
    };
    stats: {
        total: number;
        superadmin: number;
        admin_sekolah: number;
        orang_tua: number;
    };
}>();

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role);
const schoolFilter = ref(props.filters.school_id);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

// Checkbox massal (kecualikan akun aktif sendiri)
const selectedIds = ref<number[]>([]);

const selectableUsers = computed(() =>
    props.users.data.filter((u) => u.id !== props.currentUserId),
);

const isAllSelected = computed(
    () =>
        selectableUsers.value.length > 0 &&
        selectableUsers.value.every((u) => selectedIds.value.includes(u.id)),
);

function toggleAll() {
    if (isAllSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = selectableUsers.value.map((u) => u.id);
    }
}

function toggleSelect(id: number) {
    if (id === props.currentUserId) return;
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value.push(id);
    }
}

function applyFilters() {
    router.get(
        "/pmb/admin/akun",
        {
            search: search.value || undefined,
            role: roleFilter.value !== "all" ? roleFilter.value : undefined,
            school_id:
                schoolFilter.value !== "all" ? schoolFilter.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

watch(
    () => props.users.data,
    () => {
        selectedIds.value = [];
    },
);

onUnmounted(() => clearTimeout(searchTimer));

function roleLabel(role: ManagedUserRole): string {
    if (role === "superadmin") return "Superadmin";
    if (role === "admin_sekolah") return "Admin Sekolah";
    return "Orang Tua / Wali";
}

function roleBadgeClass(role: ManagedUserRole): string {
    if (role === "superadmin") {
        return "bg-purple-500/15 text-purple-700 dark:text-purple-300";
    }
    if (role === "admin_sekolah") {
        return "bg-blue-500/15 text-blue-700 dark:text-blue-300";
    }
    return "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300";
}

// Modal Tambah / Edit Akun
const showFormModal = ref(false);
const editingUser = ref<ManagedUserItem | null>(null);

const form = useForm({
    name: "",
    email: "",
    username: "",
    role: "admin_sekolah" as ManagedUserRole,
    master_school_id: "" as number | "",
    password: "",
    is_active: true,
});

function openCreateModal() {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = "admin_sekolah";
    form.master_school_id = props.schools[0]?.id ?? "";
    form.is_active = true;
    showFormModal.value = true;
}

function openEditModal(u: ManagedUserItem) {
    editingUser.value = u;
    form.clearErrors();
    form.name = u.name;
    form.email = u.email;
    form.username = u.username ?? "";
    form.role = u.role;
    form.master_school_id = u.master_school_id ?? "";
    form.password = "";
    form.is_active = u.is_active;
    showFormModal.value = true;
}

function submitAccount() {
    if (editingUser.value) {
        form.put(`/pmb/admin/akun/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                toast.success("Akun berhasil diperbarui.");
            },
        });
    } else {
        form.post("/pmb/admin/akun", {
            preserveScroll: true,
            onSuccess: () => {
                showFormModal.value = false;
                toast.success("Akun baru berhasil dibuat.");
            },
        });
    }
}

function deleteSingleUser(u: ManagedUserItem) {
    if (!confirm(`Hapus permanen akun ${u.name}?`)) return;
    router.delete(`/pmb/admin/akun/${u.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success(`Akun ${u.name} dihapus.`),
    });
}

// Aksi Massal
const isProcessingBulk = ref(false);
const pendingBulkAction = ref<"delete" | "activate" | "deactivate" | null>(
    null,
);

function executeBulkAction(action: "delete" | "activate" | "deactivate") {
    if (selectedIds.value.length === 0) return;

    if (action === "delete") {
        pendingBulkAction.value = "delete";
        return;
    }

    runBulkRequest(action);
}

function runBulkRequest(action: "delete" | "activate" | "deactivate") {
    isProcessingBulk.value = true;
    router.post(
        "/pmb/admin/akun/bulk-action",
        { action, ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
                pendingBulkAction.value = null;
                toast.success("Aksi massal akun berhasil dijalankan.");
            },
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] ||
                        "Gagal menjalankan aksi massal.",
                );
            },
            onFinish: () => {
                isProcessingBulk.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Manajemen Akun 3 Role (PPMBM)" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Manajemen Akun & Hak Akses (Superadmin, Admin Sekolah, Orang Tua)"
            description="Kelola seluruh akun sistem EMIS & PMB Madrasah beserta aksi ceklis massal."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="openCreateModal"
                >
                    <UserPlus class="size-4" />
                    Tambah Akun
                </button>
            </template>
        </PageHeader>

        <!-- 4 Kartu Ringkasan Role -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total Akun</p>
                <p class="mt-1 text-2xl font-bold tabular">{{ stats.total }}</p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Superadmin</p>
                <p class="mt-1 text-2xl font-bold tabular text-purple-600">
                    {{ stats.superadmin }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Admin Sekolah Mitra</p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ stats.admin_sekolah }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Orang Tua / Wali</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ stats.orang_tua }}
                </p>
            </div>
        </div>

        <!-- Filter & Tabel Manajemen Akun -->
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
                            placeholder="Cari nama, email, atau no. pendaftaran…"
                        />
                    </div>

                    <select
                        v-model="roleFilter"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Role</option>
                        <option value="superadmin">Superadmin</option>
                        <option value="admin_sekolah">Admin Sekolah</option>
                        <option value="orang_tua">Orang Tua / Wali</option>
                    </select>

                    <select
                        v-model="schoolFilter"
                        class="field w-auto max-w-[240px]"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Sekolah Mitra</option>
                        <option
                            v-for="s in schools"
                            :key="s.id"
                            :value="String(s.id)"
                        >
                            {{ s.nama_sekolah }}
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
                        {{ selectedIds.length }} akun dipilih:
                    </span>
                    <button
                        type="button"
                        :disabled="isProcessingBulk"
                        class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-700"
                        @click="executeBulkAction('activate')"
                    >
                        <CheckCircle2 class="size-3.5" />
                        Aktifkan
                    </button>
                    <button
                        type="button"
                        :disabled="isProcessingBulk"
                        class="inline-flex items-center gap-1 rounded-md bg-amber-600 px-2.5 py-1 font-semibold text-white hover:bg-amber-700"
                        @click="executeBulkAction('deactivate')"
                    >
                        <XCircle class="size-3.5" />
                        Nonaktifkan
                    </button>
                    <button
                        type="button"
                        :disabled="isProcessingBulk"
                        class="inline-flex items-center gap-1 rounded-md bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700"
                        @click="executeBulkAction('delete')"
                    >
                        <Trash2 class="size-3.5" />
                        Hapus
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-[860px]">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="isAllSelected"
                                    :disabled="selectableUsers.length === 0"
                                    class="size-4 rounded border-border accent-emerald-600"
                                    @change="toggleAll"
                                />
                            </th>
                            <th>Nama Pengguna</th>
                            <th>Email / No. Pendaftaran</th>
                            <th>Role</th>
                            <th>Sekolah Mitra / Siswa Terkait</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="users.data.length === 0">
                            <td
                                colspan="7"
                                class="py-12 text-center text-xs text-muted-foreground"
                            >
                                Tidak ada akun yang sesuai filter.
                            </td>
                        </tr>
                        <tr v-for="u in users.data" :key="u.id">
                            <td class="text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.includes(u.id)"
                                    :disabled="u.id === currentUserId"
                                    class="size-4 rounded border-border accent-emerald-600 disabled:opacity-40"
                                    @change="toggleSelect(u.id)"
                                />
                            </td>
                            <td>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold">{{ u.name }}</span>
                                    <span
                                        v-if="u.id === currentUserId"
                                        class="rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                    >
                                        Anda
                                    </span>
                                </div>
                            </td>
                            <td>
                                <p class="text-xs">{{ u.email }}</p>
                                <p
                                    v-if="u.username"
                                    class="font-mono text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                                >
                                    Login ID: {{ u.username }}
                                </p>
                            </td>
                            <td>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="roleBadgeClass(u.role)"
                                >
                                    <ShieldCheck class="size-3" />
                                    {{ roleLabel(u.role) }}
                                </span>
                            </td>
                            <td class="text-xs">
                                <span
                                    v-if="u.master_school"
                                    class="font-semibold"
                                >
                                    {{ u.master_school.nama_sekolah }}
                                </span>
                                <span
                                    v-else-if="u.pmb_registration"
                                    class="text-muted-foreground"
                                >
                                    {{ u.pmb_registration.nama }} ({{
                                        u.pmb_registration.no_pendaftaran
                                    }})
                                </span>
                                <span v-else class="text-muted-foreground">
                                    Akses Penuh Madrasah
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="
                                        u.is_active
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-red-500/15 text-red-700 dark:text-red-300'
                                    "
                                >
                                    {{ u.is_active ? "Aktif" : "Nonaktif" }}
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-500/10"
                                        title="Edit Akun"
                                        @click="openEditModal(u)"
                                    >
                                        <Pencil class="size-4" />
                                    </button>
                                    <button
                                        v-if="u.id !== currentUserId"
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 hover:bg-red-500/10"
                                        title="Hapus Akun"
                                        @click="deleteSingleUser(u)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="users" />
        </section>

        <!-- MODAL TAMBAH / EDIT AKUN -->
        <Dialog v-model:open="showFormModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingUser
                                ? `Edit Akun: ${editingUser.name}`
                                : "Tambah Akun Baru"
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Pilih role akun. Untuk Admin Sekolah, pilih sekolah asal
                        mitra yang diwakilinya.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-3 text-xs" @submit.prevent="submitAccount">
                    <div>
                        <label class="mb-1 block font-semibold">
                            Nama Lengkap / Nama Operator *
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            class="field"
                            required
                        />
                        <p v-if="form.errors.name" class="mt-1 text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Role Akun *
                            </label>
                            <select
                                v-model="form.role"
                                class="field font-semibold"
                                :disabled="editingUser?.id === currentUserId"
                            >
                                <option value="superadmin">Superadmin</option>
                                <option value="admin_sekolah">
                                    Admin Sekolah
                                </option>
                                <option value="orang_tua">
                                    Orang Tua / Wali
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                Username / No. Pendaftaran (Opsional)
                            </label>
                            <input
                                v-model="form.username"
                                type="text"
                                class="field font-mono"
                                placeholder="Contoh: PMB26-0001"
                            />
                            <p
                                v-if="form.errors.username"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.username }}
                            </p>
                        </div>
                    </div>

                    <div v-if="form.role === 'admin_sekolah'">
                        <label class="mb-1 block font-semibold">
                            Sekolah Asal Mitra *
                        </label>
                        <select
                            v-model="form.master_school_id"
                            class="field font-semibold"
                            required
                        >
                            <option value="">-- Pilih Sekolah Asal --</option>
                            <option
                                v-for="s in schools"
                                :key="`opt-${s.id}`"
                                :value="s.id"
                            >
                                {{ s.nama_sekolah }} ({{ s.jenjang }})
                            </option>
                        </select>
                        <p
                            v-if="form.errors.master_school_id"
                            class="mt-1 text-red-500"
                        >
                            {{ form.errors.master_school_id }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Email *
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                class="field"
                                required
                            />
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block font-semibold">
                                {{
                                    editingUser
                                        ? "Password Baru (kosongkan jika tetap)"
                                        : "Password *"
                                }}
                            </label>
                            <input
                                v-model="form.password"
                                type="password"
                                class="field"
                                :required="!editingUser"
                            />
                            <p
                                v-if="form.errors.password"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.password }}
                            </p>
                        </div>
                    </div>

                    <label
                        v-if="editingUser?.id !== currentUserId"
                        class="flex items-center gap-2 pt-1 font-semibold"
                    >
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                        />
                        Status Akun Aktif (diizinkan login)
                    </label>

                    <DialogFooter class="gap-2 pt-2">
                        <button
                            type="button"
                            class="chip"
                            @click="showFormModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {{ form.processing ? "Menyimpan…" : "Simpan Akun" }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL KONFIRMASI HAPUS MASSAL AKUN -->
        <Dialog
            :open="pendingBulkAction === 'delete'"
            @update:open="(val) => !val && (pendingBulkAction = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Hapus Permanen {{ selectedIds.length }} Akun?
                    </DialogTitle>
                    <DialogDescription>
                        Akun yang dipilih akan dihapus dan tidak dapat digunakan
                        login kembali.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="pendingBulkAction = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isProcessingBulk"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700"
                        @click="runBulkRequest('delete')"
                    >
                        {{
                            isProcessingBulk
                                ? "Menghapus…"
                                : "Ya, Hapus Terpilih"
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
