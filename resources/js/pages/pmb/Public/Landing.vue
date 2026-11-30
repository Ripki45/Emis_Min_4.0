<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    ExternalLink,
    LogIn,
    Megaphone,
    Phone,
    Search,
    ShieldCheck,
    UserPlus,
    X,
} from "@lucide/vue";
import { computed, onMounted, onUnmounted, ref } from "vue";
import NisnLookupCard from "@/components/emis/NisnLookupCard.vue";
import PublicLayout from "@/layouts/PublicLayout.vue";
import type { MadrasahProfileData, PublicStudentSummary } from "@/types/emis";
import type { PmbBannerItem, PmbSettingData } from "@/types/pmb";

defineOptions({
    layout: PublicLayout,
});

const props = withDefaults(
    defineProps<{
        profile: MadrasahProfileData;
        setting: PmbSettingData;
        banners: PmbBannerItem[];
        stats: {
            total_pendaftar: number;
            sekolah_mitra: number;
        };
        searchedNisn?: string;
        student?: PublicStudentSummary | null;
        errorMessage?: string | null;
    }>(),
    {
        searchedNisn: "",
        student: null,
        errorMessage: null,
    },
);

const currentSlide = ref(0);
const showPopup = ref(Boolean(props.setting.popup_aktif));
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

const tataCaraLines = computed(() =>
    (props.setting.tata_cara ?? "")
        .split("\n")
        .map((line) => line.trim())
        .filter(Boolean),
);

const persyaratanLines = computed(() =>
    (props.setting.persyaratan ?? "")
        .split("\n")
        .map((line) => line.replace(/^[-•*]\s*/, "").trim())
        .filter(Boolean),
);

