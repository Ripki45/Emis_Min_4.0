<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    ExternalLink,
    Image,
    Megaphone,
    Pencil,
    Plus,
    Save,
    Trash2,
} from "@lucide/vue";
import { ref } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type { PmbBannerItem, PmbSettingData } from "@/types/pmb";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "PMB Madrasah", href: "/pmb/admin/master-sekolah" },
            { title: "Tampilan Depan PMB", href: "/pmb/admin/tampilan-depan" },
        ],
    },
});

const props = defineProps<{
    setting: PmbSettingData;
    banners: PmbBannerItem[];
}>();

const activeTab = ref<"banners" | "konten" | "popup">("banners");

// Form Pengaturan Konten & Popup
const settingForm = useForm({
    tahun_pelajaran: props.setting.tahun_pelajaran ?? "2026/2027",
    is_open: props.setting.is_open ?? true,
    judul_hero: props.setting.judul_hero ?? "",
    subjudul_hero: props.setting.subjudul_hero ?? "",
    tata_cara: props.setting.tata_cara ?? "",
    persyaratan: props.setting.persyaratan ?? "",
    kontak_nama: props.setting.kontak_nama ?? "",
    kontak_wa: props.setting.kontak_wa ?? "",
    kontak_email: props.setting.kontak_email ?? "",
    kontak_alamat: props.setting.kontak_alamat ?? "",
    popup_aktif: props.setting.popup_aktif ?? false,
    popup_judul: props.setting.popup_judul ?? "",
    popup_isi: props.setting.popup_isi ?? "",
    popup_gambar: null as File | null,
    remove_popup_gambar: false,
});

const popupPreview = ref<string | null>(props.setting.popup_gambar_url ?? null);

function handlePopupImage(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    settingForm.popup_gambar = file;
    settingForm.remove_popup_gambar = false;
    popupPreview.value = URL.createObjectURL(file);
}

function submitSettings() {
    settingForm.post("/pmb/admin/tampilan-depan/settings", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            settingForm.popup_gambar = null;
            toast.success("Pengaturan tampilan depan berhasil disimpan.");
        },
        onError: () =>
            toast.error("Gagal menyimpan pengaturan tampilan depan."),
    });
}

// Modal CRUD Banner Slide Landscape
const showBannerModal = ref(false);
const editingBanner = ref<PmbBannerItem | null>(null);
const bannerPreview = ref<string | null>(null);

const bannerForm = useForm({
    judul: "",
    subjudul: "",
    gambar: null as File | null,
    link_url: "",
    urutan: 1,
    is_active: true,
});

function openCreateBanner() {
    editingBanner.value = null;
    bannerForm.reset();
    bannerForm.clearErrors();
    bannerForm.urutan = props.banners.length + 1;
    bannerForm.is_active = true;
    bannerPreview.value = null;
    showBannerModal.value = true;
}

function openEditBanner(b: PmbBannerItem) {
    editingBanner.value = b;
    bannerForm.clearErrors();
    bannerForm.judul = b.judul;
    bannerForm.subjudul = b.subjudul ?? "";
    bannerForm.gambar = null;
    bannerForm.link_url = b.link_url ?? "";
    bannerForm.urutan = b.urutan;
    bannerForm.is_active = b.is_active;
    bannerPreview.value = b.gambar_url;
    showBannerModal.value = true;
}

function handleBannerImage(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    bannerForm.gambar = file;
    bannerPreview.value = URL.createObjectURL(file);
}

function submitBanner() {
    const url = editingBanner.value
        ? `/pmb/admin/tampilan-depan/banners/${editingBanner.value.id}`
        : "/pmb/admin/tampilan-depan/banners";

    bannerForm.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showBannerModal.value = false;
            toast.success(
                editingBanner.value
                    ? "Banner berhasil diperbarui."
                    : "Banner baru berhasil ditambahkan.",
            );
        },
    });
}

function deleteBanner(b: PmbBannerItem) {
    if (!confirm(`Hapus banner "${b.judul}"?`)) return;
    router.delete(`/pmb/admin/tampilan-depan/banners/${b.id}`, {
        preserveScroll: true,
        onSuccess: () => toast.success("Banner berhasil dihapus."),
    });
}
</script>

