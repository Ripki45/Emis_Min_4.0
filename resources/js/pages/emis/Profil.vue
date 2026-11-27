<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    Building2,
    ImagePlus,
    RotateCcw,
    Save,
    ShieldCheck,
    Trash2,
} from "@lucide/vue";
import { computed, onUnmounted, ref } from "vue";
import { toast } from "vue-sonner";
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Profil Madrasah & Kop Surat", href: "/emis/profil" },
        ],
    },
});

type MadrasahProfile = {
    id: number;
    nama_madrasah: string;
    tahun_pelajaran: string;
    nsm: string | null;
    npsn: string | null;
    kemenag_kab: string | null;
    alamat: string | null;
    tempat_surat: string | null;
    website: string | null;
    email: string | null;
    kepala_nama: string | null;
    kepala_nip: string | null;
    operator_nama: string | null;
    operator_hp: string | null;
    logo_kiri_url: string | null;
    logo_kanan_url: string | null;
};

const props = defineProps<{
    profile: MadrasahProfile;
}>();

const form = useForm({
    nama_madrasah: props.profile.nama_madrasah ?? "",
    tahun_pelajaran: props.profile.tahun_pelajaran ?? "",
    nsm: props.profile.nsm ?? "",
    npsn: props.profile.npsn ?? "",
    kemenag_kab: props.profile.kemenag_kab ?? "",
    alamat: props.profile.alamat ?? "",
    tempat_surat: props.profile.tempat_surat ?? "Ciamis",
    website: props.profile.website ?? "",
    email: props.profile.email ?? "",
    kepala_nama: props.profile.kepala_nama ?? "",
    kepala_nip: props.profile.kepala_nip ?? "",
    operator_nama: props.profile.operator_nama ?? "",
    operator_hp: props.profile.operator_hp ?? "",
    logo_kiri: null as File | null,
    logo_kanan: null as File | null,
    remove_logo_kiri: false,
    remove_logo_kanan: false,
});

const localLogoKiri = ref<string | null>(props.profile.logo_kiri_url);
const localLogoKanan = ref<string | null>(props.profile.logo_kanan_url);
const objectUrls: string[] = [];

const showResetDialog = ref(false);
const isResetting = ref(false);

const previewProfile = computed(() => ({
    nama_madrasah: form.nama_madrasah,
    kemenag_kab: form.kemenag_kab,
    alamat: form.alamat,
    nsm: form.nsm,
    npsn: form.npsn,
    website: form.website,
    email: form.email,
    logo_kiri_url: localLogoKiri.value,
    logo_kanan_url: localLogoKanan.value,
}));

function handleLogoChange(event: Event, side: "kiri" | "kanan") {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const previewUrl = URL.createObjectURL(file);
    objectUrls.push(previewUrl);

    if (side === "kiri") {
        form.logo_kiri = file;
        form.remove_logo_kiri = false;
        localLogoKiri.value = previewUrl;
    } else {
        form.logo_kanan = file;
        form.remove_logo_kanan = false;
        localLogoKanan.value = previewUrl;
    }

    input.value = "";
}

function removeLogo(side: "kiri" | "kanan") {
    if (side === "kiri") {
        form.logo_kiri = null;
        form.remove_logo_kiri = true;
        localLogoKiri.value = null;
    } else {
        form.logo_kanan = null;
        form.remove_logo_kanan = true;
        localLogoKanan.value = null;
    }
}

function submitProfile() {
    form.post("/emis/profil", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.logo_kiri = null;
            form.logo_kanan = null;
            form.remove_logo_kiri = false;
            form.remove_logo_kanan = false;
            toast.success("Profil MIN 1 Ciamis & kop surat berhasil disimpan.");
        },
        onError: () => {
            toast.error("Periksa kembali data profil yang diisi.");
        },
    });
}