const waLink = computed(() => {
    const digits = (props.setting.kontak_wa ?? "").replace(/\D/g, "");
    if (!digits) return null;
    const normalized = digits.startsWith("0") ? `62${digits.slice(1)}` : digits;
    return `https://wa.me/${normalized}`;
});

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

    <div class="min-h-screen bg-slate-50 text-slate-800">
        <!-- Navbar Atas -->
        <header
            class="sticky top-0 z-30 border-b border-emerald-900/10 bg-white/95 backdrop-blur"
        >
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3"
            >
                <div class="flex items-center gap-2.5">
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
                    <div>
                        <p class="text-xs font-bold text-emerald-900 uppercase">
                            {{ profile.nama_madrasah }}
                        </p>
                        <p class="text-[11px] text-slate-500">
                            PPMBM T.P. {{ setting.tahun_pelajaran }}
                        </p>
                    </div>
                </div>

                <nav
                    class="flex flex-wrap items-center gap-2 text-xs font-semibold"
                >
                    <a
                        href="#cek-nisn"
                        class="hidden items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-slate-700 hover:bg-slate-100 sm:inline-flex"
                    >
                        <Search class="size-3.5" />
                        Cek NISN
                    </a>
                    <Link
                        href="/pmb/orang-tua/login"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800 hover:bg-emerald-100"
                    >
                        <LogIn class="size-3.5" />
                        Login Orang Tua
                    </Link>
                    <Link
                        href="/login"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-white hover:bg-slate-800"
                    >
                        <ShieldCheck class="size-3.5" />
                        Admin / Sekolah
                    </Link>
                    <Link
                        href="/pmb/sekolah/login"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-blue-800 hover:bg-blue-100"
                    >
                        <Building2 class="size-3.5" />
                        Login Sekolah
                    </Link>
                </nav>
            </div>
        </header>

        <!-- Hero & Carousel Banner Landscape -->
        <section
            class="bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 text-white"
        >
            <div class="mx-auto max-w-6xl space-y-6 px-4 py-8 md:py-10">
                <!-- Carousel jika ada banner -->
                <div
                    v-if="banners.length > 0"
                    class="relative overflow-hidden rounded-2xl border border-white/15 shadow-2xl"
                >
                    <div
                        class="relative aspect-[16/7] w-full bg-emerald-950 sm:aspect-[16/6]"
                    >
                        <img
                            v-if="banners[currentSlide]?.gambar_url"
                            :src="banners[currentSlide].gambar_url!"
                            :alt="banners[currentSlide].judul"
                            class="h-full w-full object-cover"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"
                        />
                        <div
                            class="absolute right-0 bottom-0 left-0 p-5 sm:p-8"
                        >
                            <h2 class="text-lg font-bold sm:text-2xl">
                                {{ banners[currentSlide].judul }}
                            </h2>
                            <p
                                v-if="banners[currentSlide].subjudul"
                                class="mt-1 max-w-2xl text-xs text-emerald-100 sm:text-sm"
                            >
                                {{ banners[currentSlide].subjudul }}
                            </p>
                        </div>
                    </div>

                    <template v-if="banners.length > 1">
                        <button
                            type="button"
                            class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full bg-black/50 p-2 text-white hover:bg-black/75"
                            @click="prevSlide"
                        >
                            <ChevronLeft class="size-5" />
                        </button>
                        <button
                            type="button"
                            class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-black/50 p-2 text-white hover:bg-black/75"
                            @click="nextSlide"
                        >
                            <ChevronRight class="size-5" />
                        </button>
                    </template>
                </div>

                <!-- Hero CTA -->
                <div
                    class="flex flex-col items-start justify-between gap-6 rounded-2xl border border-white/15 bg-white/10 p-6 backdrop-blur md:flex-row md:items-center"
                >
                    <div class="space-y-2">
                        <span
                            class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-bold"
                            :class="
                                setting.is_open
                                    ? 'bg-emerald-500 text-white'
                                    : 'bg-amber-500 text-slate-950'
                            "
                        >
                            {{
                                setting.is_open
                                    ? `Pendaftaran Dibuka · T.P. ${setting.tahun_pelajaran}`
                                    : "Pendaftaran Saat Ini Ditutup"
                            }}
                        </span>
                        <h1 class="text-xl font-extrabold sm:text-3xl">
                            {{ setting.judul_hero }}
                        </h1>
                        <p
                            class="max-w-2xl text-xs text-emerald-100 sm:text-sm"
                        >
                            {{ setting.subjudul_hero }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2.5">
                        <Link
                            v-if="setting.is_open"
                            href="/pmb/daftar"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-emerald-400"
                        >
                            <UserPlus class="size-4" />
                            Daftar Sekarang
                            <ArrowRight class="size-4" />
                        </Link>
                        <Link
                            href="/pmb/orang-tua/login"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-3 text-sm font-semibold text-white hover:bg-white/20"
                        >
                            <LogIn class="size-4" />
                            Lengkapi Data (Ortu)
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tata Cara & Persyaratan -->
        <main class="mx-auto max-w-6xl space-y-6 px-4 py-10">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <section
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
                >
                    <div class="mb-4 flex items-center gap-2 text-emerald-800">
                        <ClipboardList class="size-5" />
                        <h2 class="text-base font-bold">
                            Tata Cara Pendaftaran
                        </h2>
                    </div>
                    <div class="space-y-2.5 text-sm text-slate-600">
                        <p
                            v-for="(line, idx) in tataCaraLines"
                            :key="`tc-${idx}`"
                            class="leading-relaxed"
                        >
                            {{ line }}
                        </p>
                    </div>
                </section>

                <section
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
                >
                    <div class="mb-4 flex items-center gap-2 text-emerald-800">
                        <CheckCircle2 class="size-5" />
                        <h2 class="text-base font-bold">
                            Persyaratan Daftar Ulang
                        </h2>
                    </div>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li
                            v-for="(line, idx) in persyaratanLines"
                            :key="`sy-${idx}`"
                            class="flex items-start gap-2"
                        >
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <span>{{ line }}</span>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Portal Cek Data Siswa (NISN) Tanpa Login -->
            <section
                id="cek-nisn"
                class="scroll-mt-20 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div
                    class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3"
                >
                    <div class="flex items-center gap-2 text-emerald-800">
                        <Search class="size-5" />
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

            <!-- Kontak Pendaftaran -->
            <section
                class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-6 sm:flex-row sm:items-center"
            >
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-emerald-900">
                        <Phone class="size-5" />
                        <h2 class="text-base font-bold">
                            Kontak Panitia Pendaftaran
                        </h2>
                    </div>
                    <p class="text-sm font-semibold text-slate-800">
                        {{ setting.kontak_nama || "Panitia PMB Madrasah" }}
                    </p>
                    <p class="text-xs text-slate-600">
                        {{ setting.kontak_alamat || profile.alamat }}
                    </p>
                    <p
                        v-if="setting.kontak_email"
                        class="text-xs text-slate-600"
                    >
                        Email: {{ setting.kontak_email }}
                    </p>
                </div>

                <a
                    v-if="waLink"
                    :href="waLink"
                    target="_blank"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                >
                    <Phone class="size-4" />
                    Hubungi WhatsApp ({{ setting.kontak_wa }})
                </a>
            </section>
        </main>

        <footer
            class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500"
        >
            &copy; {{ new Date().getFullYear() }} {{ profile.nama_madrasah }} ·
            Portal PMB Terintegrasi EMIS 4.0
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
                    <p
                        v-if="setting.popup_isi"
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