<template>
    <Head title="CMS Tampilan Depan PMB Madrasah" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Tampilan Depan PMB Madrasah (PPMBM)"
            description="Kelola Banner Slide carousel landscape, Tata Cara Pendaftaran, Persyaratan, Kontak Pendaftaran, dan Popup Pengumuman."
        >
            <template #actions>
                <a
                    href="/pmb"
                    target="_blank"
                    class="chip gap-1.5 font-semibold"
                >
                    <ExternalLink class="size-3.5" />
                    Lihat Halaman Depan
                </a>
                <button
                    v-if="activeTab === 'banners'"
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-bold text-white hover:bg-emerald-700"
                    @click="openCreateBanner"
                >
                    <Plus class="size-4" />
                    Tambah Banner Slide
                </button>
            </template>
        </PageHeader>

        <!-- Navigasi Tab -->
        <div class="surface flex flex-wrap gap-2 p-2">
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold"
                :class="
                    activeTab === 'banners'
                        ? 'bg-emerald-600 text-white'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="activeTab = 'banners'"
            >
                <Image class="size-4" />
                Banner Slide ({{ banners.length }})
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold"
                :class="
                    activeTab === 'konten'
                        ? 'bg-emerald-600 text-white'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="activeTab = 'konten'"
            >
                Tata Cara, Persyaratan &amp; Kontak
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold"
                :class="
                    activeTab === 'popup'
                        ? 'bg-emerald-600 text-white'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="activeTab = 'popup'"
            >
                <Megaphone class="size-4" />
                Popup Pengumuman
            </button>
        </div>

        <!-- TAB 1: BANNER SLIDE CAROUSEL -->
        <section v-if="activeTab === 'banners'" class="space-y-4">
            <div
                v-if="banners.length === 0"
                class="surface flex flex-col items-center justify-center gap-2 py-14 text-center"
            >
                <Image class="size-8 text-muted-foreground" />
                <p class="text-sm font-semibold">Belum ada banner slide</p>
                <p class="text-xs text-muted-foreground">
                    Unggah gambar landscape (rekomendasi 16:6 atau 1600×600 px)
                    agar tampil sebagai carousel di halaman depan PMB.
                </p>
                <button
                    type="button"
                    class="mt-2 inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white"
                    @click="openCreateBanner"
                >
                    <Plus class="size-4" />
                    Tambah Banner Pertama
                </button>
            </div>

            <div
                v-else
                class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="b in banners"
                    :key="b.id"
                    class="surface flex flex-col overflow-hidden"
                >
                    <div class="relative aspect-[16/7] w-full bg-muted">
                        <img
                            v-if="b.gambar_url"
                            :src="b.gambar_url"
                            :alt="b.judul"
                            class="h-full w-full object-cover"
                        />
                        <span
                            class="absolute top-2 left-2 rounded-md bg-black/70 px-2 py-0.5 font-mono text-[10px] font-bold text-white"
                        >
                            Urutan #{{ b.urutan }}
                        </span>
                        <span
                            class="absolute top-2 right-2 rounded-full px-2 py-0.5 text-[10px] font-bold"
                            :class="
                                b.is_active
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-slate-600 text-white'
                            "
                        >
                            {{ b.is_active ? "Aktif" : "Nonaktif" }}
                        </span>
                    </div>
                    <div
                        class="flex flex-1 flex-col justify-between p-4 text-xs"
                    >
                        <div>
                            <h3 class="font-bold">{{ b.judul }}</h3>
                            <p class="mt-0.5 text-muted-foreground">
                                {{ b.subjudul || "-" }}
                            </p>
                        </div>
                        <div
                            class="mt-3 flex justify-end gap-1.5 border-t border-border/60 pt-3"
                        >
                            <button
                                type="button"
                                class="chip gap-1 text-emerald-600"
                                @click="openEditBanner(b)"
                            >
                                <Pencil class="size-3.5" />
                                Edit
                            </button>
                            <button
                                type="button"
                                class="chip gap-1 text-red-600"
                                @click="deleteBanner(b)"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: TATA CARA, PERSYARATAN & KONTAK -->
        <form
            v-else-if="activeTab === 'konten'"
            class="surface space-y-5 p-6 text-xs"
            @submit.prevent="submitSettings"
        >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1.5 block font-semibold">
                        Tahun Pelajaran PMB *
                    </label>
                    <input
                        v-model="settingForm.tahun_pelajaran"
                        type="text"
                        class="field font-semibold"
                        placeholder="2026/2027"
                        required
                    />
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1.5 block font-semibold">
                        Judul Utama (Hero) *
                    </label>
                    <input
                        v-model="settingForm.judul_hero"
                        type="text"
                        class="field"
                        required
                    />
                </div>
                <div class="md:col-span-3">
                    <label class="mb-1.5 block font-semibold">
                        Subjudul / Deskripsi Singkat
                    </label>
                    <textarea
                        v-model="settingForm.subjudul_hero"
                        rows="2"
                        class="field"
                    />
                </div>
                <div class="md:col-span-3">
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input
                            v-model="settingForm.is_open"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                        />
                        Buka Pendaftaran PMB Online (jika dimatikan, formulir
                        daftar mandiri akan ditutup)
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block font-semibold">
                        Tata Cara Pendaftaran (1 baris = 1 langkah)
                    </label>
                    <textarea
                        v-model="settingForm.tata_cara"
                        rows="7"
                        class="field leading-relaxed"
                    />
                </div>
                <div>
                    <label class="mb-1.5 block font-semibold">
                        Persyaratan Pendaftaran (1 baris = 1 poin)
                    </label>
                    <textarea
                        v-model="settingForm.persyaratan"
                        rows="7"
                        class="field leading-relaxed"
                    />
                </div>
            </div>

            <div class="border-t border-border/60 pt-4">
                <h3 class="mb-3 text-sm font-bold">Kontak Pendaftaran</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Panitia / Narahubung
                        </label>
                        <input
                            v-model="settingForm.kontak_nama"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. WhatsApp Panitia
                        </label>
                        <input
                            v-model="settingForm.kontak_wa"
                            type="text"
                            placeholder="0812xxxxxxxx"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Email Panitia
                        </label>
                        <input
                            v-model="settingForm.kontak_email"
                            type="email"
                            class="field"
                        />
                    </div>
                    <div class="md:col-span-3">
                        <label class="mb-1.5 block font-semibold">
                            Alamat Sekretariat Pendaftaran
                        </label>
                        <input
                            v-model="settingForm.kontak_alamat"
                            type="text"
                            class="field"
                        />
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="settingForm.processing"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-5 font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                >
                    <Save class="size-4" />
                    {{
                        settingForm.processing
                            ? "Menyimpan…"
                            : "Simpan Konten Tampilan Depan"
                    }}
                </button>
            </div>
        </form>

        <!-- TAB 3: POPUP PENGUMUMAN -->
        <form
            v-else
            class="surface space-y-4 p-6 text-xs"
            @submit.prevent="submitSettings"
        >
            <label class="inline-flex items-center gap-2 text-sm font-bold">
                <input
                    v-model="settingForm.popup_aktif"
                    type="checkbox"
                    class="size-4 accent-emerald-600"
                />
                Aktifkan Popup Pengumuman saat pengunjung membuka halaman depan
                PMB
            </label>

            <div>
                <label class="mb-1.5 block font-semibold">
                    Judul Popup Pengumuman
                </label>
                <input
                    v-model="settingForm.popup_judul"
                    type="text"
                    class="field"
                    placeholder="Contoh: Jadwal Daftar Ulang Gelombang 1"
                />
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">
                    Isi Pengumuman
                </label>
                <textarea
                    v-model="settingForm.popup_isi"
                    rows="5"
                    class="field"
                />
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">
                    Gambar Brosur / Pamflet Popup (Opsional)
                </label>
                <input
                    type="file"
                    accept="image/*"
                    class="field py-1.5"
                    @change="handlePopupImage"
                />
                <div v-if="popupPreview" class="mt-3 flex items-start gap-3">
                    <img
                        :src="popupPreview"
                        alt="Preview Popup"
                        class="max-h-44 rounded-lg border border-border object-contain"
                    />
                    <button
                        type="button"
                        class="chip text-red-600"
                        @click="
                            settingForm.popup_gambar = null;
                            settingForm.remove_popup_gambar = true;
                            popupPreview = null;
                        "
                    >
                        Hapus Gambar
                    </button>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="settingForm.processing"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-5 font-bold text-white hover:bg-emerald-700"
                >
                    <Save class="size-4" />
                    Simpan Pengaturan Popup
                </button>
            </div>
        </form>

        <!-- MODAL TAMBAH / EDIT BANNER -->
        <Dialog v-model:open="showBannerModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingBanner
                                ? "Edit Banner Slide"
                                : "Tambah Banner Slide Landscape"
                        }}
                    </DialogTitle>
                </DialogHeader>

                <form class="space-y-3 text-xs" @submit.prevent="submitBanner">
                    <div>
                        <label class="mb-1 block font-semibold">
                            Judul Banner *
                        </label>
                        <input
                            v-model="bannerForm.judul"
                            type="text"
                            class="field"
                            required
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Subjudul / Keterangan Singkat
                        </label>
                        <input
                            v-model="bannerForm.subjudul"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Gambar Landscape (JPG/PNG/WEBP, maks 4 MB)
                            {{ editingBanner ? "(opsional)" : "*" }}
                        </label>
                        <input
                            type="file"
                            accept="image/*"
                            class="field py-1.5"
                            :required="!editingBanner"
                            @change="handleBannerImage"
                        />
                        <img
                            v-if="bannerPreview"
                            :src="bannerPreview"
                            alt="Preview Banner"
                            class="mt-2 aspect-[16/7] w-full rounded-lg border border-border object-cover"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Link Tombol (Opsional)
                            </label>
                            <input
                                v-model="bannerForm.link_url"
                                type="text"
                                placeholder="/pmb/daftar"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                Urutan Slide
                            </label>
                            <input
                                v-model.number="bannerForm.urutan"
                                type="number"
                                min="1"
                                class="field"
                            />
                        </div>
                    </div>
                    <label class="flex items-center gap-2 font-semibold">
                        <input
                            v-model="bannerForm.is_active"
                            type="checkbox"
                            class="size-4 accent-emerald-600"
                        />
                        Tampilkan di halaman depan
                    </label>

                    <DialogFooter class="gap-2 pt-2">
                        <button
                            type="button"
                            class="chip"
                            @click="showBannerModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="bannerForm.processing"
                            class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700"
                        >
                            Simpan Banner
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