function confirmResetDefault() {
    isResetting.value = true;
    router.post(
        "/emis/profil/reset",
        {},
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const updated = page.props.profile as
                    | MadrasahProfile
                    | undefined;
                if (updated) {
                    form.nama_madrasah = updated.nama_madrasah ?? "";
                    form.tahun_pelajaran = updated.tahun_pelajaran ?? "";
                    form.nsm = updated.nsm ?? "";
                    form.npsn = updated.npsn ?? "";
                    form.kemenag_kab = updated.kemenag_kab ?? "";
                    form.alamat = updated.alamat ?? "";
                    form.tempat_surat = updated.tempat_surat ?? "Ciamis";
                    form.website = updated.website ?? "";
                    form.email = updated.email ?? "";
                    form.kepala_nama = updated.kepala_nama ?? "";
                    form.kepala_nip = updated.kepala_nip ?? "";
                    form.operator_nama = updated.operator_nama ?? "";
                    form.operator_hp = updated.operator_hp ?? "";
                    localLogoKiri.value = updated.logo_kiri_url ?? null;
                    localLogoKanan.value = updated.logo_kanan_url ?? null;
                }
                showResetDialog.value = false;
                toast.success("Profil dikembalikan ke default MIN 1 Ciamis.");
            },
            onFinish: () => {
                isResetting.value = false;
            },
        },
    );
}

onUnmounted(() => {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
});
</script>

