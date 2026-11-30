<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Building2, KeyRound, LogIn, Mail } from "@lucide/vue";
import PublicLayout from "@/layouts/PublicLayout.vue";
import type { MadrasahProfileData } from "@/types/emis";

defineOptions({
    layout: PublicLayout,
});

type SchoolOption = {
    id: number;
    nama_sekolah: string;
    jenjang: string;
    npsn: string | null;
};

defineProps<{
    profile: MadrasahProfileData;
    schools: SchoolOption[];
}>();

const form = useForm({
    master_school_id: "" as number | "",
    email: "",
    password: "",
    remember: true,
});

function submitLogin() {
    form.post("/pmb/sekolah/login", {
        onFinish: () => form.reset("password"),
    });
}
</script>

<template>
    <Head :title="`Login Admin Sekolah Mitra — ${profile.nama_madrasah}`" />

    <div
        class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-950 via-blue-950 to-emerald-950 p-4 text-slate-800"
    >
        <div
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="bg-blue-900 p-6 text-center text-white">
                <div
                    class="mx-auto mb-2 flex size-12 items-center justify-center overflow-hidden rounded-2xl bg-white/15"
                >
                    <img
                        v-if="profile.logo_kiri_url"
                        :src="profile.logo_kiri_url"
                        alt="Logo"
                        class="h-full w-full bg-white object-contain p-1"
                    />
                    <Building2 v-else class="size-6" />
                </div>
                <h1 class="text-base font-bold uppercase">
                    Login Admin Sekolah Mitra (RA / TK / PAUD)
                </h1>
                <p class="text-xs text-blue-200">
                    PPMBM {{ profile.nama_madrasah }}
                </p>
            </div>

            <form class="space-y-4 p-6 text-xs" @submit.prevent="submitLogin">
                <div
                    class="rounded-xl border border-blue-200 bg-blue-50 p-3 text-blue-950"
                >
                    Pilih <strong>Sekolah Asal</strong> sesuai akun yang
                    diberikan panitia PMB, lalu masukkan email dan password
                    operator sekolah.
                </div>

                <div>
                    <label class="mb-1 block font-semibold">
                        Sekolah Asal *
                    </label>
                    <select
                        v-model="form.master_school_id"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-semibold focus:border-blue-600 focus:outline-none"
                        required
                    >
                        <option value="">-- Pilih Sekolah Asal --</option>
                        <option v-for="s in schools" :key="s.id" :value="s.id">
                            {{ s.nama_sekolah }} ({{ s.jenjang }})
                        </option>
                    </select>
                    <p
                        v-if="form.errors.master_school_id"
                        class="mt-1 text-red-600"
                    >
                        {{ form.errors.master_school_id }}
                    </p>
                </div>

                <div>
                    <label class="mb-1 block font-semibold">
                        Email Operator Sekolah *
                    </label>
                    <div class="relative">
                        <Mail
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                        />
                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="operator@ra-mitra.sch.id"
                            class="w-full rounded-xl border border-slate-300 py-2.5 pr-3 pl-9 text-sm focus:border-blue-600 focus:outline-none"
                            required
                        />
                    </div>
                    <p v-if="form.errors.email" class="mt-1 text-red-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label class="mb-1 block font-semibold">Password *</label>
                    <div class="relative">
                        <KeyRound
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                        />
                        <input
                            v-model="form.password"
                            type="password"
                            placeholder="Masukkan password"
                            class="w-full rounded-xl border border-slate-300 py-2.5 pr-3 pl-9 text-sm focus:border-blue-600 focus:outline-none"
                            required
                        />
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-700 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-800 disabled:opacity-60"
                >
                    <LogIn class="size-4" />
                    {{
                        form.processing
                            ? "Memverifikasi…"
                            : "Masuk Portal Sekolah"
                    }}
                </button>

                <div class="flex items-center justify-between pt-2 text-[11px]">
                    <Link
                        href="/pmb"
                        class="inline-flex items-center gap-1 text-slate-500 hover:text-slate-800"
                    >
                        <ArrowLeft class="size-3.5" />
                        Beranda PMB
                    </Link>
                    <Link
                        href="/pmb/orang-tua/login"
                        class="font-semibold text-emerald-700 hover:underline"
                    >
                        Login Orang Tua
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
