<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Info, UserPlus } from "@lucide/vue";
import { computed } from "vue";
import PublicLayout from "@/layouts/PublicLayout.vue";
import type { MadrasahProfileData } from "@/types/emis";
import type { PmbRegistrationTypeItem, PmbSettingData } from "@/types/pmb";

defineOptions({
    layout: PublicLayout,
});

type SchoolOption = {
    id: number;
    nama_sekolah: string;
    jenjang: string;
    npsn: string | null;
};

const props = defineProps<{
    profile: MadrasahProfileData;
    setting: PmbSettingData;
    schools: SchoolOption[];
    registrationTypes: PmbRegistrationTypeItem[];
}>();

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

function submitRegister() {
    form.post("/pmb/daftar", {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Pendaftaran Murid Baru — ${profile.nama_madrasah}`" />

    <div
        class="min-h-screen bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 px-4 py-8 text-slate-800"
    >
        <div
            class="mx-auto max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="bg-emerald-800 px-6 py-5 text-white">
                <Link
                    href="/pmb"
                    class="mb-2 inline-flex items-center gap-1.5 text-xs text-emerald-200 hover:text-white"
                >
                    <ArrowLeft class="size-3.5" />
                    Kembali ke Halaman PMB
                </Link>
                <h1 class="text-lg font-bold uppercase">
                    Formulir Pendaftaran Calon Peserta Didik
                </h1>
                <p class="text-xs text-emerald-200">
                    {{ profile.nama_madrasah }} · Tahun Pelajaran
                    {{ setting.tahun_pelajaran }}
                </p>
            </div>

            <div v-if="!setting.is_open" class="p-8 text-center text-sm">
                <p class="font-bold text-amber-700">
                    Pendaftaran online saat ini sedang ditutup.
                </p>
                <Link
                    href="/pmb"
                    class="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white"
                >
                    Kembali ke Beranda PMB
                </Link>
            </div>

            <form
                v-else
                class="space-y-4 p-6 text-xs"
                @submit.prevent="submitRegister"
            >
                <div
                    class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-emerald-950"
                >
                    <Info class="mt-0.5 size-4 shrink-0 text-emerald-600" />
                    <p class="leading-relaxed">
                        Setelah klik <strong>Daftar Sekarang</strong>, sistem
                        otomatis membuatkan <strong>Nomor Pendaftaran</strong>
                        dan akun Orang Tua (password awal memakai
                        <strong>NISN 10 digit</strong> atau otomatis
                        <strong>Tanggal Lahir DDMMYYYY</strong> jika belum
                        memiliki NISN), lalu langsung masuk ke halaman
                        pelengkapan biodata &amp; berkas.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold">
                            Jenis Pendaftaran *
                        </label>
                        <select
                            v-model="form.pmb_registration_type_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold"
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
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold"
                        >
                            <option value="1">Kelas 1 MI</option>
                            <option value="2">Kelas 2 MI (Pindahan)</option>
                            <option value="3">Kelas 3 MI (Pindahan)</option>
                            <option value="4">Kelas 4 MI (Pindahan)</option>
                            <option value="5">Kelas 5 MI (Pindahan)</option>
                            <option value="6">Kelas 6 MI (Pindahan)</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold">
                            Nama Lengkap Calon Siswa (sesuai Akta/KK) *
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-bold uppercase"
                            required
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-red-600">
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
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                            required
                        />
                        <p v-if="form.errors.nik" class="mt-1 text-red-600">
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
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                        />
                        <p v-if="form.errors.nisn" class="mt-1 text-red-600">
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
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                            required
                        />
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
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold">
                            Jenis Kelamin *
                        </label>
                        <select
                            v-model="form.jk"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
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
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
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
                            Ketik Nama Sekolah Asal (jika tidak ada di daftar)
                        </label>
                        <input
                            v-model="form.asal_sekolah"
                            type="text"
                            placeholder="Contoh: RA Nurul Huda / Langsung dari Rumah"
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
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Alamat / Dusun
                        </label>
                        <input
                            v-model="form.alamat_jalan"
                            type="text"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        />
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4"
                >
                    <Link
                        href="/pmb/orang-tua/login"
                        class="font-semibold text-emerald-700 hover:underline"
                    >
                        Sudah punya Nomor Pendaftaran? Login di sini
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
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
        </div>
    </div>
</template>