<template>
    <Head title="Profil Madrasah & Kop Surat" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Profil Lembaga Madrasah & Pengaturan Kop Surat"
            description="Identitas MIN 1 Ciamis, pejabat kepala madrasah, dan logo kop surat yang tampil otomatis di seluruh dokumen cetak EMIS."
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="showResetDialog = true"
                >
                    <RotateCcw class="size-3.5" />
                    Reset Default MIN 1
                </button>
                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white shadow-sm transition-opacity hover:bg-emerald-700 disabled:opacity-60"
                    @click="submitProfile"
                >
                    <Save class="size-4" />
                    {{ form.processing ? "Menyimpan…" : "Simpan Profil" }}
                </button>
            </template>
        </PageHeader>

        <!-- Form Identitas Madrasah -->
        <form class="surface space-y-6 p-5" @submit.prevent="submitProfile">
            <div class="flex items-center gap-2 border-b border-border/60 pb-3">
                <Building2 class="size-4 text-emerald-600" />
                <h2 class="text-sm font-semibold">
                    Identitas Lembaga & Pejabat
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold">
                        Nama Madrasah <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.nama_madrasah"
                        type="text"
                        required
                        class="field font-semibold uppercase"
                    />
                    <p
                        v-if="form.errors.nama_madrasah"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.nama_madrasah }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Tahun Pelajaran Aktif
                        <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.tahun_pelajaran"
                        type="text"
                        required
                        class="field"
                        placeholder="2026/2027 - Ganjil"
                    />
                    <p
                        v-if="form.errors.tahun_pelajaran"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.tahun_pelajaran }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        NSM (12 Digit)
                    </label>
                    <input
                        v-model="form.nsm"
                        type="text"
                        class="field font-mono"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        NPSN (8 Digit)
                    </label>
                    <input
                        v-model="form.npsn"
                        type="text"
                        class="field font-mono"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Instansi Kemenag Kab/Kota
                    </label>
                    <input
                        v-model="form.kemenag_kab"
                        type="text"
                        class="field uppercase"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold">
                        Alamat Lengkap Madrasah
                    </label>
                    <input v-model="form.alamat" type="text" class="field" />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Tempat Tanda Tangan Surat
                    </label>
                    <input
                        v-model="form.tempat_surat"
                        type="text"
                        class="field"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Website Madrasah
                    </label>
                    <input v-model="form.website" type="text" class="field" />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Email Resmi Madrasah
                    </label>
                    <input v-model="form.email" type="email" class="field" />
                    <p
                        v-if="form.errors.email"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Nama Kepala Madrasah
                    </label>
                    <input
                        v-model="form.kepala_nama"
                        type="text"
                        class="field font-medium"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        NIP Kepala Madrasah
                    </label>
                    <input
                        v-model="form.kepala_nip"
                        type="text"
                        class="field font-mono"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        Nama Operator EMIS
                    </label>
                    <input
                        v-model="form.operator_nama"
                        type="text"
                        class="field"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold">
                        No. HP Operator EMIS
                    </label>
                    <input
                        v-model="form.operator_hp"
                        type="text"
                        class="field font-mono"
                    />
                </div>
            </div>

            <!-- Upload Logo Kiri & Kanan -->
            <div class="grid grid-cols-1 gap-4 pt-2 md:grid-cols-2">
                <!-- Logo Kiri -->
                <div
                    class="flex items-center gap-4 rounded-xl border border-border/60 bg-muted/30 p-4"
                >
                    <div
                        class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-white p-1"
                    >
                        <img
                            v-if="localLogoKiri"
                            :src="localLogoKiri"
                            alt="Logo Kiri"
                            class="h-full w-full object-contain"
                        />
                        <span
                            v-else
                            class="text-center text-[10px] font-bold text-muted-foreground"
                        >
                            LOGO 1<br />(KIRI)
                        </span>
                    </div>
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold">
                            Logo 1 / Logo Kiri (Kemenag RI)
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            PNG transparan atau JPG, maksimal 2 MB.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700"
                            >
                                <ImagePlus class="size-3.5" />
                                Unggah Logo 1
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="handleLogoChange($event, 'kiri')"
                                />
                            </label>
                            <button
                                v-if="localLogoKiri"
                                type="button"
                                class="chip gap-1 text-red-600"
                                @click="removeLogo('kiri')"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus
                            </button>
                        </div>
                        <p
                            v-if="form.errors.logo_kiri"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.logo_kiri }}
                        </p>
                    </div>
                </div>

                <!-- Logo Kanan -->
                <div
                    class="flex items-center gap-4 rounded-xl border border-border/60 bg-muted/30 p-4"
                >
                    <div
                        class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-white p-1"
                    >
                        <img
                            v-if="localLogoKanan"
                            :src="localLogoKanan"
                            alt="Logo Kanan"
                            class="h-full w-full object-contain"
                        />
                        <span
                            v-else
                            class="text-center text-[10px] font-bold text-muted-foreground"
                        >
                            LOGO 2<br />(KANAN)
                        </span>
                    </div>
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold">
                            Logo 2 / Logo Kanan (MIN 1 Ciamis)
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Opsional, tampil di sisi kanan kop surat resmi.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700"
                            >
                                <ImagePlus class="size-3.5" />
                                Unggah Logo 2
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="handleLogoChange($event, 'kanan')"
                                />
                            </label>
                            <button
                                v-if="localLogoKanan"
                                type="button"
                                class="chip gap-1 text-red-600"
                                @click="removeLogo('kanan')"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus
                            </button>
                        </div>
                        <p
                            v-if="form.errors.logo_kanan"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.logo_kanan }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Live Preview Kop Surat Resmi -->
            <div class="space-y-2 pt-2">
                <p class="text-xs font-semibold text-muted-foreground">
                    Pratinjau Kop Surat Resmi (Real-Time)
                </p>
                <div
                    class="overflow-x-auto rounded-xl border border-border bg-white p-6 shadow-xs"
                >
                    <div class="min-w-[600px]">
                        <OfficialKopSurat :profile="previewProfile" />
                    </div>
                </div>
            </div>
        </form>

        <!-- Pengaturan Keamanan Akun (Terintegrasi Fortify) -->
        <section
            class="surface flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center"
        >
            <div class="flex items-start gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600"
                >
                    <ShieldCheck class="size-5" />
                </span>
                <div>
                    <h3 class="text-sm font-semibold">
                        Keamanan Akun Operator & Administrator
                    </h3>
                    <p class="text-xs text-muted-foreground">
                        Perubahan nama akun, email, kata sandi, 2FA, dan Passkey
                        dikelola aman melalui modul Settings Laravel Fortify.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/settings/profile" class="chip">
                    Edit Profil Akun
                </Link>
                <Link href="/settings/password" class="chip">
                    Ubah Kata Sandi
                </Link>
            </div>
        </section>

        <!-- Dialog Konfirmasi Reset Default -->
        <Dialog v-model:open="showResetDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Reset Profil ke Default MIN 1 Ciamis?
                    </DialogTitle>
                    <DialogDescription>
                        Identitas lembaga, nama kepala madrasah, dan file logo
                        kop surat akan dikembalikan ke pengaturan awal MIN 1
                        Ciamis.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="chip"
                        @click="showResetDialog = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isResetting"
                        class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
                        @click="confirmResetDefault"
                    >
                        {{ isResetting ? "Mereset…" : "Ya, Reset Default" }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
