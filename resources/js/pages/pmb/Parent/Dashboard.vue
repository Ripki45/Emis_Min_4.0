<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from "@inertiajs/vue3";
import {
    AlertCircle,
    ArrowRight,
    CheckCircle2,
    ClipboardList,
    Clock,
    KeyRound,
    Phone,
    Printer,
    ShieldCheck,
} from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import BuktiPendaftaranSheet from "@/components/pmb/BuktiPendaftaranSheet.vue";
import ParentLayout from "@/layouts/ParentLayout.vue";
import { printElement } from "@/lib/print";
import type { MadrasahProfileData } from "@/types/emis";
import type { PmbRegistrationItem, PmbSettingData } from "@/types/pmb";

defineOptions({
    layout: ParentLayout,
});

setLayoutProps({ title: "Dashboard Progres Pendaftaran" });

const props = defineProps<{
    profile: MadrasahProfileData;
    setting: PmbSettingData;
    registration: PmbRegistrationItem;
    newAccountNotice?: {
        no_pendaftaran: string;
        password_awal: string;
        password_label: string;
        nama: string;
    } | null;
}>();

const printRef = ref<HTMLElement | null>(null);

// Timeline 5 Tahap Progres Pendaftaran
const activeStageIndex = computed(() => {
    const status = props.registration.status_pendaftaran;
    if (status === "Sudah Masuk EMIS") return 5;
    if (status === "Daftar Ulang" || props.registration.sudah_daftar_ulang)
        return 4;
    if (status === "Diterima" || status === "Diverifikasi") return 3;
    if (props.registration.emis_completion_percent >= 80) return 2;
    return 1;
});

const timelineStages = [
    {
        step: 1,
        title: "Terdaftar Online",
        desc: "Nomor pendaftaran & akun orang tua aktif",
    },
    {
        step: 2,
        title: "Lengkapi Biodata",
        desc: "Isi Formulir 6-Step EMIS & unggah berkas",
    },
    {
        step: 3,
        title: "Verifikasi & Seleksi",
        desc: "Pemeriksaan data oleh panitia madrasah",
    },
    {
        step: 4,
        title: "Daftar Ulang Fisik",
        desc: "Serahkan berkas asli ke sekretariat PMB",
    },
    {
        step: 5,
        title: "Resmi Masuk EMIS",
        desc: "Data tersinkron ke Buku Induk MIN 1 Ciamis",
    },
];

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

const passwordForm = useForm({
    password: "",
    password_confirmation: "",
});

function submitPassword() {
    passwordForm.post("/pmb/orang-tua/password", {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            toast.success("Password akun Orang Tua berhasil diperbarui.");
        },
    });
}

function handlePrintBukti() {
    printElement(
        printRef.value,
        `Kartu Bukti Pendaftaran - ${props.registration.no_pendaftaran}`,
    );
}
</script>

