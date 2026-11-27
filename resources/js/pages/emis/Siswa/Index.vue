<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import {
    BookOpen,
    IdCard,
    Pencil,
    Printer,
    Search,
    Trash2,
    User,
    UserPlus,
    Users,
} from "@lucide/vue";
import { onUnmounted, ref, watch } from "vue";
import { toast } from "vue-sonner";
import BukuIndukSheet from "@/components/emis/BukuIndukSheet.vue";
import KtsCard from "@/components/emis/KtsCard.vue";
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
import { printElement } from "@/lib/print";
import type { Paginated } from "@/types";
import type {
    MadrasahProfileData,
    RombelOption,
    StudentItem,
} from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Data Induk Siswa MI", href: "/emis/siswa" },
        ],
    },
});

const props = defineProps<{
    students: Paginated<StudentItem>;
    rombels: RombelOption[];
    profile: MadrasahProfileData;
    filters: {
        search: string;
        rombel: string;
        status_siswa: string;
        status_emis: string;
    };
    summary: {
        total: number;
        aktif: number;
        lengkap: number;
        belum: number;
    };
}>();

const search = ref(props.filters.search);
const rombel = ref(props.filters.rombel);
const statusSiswa = ref(props.filters.status_siswa);
const statusEmis = ref(props.filters.status_emis);

const bukuIndukTarget = ref<StudentItem | null>(null);
const ktsTarget = ref<StudentItem | null>(null);
const deleteTarget = ref<StudentItem | null>(null);
const isDeleting = ref(false);

const bukuIndukPrintRef = ref<HTMLElement | null>(null);
const ktsPrintRef = ref<HTMLElement | null>(null);

let searchTimer: ReturnType<typeof setTimeout> | undefined;

