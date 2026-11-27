<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { LayoutDashboard, Search, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import NisnLookupCard from '@/components/emis/NisnLookupCard.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { home, login } from '@/routes';
import { dashboard as emisDashboard } from '@/routes/emis';
import type { MadrasahProfileData, PublicStudentSummary } from '@/types/emis';

defineOptions({
    layout: PublicLayout,
});

defineProps<{
    profile: MadrasahProfileData;
    searchedNisn: string;
    student: PublicStudentSummary | null;
    errorMessage: string | null;
}>();

const page = usePage();
const isAuthenticated = computed(() =>
    Boolean((page.props as { auth?: { user?: unknown } }).auth?.user),
);
</script>

<template>
    <Head :title="`Portal Cek Data Siswa (NISN) — ${profile.nama_madrasah}`" />

    <div
        class="flex min-h-screen items-center justify-center bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 p-4 text-slate-800"
    >
        <div
            class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-emerald-200/30 bg-white shadow-2xl"
        >
            <!-- Header Card -->
            <div
                class="space-y-1.5 border-b border-emerald-700 bg-emerald-800 p-5 text-center text-white"
            >
                <div
                    class="mx-auto flex size-14 items-center justify-center overflow-hidden rounded-2xl border border-white/25 bg-white p-1.5 shadow-inner"
                >
                    <img
                        :src="
                            profile.logo_kiri_url || '/images/logo-kemenag.png'
                        "
                        alt="Logo Kemenag"
                        class="h-full w-full object-contain"
                    />
                </div>
                <h1
                    class="text-base font-bold tracking-wide uppercase sm:text-lg"
                >
                    SIM SISWA &amp; GTK MADRASAH IBTIDAIYAH
                </h1>
                <p class="text-xs font-medium text-emerald-200">
                    {{ profile.nama_madrasah }}
                </p>
                <p class="font-mono text-[11px] text-emerald-200/80">
                    NSM: {{ profile.nsm || '-' }} | NPSN:
                    {{ profile.npsn || '-' }} | T.P.
                    {{ profile.tahun_pelajaran }}
                </p>
            </div>

            <!-- Bar Navigasi Mode Portal -->
            <div
                class="grid grid-cols-3 gap-1.5 border-b border-slate-200 bg-slate-100 p-1.5 text-xs font-bold"
            >
                <div
                    class="flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 py-2.5 text-white shadow-xs"
                >
                    <Search class="size-4" />
                    <span>Cek Data Siswa (NISN)</span>
                </div>

                <Link
                    :href="home()"
                    class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-slate-600 transition hover:bg-white hover:text-emerald-800"
                >
                    <span>Beranda</span>
                </Link>

                <Link
                    v-if="isAuthenticated"
                    :href="emisDashboard()"
                    class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-slate-600 transition hover:bg-white hover:text-emerald-800"
                >
                    <LayoutDashboard class="size-4" />
                    <span>Dashboard Admin</span>
                </Link>
                <Link
                    v-else
                    :href="login()"
                    class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-slate-600 transition hover:bg-white hover:text-emerald-800"
                >
                    <ShieldCheck class="size-4" />
                    <span>Login Operator</span>
                </Link>
            </div>

            <!-- Konten Pencarian NISN -->
            <div class="space-y-4 p-5 sm:p-6">
                <NisnLookupCard
                    :profile="profile"
                    :searched-nisn="searchedNisn"
                    :student="student"
                    :error-message="errorMessage"
                />

                <p class="pt-1 text-center text-[11px] text-slate-400">
                    &copy; {{ new Date().getFullYear() }}
                    {{ profile.nama_madrasah }} · Standar EMIS 4.0 Kemenag RI
                </p>
            </div>
        </div>
    </div>
</template>
