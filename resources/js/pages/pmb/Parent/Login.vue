<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Building2, KeyRound, LogIn } from "@lucide/vue";
import PublicLayout from "@/layouts/PublicLayout.vue";
import type { MadrasahProfileData } from "@/types/emis";

defineOptions({
    layout: PublicLayout,
});

defineProps<{
    profile: MadrasahProfileData;
}>();

const form = useForm({
    no_pendaftaran: "",
    password: "",
    remember: true,
});

function submitLogin() {
    form.post("/pmb/orang-tua/login", {
        onFinish: () => form.reset("password"),
    });
}
</script>

<template>
    <Head :title="`Login Orang Tua / Wali — ${profile.nama_madrasah}`" />

    <div
        class="flex min-h-screen items-center justify-center bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 p-4 text-slate-800"
    >
        <div
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="bg-emerald-800 p-6 text-center text-white">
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
                    Portal Orang Tua / Wali Calon Siswa
                </h1>
                <p class="text-xs text-emerald-200">
                    {{ profile.nama_madrasah }}
                </p>
            </div>

            <form class="space-y-4 p-6 text-xs" @submit.prevent="submitLogin">
                <div
                    class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-900"
                >
                    Masuk menggunakan
                    <strong>Nomor Pendaftaran</strong> (contoh:
                    <code class="font-mono font-bold">PMB26-0001</code>) dan
                    password default <strong>NISN 10 digit</strong> (atau
                    <strong>Tanggal Lahir DDMMYYYY</strong> jika tidak punya
                    NISN).
                </div>

                <div>
                    <label class="mb-1 block font-semibold">
                        Nomor Pendaftaran
                    </label>
                    <input
                        v-model="form.no_pendaftaran"
                        type="text"
                        placeholder="PMB26-0001"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm font-bold uppercase focus:border-emerald-500 focus:outline-none"
                        required
                    />
                    <p
                        v-if="form.errors.no_pendaftaran"
                        class="mt-1 text-red-600"
                    >
                        {{ form.errors.no_pendaftaran }}
                    </p>
                </div>

                <div>
                    <label class="mb-1 block font-semibold">Password</label>
                    <div class="relative">
                        <KeyRound
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                        />
                        <input
                            v-model="form.password"
                            type="password"
                            placeholder="NISN atau DDMMYYYY"
                            class="w-full rounded-xl border border-slate-300 py-2.5 pr-3 pl-9 text-sm focus:border-emerald-500 focus:outline-none"
                            required
                        />
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                >
                    <LogIn class="size-4" />
                    {{
                        form.processing
                            ? "Memeriksa…"
                            : "Masuk Portal Orang Tua"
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
                        href="/pmb/daftar"
                        class="font-semibold text-emerald-700 hover:underline"
                    >
                        Belum daftar? Daftar Mandiri
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>