function applyFilters() {
    router.get(
        "/emis/siswa",
        {
            search: search.value || undefined,
            rombel: rombel.value !== "all" ? rombel.value : undefined,
            status_siswa:
                statusSiswa.value !== "all" ? statusSiswa.value : undefined,
            status_emis:
                statusEmis.value !== "all" ? statusEmis.value : undefined,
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
    rombel.value = "all";
    statusSiswa.value = "all";
    statusEmis.value = "all";
    applyFilters();
}

function statusBadgeClass(status: string): string {
    if (status === "Aktif") {
        return "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300";
    }
    if (status === "Lulus") {
        return "bg-purple-500/15 text-purple-700 dark:text-purple-300";
    }
    return "bg-amber-500/15 text-amber-700 dark:text-amber-300";
}

function handlePrintBukuInduk() {
    if (!bukuIndukTarget.value) return;
    printElement(
        bukuIndukPrintRef.value,
        `Buku Induk - ${bukuIndukTarget.value.nama}`,
    );
}

function handlePrintKts() {
    if (!ktsTarget.value) return;
    printElement(ktsPrintRef.value, `KTS - ${ktsTarget.value.nama}`);
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    const nama = deleteTarget.value.nama;

    router.delete(`/emis/siswa/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            toast.success(`Data siswa ${nama} telah dihapus permanen.`);
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

onUnmounted(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Data Induk Siswa MI (EMIS 4.0)" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Buku Induk & Master Data Siswa MI (EMIS 4.0)"
            description="Kelola identitas siswa Kelas 1 - 6, pas foto 3x4, rombel MI, nomor seri ijazah MI, serta cetak buku induk & KTS."
        >
            <template #actions>
                <Link href="/emis/cetak-massal" class="chip gap-1.5">
                    <Printer class="size-3.5" />
                    Cetak Massal
                </Link>
                <Link
                    href="/emis/siswa/create"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white shadow-sm hover:bg-emerald-700"
                >
                    <UserPlus class="size-4" />
                    Tambah Siswa
                </Link>
            </template>
        </PageHeader>

        <!-- Ringkasan Cepat -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Total Terdata</p>
                <p class="mt-1 text-2xl font-bold tabular">
                    {{ summary.total }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Siswa Aktif MI</p>
                <p class="mt-1 text-2xl font-bold tabular text-emerald-600">
                    {{ summary.aktif }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Validasi EMIS Lengkap
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-blue-600">
                    {{ summary.lengkap }}
                </p>
            </div>
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Atribut EMIS Belum Lengkap
                </p>
                <p class="mt-1 text-2xl font-bold tabular text-amber-600">
                    {{ summary.belum }}
                </p>
            </div>
        </div>

        <!-- Filter & Tabel Master Siswa -->
        <section class="surface overflow-hidden">
            <div
                class="grid grid-cols-1 gap-3 border-b border-border/60 p-4 sm:grid-cols-2 lg:grid-cols-6"
            >
                <div class="relative sm:col-span-2">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="search"
                        class="field pl-9"
                        placeholder="Cari Nama, NISN, NIK, NIS Lokal, atau No. Ijazah MI…"
                    />
                </div>

                <select v-model="rombel" class="field" @change="applyFilters">
                    <option value="all">Semua Tingkat / Rombel</option>
                    <option v-for="r in rombels" :key="r.id" :value="r.kode">
                        Kelas {{ r.kode }}
                    </option>
                </select>

                <select
                    v-model="statusSiswa"
                    class="field"
                    @change="applyFilters"
                >
                    <option value="all">Semua Status Siswa</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Lulus">Lulus</option>
                    <option value="Mutasi Keluar">Mutasi Keluar</option>
                    <option value="Putus Sekolah">Putus Sekolah</option>
                </select>

                <select
                    v-model="statusEmis"
                    class="field"
                    @change="applyFilters"
                >
                    <option value="all">Semua Validasi EMIS</option>
                    <option value="Lengkap">Lengkap (100%)</option>
                    <option value="Belum">Belum Lengkap</option>
                </select>

                <button
                    type="button"
                    class="chip justify-center"
                    @click="resetFilters"
                >
                    Reset Filter
                </button>
            </div>

            <div v-if="students.data.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[960px]">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Lengkap &amp; Identitas</th>
                            <th>L/P</th>
                            <th>Rombel</th>
                            <th>Status</th>
                            <th>No. Seri Ijazah MI</th>
                            <th>Bantuan</th>
                            <th>EMIS</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in students.data" :key="s.id">
                            <td>
                                <div
                                    class="flex h-12 w-9 items-center justify-center overflow-hidden rounded border border-border bg-muted"
                                >
                                    <img
                                        v-if="s.foto_url"
                                        :src="s.foto_url"
                                        :alt="s.nama"
                                        class="h-full w-full object-cover"
                                    />
                                    <User
                                        v-else
                                        class="size-4 text-muted-foreground"
                                    />
                                </div>
                            </td>
                            <td>
                                <p class="font-bold uppercase">{{ s.nama }}</p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    NISN: {{ s.nisn || "-" }} | NIK:
                                    {{ s.nik || "-" }}
                                </p>
                            </td>
                            <td class="font-bold">{{ s.jk }}</td>
                            <td>
                                <span
                                    class="inline-flex rounded-md bg-muted px-2 py-0.5 text-xs font-bold"
                                >
                                    {{ s.rombel || "-" }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="statusBadgeClass(s.status_siswa)"
                                >
                                    {{ s.status_siswa }}
                                </span>
                            </td>
                            <td class="font-mono text-[11px]">
                                {{ s.no_seri_ijazah_madrasah || "-" }}
                            </td>
                            <td>
                                <span
                                    v-if="s.status_pip === 'Ya'"
                                    class="inline-flex rounded bg-blue-500/15 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:text-blue-300"
                                >
                                    PIP
                                </span>
                                <span v-else class="text-muted-foreground">
                                    -
                                </span>
                            </td>
                            <td>
                                <span
                                    v-if="s.emis_valid"
                                    class="inline-flex rounded bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                >
                                    Lengkap
                                </span>
                                <span
                                    v-else
                                    :title="`Kurang: ${s.emis_missing_fields.join(', ')}`"
                                    class="inline-flex cursor-help rounded bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300"
                                >
                                    Belum
                                </span>
                            </td>
                            <td>
                                <div
                                    class="flex items-center justify-center gap-1"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-purple-600 transition-colors hover:bg-purple-500/10"
                                        title="Lihat & Cetak Buku Induk A4"
                                        @click="bukuIndukTarget = s"
                                    >
                                        <BookOpen class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-indigo-600 transition-colors hover:bg-indigo-500/10"
                                        title="Kartu Tanda Siswa (KTS)"
                                        @click="ktsTarget = s"
                                    >
                                        <IdCard class="size-4" />
                                    </button>
                                    <Link
                                        :href="`/emis/siswa/${s.id}/edit`"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-emerald-600 transition-colors hover:bg-emerald-500/10"
                                        title="Edit Data Siswa"
                                    >
                                        <Pencil class="size-4" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 transition-colors hover:bg-red-500/10"
                                        title="Hapus Siswa"
                                        @click="deleteTarget = s"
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
                    <Users class="size-5" />
                </span>
                <p class="text-sm font-semibold">
                    Tidak ada data siswa yang sesuai filter
                </p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Ubah kata kunci pencarian, reset filter, atau tambahkan
                    siswa baru.
                </p>
                <button type="button" class="chip mt-2" @click="resetFilters">
                    Reset Filter
                </button>
            </div>

            <Pagination :paginator="students" />
        </section>

        <!-- MODAL 1: PREVIEW & CETAK BUKU INDUK A4 -->
        <Dialog
            :open="bukuIndukTarget !== null"
            @update:open="(val) => !val && (bukuIndukTarget = null)"
        >
            <DialogContent
                class="flex max-h-[90vh] max-w-4xl flex-col overflow-hidden p-0"
            >
                <DialogHeader
                    class="flex flex-row items-center justify-between border-b border-border px-5 py-3.5"
                >
                    <div>
                        <DialogTitle class="text-sm">
                            Lembar Buku Induk Siswa MI — EMIS 4.0
                        </DialogTitle>
                        <DialogDescription class="text-xs">
                            NIK &amp; No. KK otomatis disamarkan 10 digit
                            terakhir saat dicetak.
                        </DialogDescription>
                    </div>
                    <button
                        type="button"
                        class="mr-6 inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-700"
                        @click="handlePrintBukuInduk"
                    >
                        <Printer class="size-3.5" />
                        Cetak A4
                    </button>
                </DialogHeader>

                <div
                    ref="bukuIndukPrintRef"
                    class="overflow-y-auto bg-slate-100 p-4 dark:bg-slate-900"
                >
                    <BukuIndukSheet
                        v-if="bukuIndukTarget"
                        :student="bukuIndukTarget"
                        :profile="profile"
                    />
                </div>
            </DialogContent>
        </Dialog>

        <!-- MODAL 2: PREVIEW & CETAK KTS -->
        <Dialog
            :open="ktsTarget !== null"
            @update:open="(val) => !val && (ktsTarget = null)"
        >
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-sm">
                        Kartu Tanda Siswa (KTS)
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Pratinjau kartu pelajar untuk cetak satuan.
                    </DialogDescription>
                </DialogHeader>

                <div ref="ktsPrintRef" class="py-2">
                    <KtsCard
                        v-if="ktsTarget"
                        :student="ktsTarget"
                        :profile="profile"
                    />
                </div>

                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="ktsTarget = null"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700"
                        @click="handlePrintKts"
                    >
                        <Printer class="size-3.5" />
                        Cetak KTS
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL 3: KONFIRMASI HAPUS SISWA -->
        <Dialog
            :open="deleteTarget !== null"
            @update:open="(val) => !val && (deleteTarget = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus Data Siswa?</DialogTitle>
                    <DialogDescription>
                        Data peserta didik
                        <strong>{{ deleteTarget?.nama }}</strong> beserta nilai
                        RDM-nya akan dihapus permanen.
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