<template>
    <Head :title="`Dashboard Orang Tua — ${registration.nama}`" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="`Selamat Datang, Wali dari ${registration.nama}`"
            :description="`Pantau progres penerimaan murid baru T.P. ${registration.tahun_pelajaran} · ${profile.nama_madrasah}`"
        >
            <template #actions>
                <button
                    type="button"
                    class="chip gap-1.5"
                    @click="handlePrintBukti"
                >
                    <Printer class="size-3.5" />
                    Cetak Bukti Pendaftaran
                </button>
                <Link
                    href="/pmb/orang-tua/formulir"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                >
                    <ClipboardList class="size-4" />
                    Lengkapi Formulir 6-Step
                </Link>
            </template>
        </PageHeader>

        <!-- Notifikasi Akun Baru (Sekali tampil pasca daftar mandiri) -->
        <div
            v-if="newAccountNotice"
            class="surface border-emerald-500/50 bg-emerald-500/10 p-4 text-xs"
        >
            <div
                class="flex items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-300"
            >
                <CheckCircle2 class="size-5" />
                Pendaftaran Berhasil! Simpan Nomor Pendaftaran &amp; Password
                Awal Berikut:
            </div>
            <div
                class="mt-2.5 flex flex-wrap gap-6 rounded-lg bg-card p-3 font-mono text-sm"
            >
                <div>
                    No. Pendaftaran:
                    <strong class="text-emerald-600">
                        {{ newAccountNotice.no_pendaftaran }}
                    </strong>
                </div>
                <div>
                    Password Awal ({{ newAccountNotice.password_label }}):
                    <strong class="text-emerald-600">
                        {{ newAccountNotice.password_awal }}
                    </strong>
                </div>
            </div>
        </div>

        <!-- 4 Kartu KPI Ala Dashboard EMIS -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Nomor Pendaftaran</p>
                <p class="mt-1 font-mono text-xl font-bold text-emerald-600">
                    {{ registration.no_pendaftaran }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {{ registration.registration_type?.nama || "Murid Baru" }} ·
                    Kelas {{ registration.tingkat_tujuan }}
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">Status Seleksi</p>
                <p class="mt-1 text-xl font-bold">
                    {{ registration.status_pendaftaran }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {{
                        registration.sudah_daftar_ulang
                            ? "Daftar ulang terverifikasi"
                            : "Menunggu proses panitia"
                    }}
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Kelengkapan Biodata EMIS
                </p>
                <p
                    class="mt-1 text-2xl font-bold tabular"
                    :class="
                        registration.emis_completion_percent === 100
                            ? 'text-emerald-600'
                            : 'text-amber-500'
                    "
                >
                    {{ registration.emis_completion_percent }}%
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {{
                        registration.emis_missing_fields.length === 0
                            ? "Siap diverifikasi"
                            : `${registration.emis_missing_fields.length} bagian belum lengkap`
                    }}
                </p>
            </div>

            <div class="surface p-4">
                <p class="text-xs text-muted-foreground">
                    Plotting Kelas / Rombel
                </p>
                <p class="mt-1 text-xl font-bold text-blue-600">
                    {{
                        registration.target_rombel
                            ? `Kelas ${registration.target_rombel.kode}`
                            : "Belum Ditetapkan"
                    }}
                </p>
                <p class="mt-0.5 text-[11px] text-muted-foreground">
                    {{
                        registration.target_rombel?.wali_nama
                            ? `Wali: ${registration.target_rombel.wali_nama}`
                            : "Diumumkan setelah daftar ulang"
                    }}
                </p>
            </div>
        </div>

        <!-- Timeline Progres 5 Tahap -->
        <section class="surface space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold">
                        Progres Alur Pendaftaran Murid Baru
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Pantau tahapan dari pendaftaran online hingga resmi
                        masuk Buku Induk EMIS 4.0.
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-bold text-emerald-700 dark:text-emerald-300"
                >
                    <Clock class="size-3.5" />
                    Tahap {{ activeStageIndex }} dari 5
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <div
                    v-for="item in timelineStages"
                    :key="item.step"
                    class="rounded-xl border p-3.5 text-xs transition-colors"
                    :class="
                        item.step <= activeStageIndex
                            ? 'border-emerald-500/50 bg-emerald-500/10'
                            : 'border-border/60 bg-muted/20 opacity-75'
                    "
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="inline-flex size-6 items-center justify-center rounded-full font-mono text-[11px] font-bold"
                            :class="
                                item.step <= activeStageIndex
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            {{ item.step }}
                        </span>
                        <CheckCircle2
                            v-if="item.step <= activeStageIndex"
                            class="size-4 text-emerald-600"
                        />
                    </div>
                    <p class="mt-2 font-bold">{{ item.title }}</p>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        {{ item.desc }}
                    </p>
                </div>
            </div>

            <div
                v-if="registration.catatan_panitia"
                class="flex items-start gap-2.5 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3.5 text-xs"
            >
                <AlertCircle class="mt-0.5 size-4 shrink-0 text-amber-500" />
                <div>
                    <p class="font-bold text-amber-700 dark:text-amber-300">
                        Catatan dari Panitia PMB:
                    </p>
                    <p class="mt-0.5">{{ registration.catatan_panitia }}</p>
                </div>
            </div>
        </section>

        <!-- Baris 2 Kolom: Checklist Kelengkapan & Berkas Daftar Ulang -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Kelengkapan Data -->
            <section class="surface space-y-4 p-5 text-xs lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">
                        Progres Kelengkapan Formulir EMIS
                    </h2>
                    <span class="font-mono font-bold text-emerald-600">
                        {{ registration.emis_completion_percent }}%
                    </span>
                </div>

                <div class="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-emerald-600 transition-all duration-300"
                        :style="{
                            width: `${registration.emis_completion_percent}%`,
                        }"
                    />
                </div>

                <div
                    v-if="registration.emis_missing_fields.length > 0"
                    class="space-y-2"
                >
                    <p class="font-semibold text-amber-600 dark:text-amber-400">
                        Data yang perlu segera dilengkapi:
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="field in registration.emis_missing_fields"
                            :key="field"
                            class="rounded-md border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-[11px] font-medium text-amber-700 dark:text-amber-300"
                        >
                            {{ field }}
                        </span>
                    </div>
                </div>
                <div
                    v-else
                    class="flex items-center gap-2 rounded-lg bg-emerald-500/10 p-3 font-semibold text-emerald-700 dark:text-emerald-300"
                >
                    <ShieldCheck class="size-4" />
                    Seluruh atribut utama EMIS sudah lengkap 100%!
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <Link
                        href="/pmb/orang-tua/formulir"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700"
                    >
                        Buka Formulir 6-Step PMB
                        <ArrowRight class="size-4" />
                    </Link>
                    <a
                        v-if="waLink"
                        :href="waLink"
                        target="_blank"
                        class="chip h-9 gap-1.5"
                    >
                        <Phone class="size-3.5 text-emerald-600" />
                        Hubungi Panitia PMB
                    </a>
                </div>
            </section>

            <!-- Berkas Daftar Ulang Fisik -->
            <section class="surface space-y-3 p-5 text-xs">
                <h2 class="text-sm font-bold">
                    Berkas Fisik saat Daftar Ulang
                </h2>
                <p class="text-[11px] text-muted-foreground">
                    Siapkan berkas berikut saat datang ke sekretariat PMB
                    {{ profile.nama_madrasah }}:
                </p>
                <ul class="space-y-2">
                    <li
                        v-for="(line, idx) in persyaratanLines"
                        :key="`req-${idx}`"
                        class="flex items-start gap-2"
                    >
                        <CheckCircle2
                            class="mt-0.5 size-3.5 shrink-0 text-emerald-600"
                        />
                        <span>{{ line }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <!-- Ganti Password Akun -->
        <form
            class="surface flex flex-col gap-3 p-5 text-xs sm:flex-row sm:items-end"
            @submit.prevent="submitPassword"
        >
            <div class="flex-1">
                <label class="mb-1.5 flex items-center gap-1.5 font-semibold">
                    <KeyRound class="size-3.5 text-emerald-600" />
                    Ganti Password Akun Orang Tua (Opsional)
                </label>
                <input
                    v-model="passwordForm.password"
                    type="password"
                    placeholder="Password baru minimal 6 karakter"
                    class="field"
                    required
                />
                <p
                    v-if="passwordForm.errors.password"
                    class="mt-1 text-red-500"
                >
                    {{ passwordForm.errors.password }}
                </p>
            </div>
            <div class="flex-1">
                <label class="mb-1.5 block font-semibold">
                    Ulangi Password Baru
                </label>
                <input
                    v-model="passwordForm.password_confirmation"
                    type="password"
                    placeholder="Ketik ulang password baru"
                    class="field"
                    required
                />
            </div>
            <button
                type="submit"
                :disabled="passwordForm.processing"
                class="inline-flex h-9 items-center justify-center rounded-lg bg-foreground px-4 font-bold text-background hover:opacity-90"
            >
                Perbarui Password
            </button>
        </form>

        <!-- Kontainer Cetak Kartu Bukti -->
        <div ref="printRef" class="hidden">
            <BuktiPendaftaranSheet
                :registration="registration"
                :profile="profile"
                :password-hint="newAccountNotice?.password_awal ?? null"
            />
        </div>
    </div>
</template>
