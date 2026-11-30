<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
    ArrowRight,
    Award,
    Building2,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    ExternalLink,
    GraduationCap,
    Info,
    LogIn,
    Mail,
    MapPin,
    Megaphone,
    Menu,
    Phone,
    Search,
    ShieldCheck,
    UserPlus,
    X,
} from "@lucide/vue";
import { computed, onMounted, onUnmounted, ref } from "vue";
import NisnLookupCard from "@/components/emis/NisnLookupCard.vue";
import PublicLayout from "@/layouts/PublicLayout.vue";
import { hasHtmlTags, sanitizeRichHtml } from "@/lib/html";
import type { MadrasahProfileData, PublicStudentSummary } from "@/types/emis";
import type {
    PmbBannerItem,
    PmbRegistrationTypeItem,
    PmbSettingData,
} from "@/types/pmb";

defineOptions({
    layout: PublicLayout,
});

type SchoolOption = {
    id: number;
    nama_sekolah: string;
    jenjang: string;
    npsn: string | null;
};

const props = withDefaults(
    defineProps<{
        profile: MadrasahProfileData;
        setting: PmbSettingData;
        banners: PmbBannerItem[];
        schools?: SchoolOption[];
        registrationTypes?: PmbRegistrationTypeItem[];
        stats: {
            total_pendaftar: number;
            sekolah_mitra: number;
        };
        searchedNisn?: string;
        student?: PublicStudentSummary | null;
        errorMessage?: string | null;
    }>(),
    {
        schools: () => [],
        registrationTypes: () => [],
        searchedNisn: "",
        student: null,
        errorMessage: null,
    },
);

const mobileMenuOpen = ref(false);
const currentSlide = ref(0);
const showPopup = ref(Boolean(props.setting.popup_aktif));
const openAccordion = ref<"tatacara" | "syarat" | "all">("all");
let slideTimer: ReturnType<typeof setInterval> | undefined;

function nextSlide() {
    if (props.banners.length <= 1) return;
    currentSlide.value = (currentSlide.value + 1) % props.banners.length;
}

function prevSlide() {
    if (props.banners.length <= 1) return;
    currentSlide.value =
        (currentSlide.value - 1 + props.banners.length) % props.banners.length;
}

function toggleAccordion(section: "tatacara" | "syarat") {
    if (openAccordion.value === "all") {
        openAccordion.value = section === "tatacara" ? "syarat" : "tatacara";
        return;
    }
    openAccordion.value = openAccordion.value === section ? "all" : section;
}

const isTataCaraOpen = computed(
    () => openAccordion.value === "all" || openAccordion.value === "tatacara",
);
const isSyaratOpen = computed(
    () => openAccordion.value === "all" || openAccordion.value === "syarat",
);

const tataCaraIsHtml = computed(() => hasHtmlTags(props.setting.tata_cara));
const tataCaraHtml = computed(() => sanitizeRichHtml(props.setting.tata_cara));
const tataCaraLines = computed(() =>
    (props.setting.tata_cara ?? "")
        .split("\n")
        .map((line) => line.replace(/^\d+[.)]\s*/, "").trim())
        .filter(Boolean),
);

const persyaratanIsHtml = computed(() =>
    hasHtmlTags(props.setting.persyaratan),
);
const persyaratanHtml = computed(() =>
    sanitizeRichHtml(props.setting.persyaratan),
);
const persyaratanLines = computed(() =>
    (props.setting.persyaratan ?? "")
        .split("\n")
        .map((line) => line.replace(/^[-•*]\s*/, "").trim())
        .filter(Boolean),
);

const popupIsHtml = computed(() => hasHtmlTags(props.setting.popup_isi));
const popupHtml = computed(() => sanitizeRichHtml(props.setting.popup_isi));

const waLink = computed(() => {
    const digits = (props.setting.kontak_wa ?? "").replace(/\D/g, "");
    if (!digits) return null;
    const normalized = digits.startsWith("0") ? `62${digits.slice(1)}` : digits;
    return `https://wa.me/${normalized}`;
});

// Formulir Pendaftaran Langsung (Sinkron dengan /pmb/daftar)
const form = useForm({
    pmb_registration_type_id: props.registrationTypes[0]?.id ?? "",
    master_school_id: "" as number | "",
    asal_sekolah: "",
    nama: "",
    nik: "",
    nisn: "",
    jk: "L",
    tempat_lahir: "",
    tgl_lahir: "",
    tingkat_tujuan: "1",
    ayah_nama: "",
    ibu_nama: "",
    ortu_hp: "",
    alamat_jalan: "",
    desa: "Maparah",
    kecamatan: "Panjalu",
});

const isManualSchool = computed(() => form.master_school_id === "");

function submitQuickRegister() {
    form.post("/pmb/daftar", {
        preserveScroll: true,
    });
}

onMounted(() => {
    if (props.banners.length > 1) {
        slideTimer = setInterval(nextSlide, 5500);
    }
});

onUnmounted(() => {
    if (slideTimer) clearInterval(slideTimer);
});
</script>

<template>
    <Head :title="`PMB Madrasah — ${profile.nama_madrasah}`" />

    <div class="min-h-screen overflow-x-hidden bg-slate-50 text-slate-800">
        <!-- Navbar Responsif -->
        <header
            class="sticky top-0 z-30 border-b border-emerald-900/10 bg-white/95 backdrop-blur"
        >
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3"
            >
                <Link
                    href="/"
                    class="flex min-w-0 items-center gap-2.5"
                    @click="mobileMenuOpen = false"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-emerald-50 p-1 ring-1 ring-emerald-700/15"
                    >
                        <img
                            :src="
                                profile.logo_kiri_url ||
                                '/images/logo-kemenag.png'
                            "
                            alt="Logo Kemenag"
                            class="h-full w-full object-contain"
                        />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="truncate text-xs font-extrabold text-emerald-900 uppercase sm:text-sm"
                        >
                            {{ profile.nama_madrasah }}
                        </p>
                        <p class="truncate text-[11px] text-slate-500">
                            PMB Online · T.P. {{ setting.tahun_pelajaran }}
                        </p>
                    </div>
                </Link>

                <!-- Desktop Navigation -->
                <nav
                    class="hidden items-center gap-1.5 text-xs font-semibold lg:flex"
                >
                    <a
                        href="#beranda"
                        class="rounded-lg px-2.5 py-2 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800"
                    >
                        Beranda
                    </a>
                    <a
                        href="#panduan-pmb"
                        class="rounded-lg px-2.5 py-2 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800"
                    >
                        Tata Cara &amp; Syarat
                    </a>
                    <a
                        href="#formulir-daftar"
                        class="rounded-lg px-2.5 py-2 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800"
                    >
                        Registrasi
                    </a>
                    <a
                        href="#cek-nisn"
                        class="rounded-lg px-2.5 py-2 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800"
                    >
                        Cek NISN
                    </a>

                    <div class="mx-1 h-5 w-px bg-slate-200" />

                    <Link
                        href="/pmb/orang-tua/login"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800 hover:bg-emerald-100"
                    >
                        <LogIn class="size-3.5" />
                        Orang Tua
                    </Link>
                    <Link
                        href="/pmb/sekolah/login"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-blue-800 hover:bg-blue-100"
                    >
                        <Building2 class="size-3.5" />
                        Sekolah Asal
                    </Link>
                    <Link
                        href="/login"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-white hover:bg-slate-800"
                    >
                        <ShieldCheck class="size-3.5" />
                        Admin
                    </Link>
                </nav>

                <!-- Mobile Quick Action + Hamburger -->
                <div class="flex shrink-0 items-center gap-2 lg:hidden">
                    <a
                        v-if="setting.is_open"
                        href="#formulir-daftar"
                        class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white shadow-xs hover:bg-emerald-700"
                    >
                        Daftar
                    </a>
                    <button
                        type="button"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="Toggle Menu Navigasi"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="size-5" />
                        <Menu v-else class="size-5" />
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Drawer -->
            <div
                v-if="mobileMenuOpen"
                class="border-t border-slate-200 bg-white px-4 py-4 shadow-lg lg:hidden"
            >
                <div class="flex flex-col gap-1.5 text-sm font-semibold">
                    <a
                        href="#beranda"
                        class="rounded-lg px-3 py-2.5 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                        @click="mobileMenuOpen = false"
                    >
                        Beranda PMB
                    </a>
                    <a
                        href="#panduan-pmb"
                        class="rounded-lg px-3 py-2.5 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                        @click="mobileMenuOpen = false"
                    >
                        Tata Cara &amp; Persyaratan
                    </a>
                    <a
                        href="#formulir-daftar"
                        class="rounded-lg px-3 py-2.5 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                        @click="mobileMenuOpen = false"
                    >
                        Formulir Registrasi Murid Baru
                    </a>
                    <a
                        href="#cek-nisn"
                        class="flex items-center gap-2 rounded-lg px-3 py-2.5 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                        @click="mobileMenuOpen = false"
                    >
                        <Search class="size-4 text-emerald-700" />
                        Cek NISN &amp; RDM Siswa
                    </a>
                    <a
                        href="#kontak-panitia"
                        class="rounded-lg px-3 py-2.5 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800"
                        @click="mobileMenuOpen = false"
                    >
                        Kontak Panitia
                    </a>

                    <div
                        class="mt-2 grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 sm:grid-cols-3"
                    >
                        <Link
                            href="/pmb/orang-tua/login"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-bold text-emerald-800"
                            @click="mobileMenuOpen = false"
                        >
                            <LogIn class="size-4" />
                            Login Orang Tua
                        </Link>
                        <Link
                            href="/pmb/sekolah/login"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-blue-800"
                            @click="mobileMenuOpen = false"
                        >
                            <Building2 class="size-4" />
                            Login Sekolah Asal
                        </Link>
                        <Link
                            href="/login"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-slate-900 px-3 text-xs font-bold text-white"
                            @click="mobileMenuOpen = false"
                        >
                            <ShieldCheck class="size-4" />
                            Admin / Operator
                        </Link>
                    </div>
                </div>
            </div>
        </header>

        <!-- HERO BANNER 2 KOLOM (Responsif Desktop & Mobile Tanpa Tumpang Tindih) -->
        <section
            id="beranda"
            class="relative overflow-hidden bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950 text-white"
        >
            <!-- Dekorasi halus non-overlapping -->
            <div
                class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-emerald-500/15 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -bottom-24 -left-24 size-72 rounded-full bg-teal-400/10 blur-3xl"
            />

            <div
                class="relative mx-auto grid max-w-6xl grid-cols-1 items-center gap-6 px-4 py-8 md:py-12 lg:grid-cols-12 lg:gap-8"
            >
                <!-- Kolom Kiri Hero: Judul, Highlight Keunggulan, CTA -->
                <div class="min-w-0 space-y-5 lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-bold shadow-xs"
                            :class="
                                setting.is_open
                                    ? 'bg-emerald-500 text-white'
                                    : 'bg-amber-400 text-slate-950'
                            "
                        >
                            {{
                                setting.is_open
                                    ? `Pendaftaran Dibuka · T.P. ${setting.tahun_pelajaran}`
                                    : `Pendaftaran Ditutup · T.P. ${setting.tahun_pelajaran}`
                            }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-semibold text-emerald-100"
                        >
                            *PMB {{ profile.nama_madrasah }}
                        </span>
                    </div>

                    <div class="space-y-2">
                        <p
                            class="text-xs font-bold tracking-wider text-emerald-300 uppercase"
                        >
                            PENERIMAAN MURID BARU MADRASAH (PMBM)
                        </p>
                        <h1
                            class="text-2xl leading-tight font-extrabold sm:text-3xl lg:text-4xl"
                        >
                            {{ setting.judul_hero }}
                        </h1>
                        <p
                            class="max-w-2xl text-xs leading-relaxed text-emerald-100 sm:text-sm"
                        >
                            {{ setting.subjudul_hero }}
                        </p>
                    </div>

                    <!-- 4 Poin Highlight ala PPDB (2x2 di HP, 4 kolom di tablet/desktop) -->
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div
                            class="flex items-center gap-2.5 rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-xs"
                        >
                            <GraduationCap
                                class="size-5 shrink-0 text-emerald-300"
                            />
                            <div class="min-w-0 text-[11px] leading-tight">
                                <p class="font-bold">Guru</p>
                                <p class="text-emerald-100/80">Berkompeten</p>
                            </div>
                        </div>
                        <div
                            class="flex items-center gap-2.5 rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-xs"
                        >
                            <Award class="size-5 shrink-0 text-emerald-300" />
                            <div class="min-w-0 text-[11px] leading-tight">
                                <p class="font-bold">Pelayanan</p>
                                <p class="text-emerald-100/80">Optimal</p>
                            </div>
                        </div>
                        <div
                            class="flex items-center gap-2.5 rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-xs"
                        >
                            <Building2
                                class="size-5 shrink-0 text-emerald-300"
                            />
                            <div class="min-w-0 text-[11px] leading-tight">
                                <p class="font-bold">Fasilitas</p>
                                <p class="text-emerald-100/80">Lengkap</p>
                            </div>
                        </div>
                        <a
                            :href="waLink || '#kontak-panitia'"
                            :target="waLink ? '_blank' : undefined"
                            class="flex items-center gap-2.5 rounded-xl border border-emerald-400/35 bg-emerald-500/20 p-3 transition hover:bg-emerald-500/30"
                        >
                            <Phone class="size-5 shrink-0 text-emerald-300" />
                            <div class="min-w-0 text-[11px] leading-tight">
                                <p class="font-bold">Info Daftar</p>
                                <p class="truncate text-emerald-100">
                                    {{ setting.kontak_wa || "Hubungi Panitia" }}
                                </p>
                            </div>
                        </a>
                    </div>

                    <!-- CTA Utama -->
                    <div class="flex flex-col gap-2.5 pt-1 sm:flex-row sm:flex-wrap">
                        <a
                            v-if="setting.is_open"
                            href="#formulir-daftar"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-emerald-400"
                        >
                            <UserPlus class="size-4" />
                            Daftar Sekarang
                            <ArrowRight class="size-4" />
                        </a>
                        <Link
                            href="/pmb/orang-tua/login"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/20"
                        >
                            <LogIn class="size-4" />
                            Portal Orang Tua
                        </Link>
                        <a
                            href="#cek-nisn"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-black/20 px-4 py-3 text-sm font-semibold text-emerald-100 transition hover:bg-black/30"
                        >
                            <Search class="size-4" />
                            Cek NISN
                        </a>
                    </div>
                </div>

                <!-- Kolom Kanan Hero: Carousel Banner / Kartu Identitas Madrasah -->
                <div class="min-w-0 lg:col-span-5">
                    <div
                        v-if="banners.length > 0"
                        class="relative overflow-hidden rounded-2xl border border-white/20 bg-emerald-950 shadow-2xl"
                    >
                        <div class="relative aspect-[16/10] w-full">
                            <img
                                v-if="banners[currentSlide]?.gambar_url"
                                :src="banners[currentSlide].gambar_url!"
                                :alt="banners[currentSlide].judul"
                                class="h-full w-full object-cover"
                            />
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"
                            />
                            <div
                                class="absolute right-0 bottom-0 left-0 p-4 sm:p-5"
                            >
                                <h2 class="text-sm font-bold sm:text-base">
                                    {{ banners[currentSlide].judul }}
                                </h2>
                                <p
                                    v-if="banners[currentSlide].subjudul"
                                    class="mt-1 line-clamp-2 text-xs text-emerald-100"
                                >
                                    {{ banners[currentSlide].subjudul }}
                                </p>
                            </div>
                        </div>

                        <template v-if="banners.length > 1">
                            <button
                                type="button"
                                class="absolute top-1/2 left-2.5 -translate-y-1/2 rounded-full bg-black/55 p-1.5 text-white hover:bg-black/80"
                                aria-label="Banner sebelumnya"
                                @click="prevSlide"
                            >
                                <ChevronLeft class="size-4" />
                            </button>
                            <button
                                type="button"
                                class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-full bg-black/55 p-1.5 text-white hover:bg-black/80"
                                aria-label="Banner berikutnya"
                                @click="nextSlide"
                            >
                                <ChevronRight class="size-4" />
                            </button>
                        </template>
                    </div>

                    <div
                        v-else
                        class="rounded-2xl border border-white/20 bg-white/10 p-6 text-center shadow-2xl backdrop-blur-md"
                    >
                        <div
                            class="mx-auto flex size-24 items-center justify-center rounded-2xl bg-white p-3 shadow-md"
                        >
                            <img
                                :src="
                                    profile.logo_kiri_url ||
                                    '/images/logo-kemenag.png'
                                "
                                alt="Logo Madrasah"
                                class="h-full w-full object-contain"
                            />
                        </div>
                        <h2 class="mt-4 text-base font-extrabold uppercase">
                            {{ profile.nama_madrasah }}
                        </h2>
                        <p class="mt-1 text-xs text-emerald-100">
                            {{ profile.kemenag_kab || "Kementerian Agama RI" }}
                        </p>
                        <div class="mt-4 grid grid-cols-2 gap-3 text-left">
                            <div
                                class="rounded-xl border border-white/15 bg-black/20 p-3"
                            >
                                <p class="text-[11px] text-emerald-200">
                                    Total Pendaftar
                                </p>
                                <p class="mt-0.5 text-xl font-extrabold tabular">
                                    {{ stats.total_pendaftar }}
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-white/15 bg-black/20 p-3"
                            >
                                <p class="text-[11px] text-emerald-200">
                                    Sekolah Mitra
                                </p>
                                <p class="mt-0.5 text-xl font-extrabold tabular">
                                    {{ stats.sekolah_mitra }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KONTEN UTAMA 2 KOLOM ala MAN 5 CIAMIS: KIRI PANDUAN/SYARAT, KANAN FORMULIR PENDAFTARAN -->
        <main class="mx-auto max-w-6xl space-y-8 px-4 py-8 md:py-10">
            <div
                id="panduan-pmb"
                class="scroll-mt-20 grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8"
            >
                <!-- Kolom Kiri: Tata Cara, Persyaratan, Link Portal & Statistik -->
                <div class="min-w-0 space-y-4 lg:col-span-5">
                    <!-- Accordion / Card 1: Tata Cara Pendaftaran -->
                    <section
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs"
                    >
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-3 bg-emerald-800 px-5 py-3.5 text-left text-white transition hover:bg-emerald-900"
                            @click="toggleAccordion('tatacara')"
                        >
                            <span class="flex items-center gap-2 text-sm font-bold">
                                <ClipboardList class="size-4 shrink-0" />
                                Tata Cara Pendaftaran
                            </span>
                            <ChevronDown
                                class="size-4 shrink-0 transition-transform"
                                :class="{ 'rotate-180': isTataCaraOpen }"
                            />
                        </button>

                        <div v-show="isTataCaraOpen" class="p-5 text-xs sm:text-sm">
                            <div
                                v-if="tataCaraIsHtml"
                                class="rich-pmb text-slate-600"
                                v-html="tataCaraHtml"
                            />
                            <div v-else class="space-y-3">
                                <div
                                    v-for="(line, idx) in tataCaraLines"
                                    :key="`tc-${idx}`"
                                    class="flex items-start gap-3"
                                >
                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-extrabold text-emerald-800"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <p class="leading-relaxed text-slate-600">
                                        {{ line }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Accordion / Card 2: Persyaratan Pendaftaran -->
                    <section
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs"
                    >
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-3 bg-teal-800 px-5 py-3.5 text-left text-white transition hover:bg-teal-900"
                            @click="toggleAccordion('syarat')"
                        >
                            <span class="flex items-center gap-2 text-sm font-bold">
                                <CheckCircle2 class="size-4 shrink-0" />
                                Persyaratan Pendaftaran &amp; Daftar Ulang
                            </span>
                            <ChevronDown
                                class="size-4 shrink-0 transition-transform"
                                :class="{ 'rotate-180': isSyaratOpen }"
                            />
                        </button>

                        <div
                            v-show="isSyaratOpen"
                            class="p-5 text-xs text-slate-600 sm:text-sm"
                        >
                            <div
                                v-if="persyaratanIsHtml"
                                class="rich-pmb text-slate-600"
                                v-html="persyaratanHtml"
                            />
                            <ul v-else class="space-y-2.5">
                                <li
                                    v-for="(line, idx) in persyaratanLines"
                                    :key="`sy-${idx}`"
                                    class="flex items-start gap-2.5"
                                >
                                    <CheckCircle2
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600"
                                    />
                                    <span class="leading-relaxed">{{
                                        line
                                    }}</span>
                                </li>
                            </ul>
                        </div>
                    </section>

                    <!-- Card Akses Cepat & Kontak Panitia -->
                    <section
                        id="kontak-panitia"
                        class="scroll-mt-20 space-y-4 rounded-2xl border border-emerald-200 bg-emerald-50/75 p-5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-emerald-900">
                                <Phone class="size-4 shrink-0" />
                                <h2 class="text-sm font-bold">
                                    Informasi &amp; Layanan Bantuan
                                </h2>
                            </div>
                            <span
                                class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 ring-1 ring-emerald-200"
                            >
                                {{ stats.total_pendaftar }} Pendaftar
                            </span>
                        </div>

                        <div class="space-y-1 text-xs text-slate-700">
                            <p class="font-bold text-slate-900">
                                {{
                                    setting.kontak_nama ||
                                    "Panitia PMB Madrasah"
                                }}
                            </p>
                            <p class="leading-relaxed text-slate-600">
                                {{ setting.kontak_alamat || profile.alamat }}
                            </p>
                            <p
                                v-if="setting.kontak_email"
                                class="text-slate-600"
                            >
                                Email: {{ setting.kontak_email }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <a
                                v-if="waLink"
                                :href="waLink"
                                target="_blank"
                                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700"
                            >
                                <Phone class="size-3.5 shrink-0" />
                                WhatsApp Panitia
                            </a>
                            <Link
                                href="/pmb/daftar"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100"
                            >
                                Formulir Layar Penuh
                                <ExternalLink class="size-3.5 shrink-0" />
                            </Link>
                        </div>
                    </section>
                </div>

                <!-- Kolom Kanan: Formulir Registrasi Calon Murid Baru Langsung di Halaman Depan -->
                <section
                    id="formulir-daftar"
                    class="min-w-0 scroll-mt-20 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-7"
                >
                    <div
                        class="bg-gradient-to-r from-emerald-800 to-teal-800 px-5 py-4 text-white sm:px-6"
                    >
                        <h2 class="text-base font-extrabold uppercase sm:text-lg">
                            Registrasi Calon Murid Baru
                        </h2>
                        <p class="mt-0.5 text-xs text-emerald-100">
                            {{ profile.nama_madrasah }} · Tahun Pelajaran
                            {{ setting.tahun_pelajaran }}
                        </p>
                    </div>

                    <div
                        v-if="!setting.is_open"
                        class="space-y-3 p-6 text-center text-sm"
                    >
                        <p class="font-bold text-amber-700">
                            Pendaftaran online PMB saat ini sedang ditutup.
                        </p>
                        <p class="text-xs text-slate-600">
                            Silakan hubungi panitia madrasah jika membutuhkan
                            informasi jadwal gelombang berikutnya atau mutasi
                            masuk.
                        </p>
                        <Link
                            href="/pmb/orang-tua/login"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700"
                        >
                            <LogIn class="size-4" />
                            Login Portal Orang Tua
                        </Link>
                    </div>

                    <form
                        v-else
                        class="space-y-4 p-4 text-xs sm:p-6"
                        @submit.prevent="submitQuickRegister"
                    >
                        <div
                            class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/90 p-3.5 text-emerald-950"
                        >
                            <Info
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <p class="leading-relaxed">
                                Setelah klik <strong>Daftar Sekarang</strong>,
                                sistem otomatis membuatkan
                                <strong>Nomor Pendaftaran</strong> &amp; akun
                                Orang Tua (password awal memakai
                                <strong>NISN 10 digit</strong> atau otomatis
                                <strong>Tanggal Lahir DDMMYYYY</strong>), lalu
                                langsung masuk untuk melengkapi berkas.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block font-semibold">
                                    Jenis Pendaftaran *
                                </label>
                                <select
                                    v-model="form.pmb_registration_type_id"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold"
                                    required
                                >
                                    <option
                                        v-for="t in registrationTypes"
                                        :key="t.id"
                                        :value="t.id"
                                    >
                                        {{ t.nama }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold">
                                    Mendaftar ke Kelas *
                                </label>
                                <select
                                    v-model="form.tingkat_tujuan"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold"
                                >
                                    <option value="1">Kelas 1 MI</option>
                                    <option value="2">
                                        Kelas 2 MI (Pindahan)
                                    </option>
                                    <option value="3">
                                        Kelas 3 MI (Pindahan)
                                    </option>
                                    <option value="4">
                                        Kelas 4 MI (Pindahan)
                                    </option>
                                    <option value="5">
                                        Kelas 5 MI (Pindahan)
                                    </option>
                                    <option value="6">
                                        Kelas 6 MI (Pindahan)
                                    </option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1 block font-semibold">
                                    Nama Lengkap Calon Siswa (sesuai Akta/KK) *
                                </label>
                                <input
                                    v-model="form.nama"
                                    type="text"
                                    placeholder="CONTOH: AHMAD FAUZAN"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 font-bold uppercase"
                                    required
                                />
                                <p
                                    v-if="form.errors.nama"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.nama }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    NIK Calon Siswa (16 Digit) *
                                </label>
                                <input
                                    v-model="form.nik"
                                    type="text"
                                    maxlength="16"
                                    inputmode="numeric"
                                    placeholder="Lihat pada Kartu Keluarga"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                                    required
                                />
                                <p
                                    v-if="form.errors.nik"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.nik }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    NISN 10 Digit (Kosongkan jika belum punya)
                                </label>
                                <input
                                    v-model="form.nisn"
                                    type="text"
                                    maxlength="10"
                                    inputmode="numeric"
                                    placeholder="Opsional 10 digit"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                                />
                                <p
                                    v-if="form.errors.nisn"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.nisn }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    Tempat Lahir *
                                </label>
                                <input
                                    v-model="form.tempat_lahir"
                                    type="text"
                                    placeholder="Contoh: Ciamis"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                    required
                                />
                                <p
                                    v-if="form.errors.tempat_lahir"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.tempat_lahir }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold">
                                    Tanggal Lahir *
                                </label>
                                <input
                                    v-model="form.tgl_lahir"
                                    type="date"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                    required
                                />
                                <p
                                    v-if="form.errors.tgl_lahir"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.tgl_lahir }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    Jenis Kelamin *
                                </label>
                                <select
                                    v-model="form.jk"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2"
                                >
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    Sekolah Asal (RA / TK / PAUD)
                                </label>
                                <select
                                    v-model="form.master_school_id"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2"
                                >
                                    <option value="">
                                        -- Lainnya / Tidak Ada di Daftar --
                                    </option>
                                    <option
                                        v-for="s in schools"
                                        :key="s.id"
                                        :value="s.id"
                                    >
                                        {{ s.nama_sekolah }} ({{ s.jenjang }})
                                    </option>
                                </select>
                            </div>

                            <div v-if="isManualSchool" class="sm:col-span-2">
                                <label class="mb-1 block font-semibold">
                                    Ketik Nama Sekolah Asal (jika tidak ada di
                                    daftar)
                                </label>
                                <input
                                    v-model="form.asal_sekolah"
                                    type="text"
                                    placeholder="Contoh: RA Al-Huda / Langsung dari Rumah"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    Nama Ayah Kandung
                                </label>
                                <input
                                    v-model="form.ayah_nama"
                                    type="text"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold">
                                    Nama Ibu Kandung *
                                </label>
                                <input
                                    v-model="form.ibu_nama"
                                    type="text"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                    required
                                />
                                <p
                                    v-if="form.errors.ibu_nama"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.ibu_nama }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block font-semibold">
                                    No. WhatsApp Orang Tua / Wali *
                                </label>
                                <input
                                    v-model="form.ortu_hp"
                                    type="text"
                                    placeholder="08xxxxxxxxxx"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                                    required
                                />
                                <p
                                    v-if="form.errors.ortu_hp"
                                    class="mt-1 text-red-600"
                                >
                                    {{ form.errors.ortu_hp }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold">
                                    Alamat / Dusun
                                </label>
                                <input
                                    v-model="form.alamat_jalan"
                                    type="text"
                                    placeholder="Contoh: Dusun Maparah RT 01 RW 02"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2"
                                />
                            </div>
                        </div>

                        <div
                            class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center"
                        >
                            <Link
                                href="/pmb/orang-tua/login"
                                class="text-center font-semibold text-emerald-700 hover:underline sm:text-left"
                            >
                                Sudah punya Nomor Pendaftaran? Login di sini
                            </Link>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <UserPlus class="size-4" />
                                {{
                                    form.processing
                                        ? "Memproses Pendaftaran…"
                                        : "Daftar Sekarang"
                                }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- Portal Cek Data Siswa (NISN) Tanpa Login -->
            <section
                id="cek-nisn"
                class="scroll-mt-20 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6"
            >
                <div
                    class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3"
                >
                    <div class="flex items-center gap-2 text-emerald-800">
                        <Search class="size-5 shrink-0" />
                        <h2 class="text-base font-bold">
                            Cek Data Siswa &amp; Nilai RDM (NISN)
                        </h2>
                    </div>
                    <Link
                        href="/cek-nisn"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-emerald-800"
                    >
                        <span>Buka Layar Penuh</span>
                        <ExternalLink class="size-3.5" />
                    </Link>
                </div>

                <NisnLookupCard
                    :profile="profile"
                    :searched-nisn="searchedNisn"
                    :student="student"
                    :error-message="errorMessage"
                />
            </section>
        </main>

        <!-- Footer Informasi & Kontak ala MAN 5 Ciamis -->
        <footer class="bg-emerald-950 text-emerald-100">
            <div class="mx-auto max-w-6xl space-y-6 px-4 py-8">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div
                        class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4"
                    >
                        <Phone class="mt-0.5 size-5 shrink-0 text-emerald-400" />
                        <div class="min-w-0 text-xs">
                            <p class="font-bold text-white">
                                Hubungi Panitia PMB
                            </p>
                            <p class="mt-1 text-emerald-100/85">
                                {{
                                    setting.kontak_wa ||
                                    profile.operator_hp ||
                                    "Hubungi Sekretariat Madrasah"
                                }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4"
                    >
                        <Mail class="mt-0.5 size-5 shrink-0 text-emerald-400" />
                        <div class="min-w-0 text-xs">
                            <p class="font-bold text-white">Email Resmi</p>
                            <p class="mt-1 break-all text-emerald-100/85">
                                {{
                                    setting.kontak_email ||
                                    profile.email ||
                                    "-"
                                }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4"
                    >
                        <MapPin
                            class="mt-0.5 size-5 shrink-0 text-emerald-400"
                        />
                        <div class="min-w-0 text-xs">
                            <p class="font-bold text-white">Lokasi Madrasah</p>
                            <p class="mt-1 leading-relaxed text-emerald-100/85">
                                {{ setting.kontak_alamat || profile.alamat }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="border-t border-white/10 pt-5 text-center text-xs text-emerald-200/80"
                >
                    &copy; {{ new Date().getFullYear() }}
                    {{ profile.nama_madrasah }} · Portal PMB Terintegrasi EMIS
                    4.0
                </div>
            </div>
        </footer>

        <!-- POPUP PENGUMUMAN -->
        <div
            v-if="showPopup"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 p-4"
        >
            <div
                class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
            >
                <div
                    class="flex items-center justify-between bg-emerald-800 px-5 py-3.5 text-white"
                >
                    <div class="flex items-center gap-2 text-sm font-bold">
                        <Megaphone class="size-4" />
                        <span>{{
                            setting.popup_judul || "Pengumuman PMB"
                        }}</span>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 hover:bg-white/15"
                        @click="showPopup = false"
                    >
                        <X class="size-4" />
                    </button>
                </div>
                <div class="max-h-[75vh] space-y-3 overflow-y-auto p-5 text-xs">
                    <img
                        v-if="setting.popup_gambar_url"
                        :src="setting.popup_gambar_url"
                        alt="Pengumuman"
                        class="w-full rounded-xl border border-slate-200 object-contain"
                    />
                    <div
                        v-if="setting.popup_isi && popupIsHtml"
                        class="rich-pmb text-sm leading-relaxed text-slate-700"
                        v-html="popupHtml"
                    />
                    <p
                        v-else-if="setting.popup_isi"
                        class="whitespace-pre-line text-sm leading-relaxed text-slate-700"
                    >
                        {{ setting.popup_isi }}
                    </p>
                    <div class="flex justify-end pt-2">
                        <button
                            type="button"
                            class="rounded-lg bg-emerald-600 px-4 py-2 font-bold text-white hover:bg-emerald-700"
                            @click="showPopup = false"
                        >
                            Mengerti, Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.rich-pmb :deep(p) {
    margin-bottom: 0.5rem;
    line-height: 1.65;
}
.rich-pmb :deep(p:last-child) {
    margin-bottom: 0;
}
.rich-pmb :deep(ol) {
    list-style-type: decimal;
    padding-left: 1.25rem;
    margin-bottom: 0.5rem;
}
.rich-pmb :deep(ul) {
    list-style-type: disc;
    padding-left: 1.25rem;
    margin-bottom: 0.5rem;
}
.rich-pmb :deep(li) {
    margin-bottom: 0.25rem;
    line-height: 1.6;
}
.rich-pmb :deep(strong),
.rich-pmb :deep(b) {
    font-weight: 700;
    color: #0f172a;
}
.rich-pmb :deep(a) {
    color: #059669;
    text-decoration: underline;
    font-weight: 600;
}
.rich-pmb :deep(blockquote) {
    border-left: 3px solid #10b981;
    padding-left: 0.75rem;
    color: #475569;
    margin: 0.5rem 0;
}
</style>
