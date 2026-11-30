<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from "@inertiajs/vue3";
import {
    AlertCircle,
    ArrowLeft,
    Camera,
    ChevronLeft,
    ChevronRight,
    Copy,
    Eye,
    FileText,
    Save,
} from "@lucide/vue";
import { computed, onUnmounted, ref } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import RegionSelector from "@/components/pmb/RegionSelector.vue";
import SelectOrCustom from "@/components/pmb/SelectOrCustom.vue";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import ParentLayout from "@/layouts/ParentLayout.vue";
import type { MadrasahProfileData } from "@/types/emis";
import type {
    PmbRegistrationItem,
    PmbRegistrationTypeItem,
    PmbSettingData,
} from "@/types/pmb";

defineOptions({
    layout: ParentLayout,
});

setLayoutProps({ title: "Formulir 6-Step PMB Madrasah" });

type SchoolOption = {
    id: number;
    nama_sekolah: string;
    jenjang: string;
    npsn: string | null;
};

const props = defineProps<{
    profile: MadrasahProfileData;
    setting: PmbSettingData;
    registration: PmbRegistrationItem;
    schools: SchoolOption[];
    registrationTypes: PmbRegistrationTypeItem[];
    initialStep: number;
}>();

const isLocked = computed(
    () => props.registration.status_pendaftaran === "Sudah Masuk EMIS",
);
const currentStep = ref(props.initialStep || 1);

const steps = [
    { id: 1, label: "1. Foto & Berkas" },
    { id: 2, label: "2. Identitas Calon Siswa" },
    { id: 3, label: "3. Pendaftaran & Asal Sekolah" },
    { id: 4, label: "4. Alamat & Pesantren" },
    { id: 5, label: "5. Orang Tua / Wali" },
    { id: 6, label: "6. Bantuan Sosial & Kesehatan" },
];

// Opsi Dropdown Standar
const citaCitaOptions = [
    "Guru / Ustadz",
    "Dokter / Tenaga Medis",
    "TNI / Polri",
    "Pengusaha / Wiraswasta",
    "PNS / ASN",
    "Ilmuwan / Peneliti",
    "Arsitek / Insinyur",
    "Pilot",
    "Atlet",
    "Seniman / Desainer",
];

const hobiOptions = [
    "Membaca",
    "Olahraga",
    "Menggambar / Melukis",
    "Menulis",
    "Menyanyi / Musik",
    "Menghafal Al-Quran",
    "Berenang",
    "Sepak Bola / Futsal",
    "Pramuka / Petualangan",
];

const pendidikanOptions = [
    "Tidak Sekolah",
    "SD/Sederajat",
    "SLTP/Sederajat",
    "SLTA/Sederajat",
    "Diploma 1",
    "Diploma 2",
    "Diploma 3",
    "Diploma 4",
    "Strata 1",
    "Strata 2",
    "Strata 3",
];

const pekerjaanOptions = [
    "Tidak Bekerja",
    "Ibu Rumah Tangga",
    "Petani / Peternak",
    "Buruh Harian Lepas",
    "Wiraswasta / Pedagang",
    "Karyawan Swasta",
    "PNS / ASN / PPPK",
    "TNI / Polri",
    "Guru / Dosen / Ustadz",
    "Nelayan",
    "Sopir / Ojek / Kurir",
    "Tenaga Medis",
    "Pensiunan",
];

const penghasilanOptions = [
    "Tidak Berpenghasilan",
    "Kurang dari Rp 500.000",
    "Rp 500.000 - Rp 999.999",
    "Rp 1.000.000 - Rp 1.999.999",
    "Rp 2.000.000 - Rp 4.999.999",
    "Lebih dari Rp 5.000.000",
    "Lebih dari Rp 10.000.000",
];

const bankOptions = [
    "BRI (Bank Rakyat Indonesia)",
    "BNI (Bank Negara Indonesia)",
    "Bank Mandiri",
    "BSI (Bank Syariah Indonesia)",
    "BTN (Bank Tabungan Negara)",
    "Bank BJB (Bank Jabar Banten)",
    "BCA (Bank Central Asia)",
    "Bank Muamalat",
    "CIMB Niaga",
    "Bank Danamon",
];

const disabilitasOptions = [
    "Tuna Netra",
    "Tuna Rungu",
    "Tuna Wicara",
    "Tuna Daksa",
    "Tuna Grahita",
    "Tuna Laras",
    "Autis",
    "ADHD / Hiperaktif",
    "Kesulitan Belajar",
    "Slow Learner",
];

const r = props.registration;

const form = useForm({
    // Step 1
    foto: null as File | null,
    file_kk: null as File | null,
    file_ijazah_ra: null as File | null,
    file_akta: null as File | null,
    file_kip: null as File | null,
    file_pkh: null as File | null,
    file_kks: null as File | null,

    // Step 2
    nama: r.nama ?? "",
    nik: r.nik ?? "",
    no_kk: r.no_kk ?? "",
    nisn: r.nisn ?? "",
    nis_lokal: r.nis_lokal ?? "",
    tempat_lahir: r.tempat_lahir ?? "",
    tgl_lahir: r.tgl_lahir ?? "",
    jk: r.jk ?? "L",
    agama: r.agama ?? "Islam",
    kewarganegaraan: r.kewarganegaraan ?? "WNI",
    asal_negara: r.asal_negara ?? "",
    provinsi: r.provinsi ?? "JAWA BARAT",
    kabupaten: r.kabupaten ?? "KABUPATEN CIAMIS",
    kecamatan: r.kecamatan ?? "PANJALU",
    desa: r.desa ?? "MAPARAH",
    dusun: r.dusun ?? "",
    alamat_jalan: r.alamat_jalan ?? "",
    rt: r.rt ?? "",
    rw: r.rw ?? "",
    anak_ke: r.anak_ke ?? 1,
    jml_saudara: r.jml_saudara ?? 0,
    cita_cita: r.cita_cita ?? "",
    hobi: r.hobi ?? "",

    // Step 3
    pmb_registration_type_id:
        r.pmb_registration_type_id ?? props.registrationTypes[0]?.id ?? "",
    tingkat_tujuan: r.tingkat_tujuan ?? "1",
    master_school_id: r.master_school_id ?? ("" as number | ""),
    asal_sekolah: r.asal_sekolah ?? "",
    no_ijazah_asal: r.no_ijazah_asal ?? "",
    no_akta_lahir: r.no_akta_lahir ?? "",

    // Step 4
    tempat_tinggal: r.tempat_tinggal ?? "Bersama Orang Tua",
    nama_tempat_tinggal: r.nama_tempat_tinggal ?? "",
    nsp_pesantren: r.nsp_pesantren ?? "",
    tinggal_provinsi: r.tinggal_provinsi ?? "",
    tinggal_kabupaten: r.tinggal_kabupaten ?? "",
    tinggal_kecamatan: r.tinggal_kecamatan ?? "",
    tinggal_desa: r.tinggal_desa ?? "",
    tinggal_dusun: r.tinggal_dusun ?? "",
    tinggal_alamat: r.tinggal_alamat ?? "",
    tinggal_rt: r.tinggal_rt ?? "",
    tinggal_rw: r.tinggal_rw ?? "",

    // Step 5
    ayah_hubungan: r.ayah_hubungan ?? "Ayah Kandung",
    ayah_nama: r.ayah_nama ?? "",
    ayah_status:
        r.ayah_status === "Masih Hidup" ? "Hidup" : (r.ayah_status ?? "Hidup"),
    ayah_nik: r.ayah_nik ?? "",
    ayah_tempat_lahir: r.ayah_tempat_lahir ?? "",
    ayah_tgl_lahir: r.ayah_tgl_lahir ?? "",
    ayah_pendidikan: r.ayah_pendidikan ?? "",
    ayah_pekerjaan: r.ayah_pekerjaan ?? "",
    ayah_penghasilan: r.ayah_penghasilan ?? "",
    ayah_hp: r.ayah_hp ?? r.ortu_hp ?? "",

    ibu_hubungan: r.ibu_hubungan ?? "Ibu Kandung",
    ibu_nama: r.ibu_nama ?? "",
    ibu_status:
        r.ibu_status === "Masih Hidup" ? "Hidup" : (r.ibu_status ?? "Hidup"),
    ibu_nik: r.ibu_nik ?? "",
    ibu_tempat_lahir: r.ibu_tempat_lahir ?? "",
    ibu_tgl_lahir: r.ibu_tgl_lahir ?? "",
    ibu_pendidikan: r.ibu_pendidikan ?? "",
    ibu_pekerjaan: r.ibu_pekerjaan ?? "",
    ibu_penghasilan: r.ibu_penghasilan ?? "",
    ibu_hp: r.ibu_hp ?? "",

    wali_nama: r.wali_nama ?? "",
    wali_nik: r.wali_nik ?? "",
    wali_tempat_lahir: r.wali_tempat_lahir ?? "",
    wali_tgl_lahir: r.wali_tgl_lahir ?? "",
    wali_pendidikan: r.wali_pendidikan ?? "",
    wali_pekerjaan: r.wali_pekerjaan ?? "",
    wali_penghasilan: r.wali_penghasilan ?? "",
    wali_hp: r.wali_hp ?? "",

    // Step 6
    status_pip: r.status_pip ?? "Tidak",
    no_kip: r.no_kip ?? "",
    bank_pip: r.bank_pip ?? "",
    rek_pip: r.rek_pip ?? "",
    nama_rek_pip: r.nama_rek_pip ?? "",

    status_pkh: r.status_pkh ?? "Tidak",
    no_pkh: r.no_pkh ?? "",
    bank_pkh: r.bank_pkh ?? "",
    rek_pkh: r.rek_pkh ?? "",
    nama_rek_pkh: r.nama_rek_pkh ?? "",

    status_kks: r.status_kks ?? "Tidak",
    no_kks: r.no_kks ?? "",
    bank_kks: r.bank_kks ?? "",
    rek_kks: r.rek_kks ?? "",
    nama_rek_kks: r.nama_rek_kks ?? "",

    tb: r.tb ?? ("" as number | ""),
    bb: r.bb ?? ("" as number | ""),
    lingkar_kepala: r.lingkar_kepala ?? ("" as number | ""),
    gol_darah: r.gol_darah ?? "Tidak Tahu",
    status_disabilitas: r.status_disabilitas ?? "Tidak",
    disabilitas:
        r.disabilitas && r.disabilitas !== "Tidak Ada" ? r.disabilitas : "",
    disabilitas_keterangan: r.disabilitas_keterangan ?? "",
});

// Preview Berkas (baik yang sudah tersimpan di server maupun file yang baru dipilih)
type DocField =
    | "foto"
    | "file_kk"
    | "file_ijazah_ra"
    | "file_akta"
    | "file_kip"
    | "file_pkh"
    | "file_kks";

const previews = ref<Record<DocField, { url: string | null; isPdf: boolean }>>({
    foto: { url: r.foto_url, isPdf: false },
    file_kk: {
        url: r.file_kk_url,
        isPdf: Boolean(r.file_kk_url?.toLowerCase().endsWith(".pdf")),
    },
    file_ijazah_ra: {
        url: r.file_ijazah_ra_url,
        isPdf: Boolean(r.file_ijazah_ra_url?.toLowerCase().endsWith(".pdf")),
    },
    file_akta: {
        url: r.file_akta_url,
        isPdf: Boolean(r.file_akta_url?.toLowerCase().endsWith(".pdf")),
    },
    file_kip: {
        url: r.file_kip_url,
        isPdf: Boolean(r.file_kip_url?.toLowerCase().endsWith(".pdf")),
    },
    file_pkh: {
        url: r.file_pkh_url,
        isPdf: Boolean(r.file_pkh_url?.toLowerCase().endsWith(".pdf")),
    },
    file_kks: {
        url: r.file_kks_url,
        isPdf: Boolean(r.file_kks_url?.toLowerCase().endsWith(".pdf")),
    },
});

const objectUrls: string[] = [];
const previewModal = ref<{
    open: boolean;
    title: string;
    url: string | null;
    isPdf: boolean;
}>({ open: false, title: "", url: null, isPdf: false });

const docCards: Array<{ field: DocField; label: string; hint: string }> = [
    {
        field: "file_kk",
        label: "Scan Kartu Keluarga (KK)",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
    {
        field: "file_ijazah_ra",
        label: "Scan Ijazah / SKL RA / TK",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
    {
        field: "file_akta",
        label: "Scan Akta Kelahiran",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
    {
        field: "file_kip",
        label: "Kartu PIP / KIP (Jika ada)",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
    {
        field: "file_pkh",
        label: "Kartu PKH (Jika ada)",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
    {
        field: "file_kks",
        label: "Kartu KKS (Jika ada)",
        hint: "Opsional · JPG/PNG/PDF maks 3 MB",
    },
];

function handleFileChange(field: DocField, event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const url = URL.createObjectURL(file);
    objectUrls.push(url);
    form[field] = file;
    previews.value[field] = {
        url,
        isPdf: file.type === "application/pdf",
    };
}

function openPreview(field: DocField, title: string) {
    const item = previews.value[field];
    if (!item.url) return;
    previewModal.value = {
        open: true,
        title,
        url: item.url,
        isPdf: item.isPdf,
    };
}

// Kondisional Step 3: Pindahan & Asal Sekolah
const isPindahan = computed(() => {
    const selected = props.registrationTypes.find(
        (t) => Number(t.id) === Number(form.pmb_registration_type_id),
    );
    return selected?.emis_mapping === "Pindahan";
});

const isManualSchool = computed(() => form.master_school_id === "");

// Kondisional Step 4: Tempat Tinggal & Tarik Alamat dari Step 2
const canCopyAddressFromStep2 = computed(() =>
    ["Bersama Orang Tua", "Bersama Wali"].includes(form.tempat_tinggal),
);

const institutionLabel = computed(() => {
    if (form.tempat_tinggal === "Pondok Pesantren")
        return "Nama Pondok Pesantren";
    if (form.tempat_tinggal === "Kos/Asrama") return "Nama Kos / Asrama";
    if (form.tempat_tinggal === "Panti Asuhan") return "Nama Panti Asuhan";
    return null;
});

function copyAddressFromStep2() {
    form.tinggal_provinsi = form.provinsi;
    form.tinggal_kabupaten = form.kabupaten;
    form.tinggal_kecamatan = form.kecamatan;
    form.tinggal_desa = form.desa;
    form.tinggal_dusun = form.dusun;
    form.tinggal_alamat = form.alamat_jalan;
    form.tinggal_rt = form.rt;
    form.tinggal_rw = form.rw;
    toast.success(
        "Alamat domisili berhasil ditarik dari Identitas Calon Siswa (Step 2).",
    );
}

// Kondisional Step 5: Wali
const showWaliSection = computed(() => form.tempat_tinggal === "Bersama Wali");

// Auto-jump ke step yang memiliki error validasi
function jumpToFirstErrorStep(errors: Record<string, string>) {
    const keys = Object.keys(errors);
    if (keys.some((k) => k.startsWith("file_") || k === "foto")) {
        currentStep.value = 1;
    } else if (
        keys.some((k) =>
            [
                "nama",
                "nik",
                "no_kk",
                "nisn",
                "tempat_lahir",
                "tgl_lahir",
                "jk",
                "agama",
                "kewarganegaraan",
                "asal_negara",
            ].includes(k),
        )
    ) {
        currentStep.value = 2;
    } else if (
        keys.some((k) =>
            [
                "pmb_registration_type_id",
                "tingkat_tujuan",
                "master_school_id",
                "asal_sekolah",
            ].includes(k),
        )
    ) {
        currentStep.value = 3;
    } else if (
        keys.some(
            (k) =>
                k === "tempat_tinggal" ||
                k === "nama_tempat_tinggal" ||
                k.startsWith("tinggal_"),
        )
    ) {
        currentStep.value = 4;
    } else if (
        keys.some(
            (k) =>
                k.startsWith("ayah_") ||
                k.startsWith("ibu_") ||
                k.startsWith("wali_"),
        )
    ) {
        currentStep.value = 5;
    } else {
        currentStep.value = 6;
    }
}

function submitForm() {
    form.post("/pmb/orang-tua/profil", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.foto = null;
            form.file_kk = null;
            form.file_ijazah_ra = null;
            form.file_akta = null;
            form.file_kip = null;
            form.file_pkh = null;
            form.file_kks = null;
            toast.success(
                "Seluruh data formulir & berkas PMB berhasil disimpan.",
            );
        },
        onError: (errors) => {
            jumpToFirstErrorStep(errors);
            toast.error(
                Object.values(errors)[0] ||
                    "Periksa kembali kolom wajib pada formulir.",
            );
        },
    });
}

onUnmounted(() => {
    objectUrls.forEach((u) => URL.revokeObjectURL(u));
});
</script>

<template>
    <Head :title="`Formulir PMB 6-Step — ${registration.nama}`" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Formulir Pendaftaran Calon Peserta Didik (PPMBM)"
            description="Lengkapi 6 bagian atribut lengkap standar EMIS 4.0 beserta unggahan pas foto 3x4 dan berkas pendukung."
        >
            <template #actions>
                <Link href="/pmb/orang-tua/dashboard" class="chip gap-1.5">
                    <ArrowLeft class="size-3.5" />
                    Kembali ke Dashboard
                </Link>
            </template>
        </PageHeader>

        <div
            v-if="isLocked"
            class="surface flex items-center gap-2.5 border-blue-500/40 bg-blue-500/10 p-4 text-xs font-semibold text-blue-700 dark:text-blue-300"
        >
            <AlertCircle class="size-4 shrink-0" />
            Data calon siswa sudah resmi masuk ke Buku Induk EMIS dan dikunci.
        </div>

        <!-- Stepper 6 Bagian (Persis Layout Form Siswa EMIS) -->
        <div class="surface flex gap-2 overflow-x-auto p-2">
            <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                class="rounded-lg px-3.5 py-2 text-xs font-semibold whitespace-nowrap transition-colors"
                :class="
                    currentStep === step.id
                        ? 'bg-emerald-600 text-white shadow-xs'
                        : 'text-muted-foreground hover:bg-muted'
                "
                @click="currentStep = step.id"
            >
                {{ step.label }}
            </button>
        </div>

        <form
            novalidate
            class="surface space-y-6 p-6 text-xs"
            @submit.prevent="submitForm"
        >
            <!-- ========================================================= -->
            <!-- STEP 1: PAS FOTO 3x4 & BERKAS PERSYARATAN (+ PREVIEW)     -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 1" class="space-y-5">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    1. Pas Foto 3x4 &amp; Berkas Persyaratan
                </h3>

                <!-- Upload Pas Foto 3x4 -->
                <div
                    class="flex flex-col items-center gap-4 rounded-xl border border-border/60 bg-muted/25 p-4 sm:flex-row"
                >
                    <div
                        class="flex h-36 w-28 shrink-0 flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-emerald-500/60 bg-card text-muted-foreground"
                    >
                        <img
                            v-if="previews.foto.url"
                            :src="previews.foto.url"
                            alt="Pas Foto 3x4"
                            class="h-full w-full object-cover"
                        />
                        <template v-else>
                            <Camera class="mb-1 size-5" />
                            <span class="text-[10px] font-bold">FOTO 3x4</span>
                        </template>
                    </div>
                    <div class="space-y-2 text-center sm:text-left">
                        <p class="text-sm font-bold">
                            Unggah Pas Foto Resmi Siswa (Rasio 3:4)
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Format JPG, PNG, atau WEBP (maksimal 2 MB). Foto
                            tampil otomatis di Kartu Bukti PMB, Buku Induk A4,
                            dan KTS.
                        </p>
                        <div
                            class="flex flex-wrap justify-center gap-2 sm:justify-start"
                        >
                            <label
                                v-if="!isLocked"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 font-semibold text-white hover:bg-emerald-700"
                            >
                                Pilih File Foto
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="handleFileChange('foto', $event)"
                                />
                            </label>
                            <button
                                v-if="previews.foto.url"
                                type="button"
                                class="chip gap-1.5"
                                @click="
                                    openPreview(
                                        'foto',
                                        'Pas Foto 3x4 Calon Siswa',
                                    )
                                "
                            >
                                <Eye class="size-3.5" />
                                Preview Foto
                            </button>
                        </div>
                        <p v-if="form.errors.foto" class="text-red-500">
                            {{ form.errors.foto }}
                        </p>
                    </div>
                </div>

                <!-- 6 Berkas Persyaratan + Tombol Preview -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        v-for="doc in docCards"
                        :key="doc.field"
                        class="flex flex-col justify-between gap-3 rounded-xl border border-border/70 bg-muted/15 p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold">{{ doc.label }}</p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ doc.hint }}
                                </p>
                            </div>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="
                                    previews[doc.field].url
                                        ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{
                                    previews[doc.field].url
                                        ? "Tersedia"
                                        : "Belum diunggah"
                                }}
                            </span>
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                :disabled="isLocked"
                                class="max-w-[230px] text-[11px] file:mr-2 file:rounded-md file:border-0 file:bg-emerald-600/15 file:px-2.5 file:py-1 file:font-semibold file:text-emerald-700 dark:file:text-emerald-300"
                                @change="handleFileChange(doc.field, $event)"
                            />
                            <button
                                v-if="previews[doc.field].url"
                                type="button"
                                class="chip gap-1 text-emerald-600 dark:text-emerald-400"
                                @click="openPreview(doc.field, doc.label)"
                            >
                                <Eye class="size-3.5" />
                                Preview
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 2: IDENTITAS CALON SISWA                             -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 2" class="space-y-5">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    2. Identitas Calon Siswa
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Pendaftaran (Otomatis)
                        </label>
                        <input
                            :value="registration.no_pendaftaran"
                            type="text"
                            disabled
                            class="field bg-muted/50 font-mono font-bold text-emerald-600"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Nama Lengkap Siswa
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            :disabled="isLocked"
                            class="field font-bold uppercase"
                            :class="{ 'border-red-500': form.errors.nama }"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-red-500">
                            {{ form.errors.nama }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NIK Siswa (16 Digit)
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nik"
                            type="text"
                            maxlength="16"
                            inputmode="numeric"
                            :disabled="isLocked"
                            class="field font-mono"
                            :class="{ 'border-red-500': form.errors.nik }"
                        />
                        <p v-if="form.errors.nik" class="mt-1 text-red-500">
                            {{ form.errors.nik }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Kartu Keluarga (16 Digit)
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.no_kk"
                            type="text"
                            maxlength="16"
                            inputmode="numeric"
                            :disabled="isLocked"
                            class="field font-mono"
                            :class="{ 'border-red-500': form.errors.no_kk }"
                        />
                        <p v-if="form.errors.no_kk" class="mt-1 text-red-500">
                            {{ form.errors.no_kk }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NISN (Jika ada)
                            </label>
                            <input
                                v-model="form.nisn"
                                type="text"
                                maxlength="10"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NIS (Jika ada)
                            </label>
                            <input
                                v-model="form.nis_lokal"
                                type="text"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tempat Lahir <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.tempat_lahir"
                            type="text"
                            :disabled="isLocked"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tanggal Lahir <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.tgl_lahir"
                            type="date"
                            :disabled="isLocked"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Kelamin <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.jk"
                            :disabled="isLocked"
                            class="field"
                        >
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Agama <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.agama"
                            :disabled="isLocked"
                            class="field"
                        >
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen</option>
                            <option value="Katolik">Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Konghucu">Konghucu</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kewarganegaraan <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.kewarganegaraan"
                            :disabled="isLocked"
                            class="field"
                        >
                            <option value="WNI">
                                WNI (Warga Negara Indonesia)
                            </option>
                            <option value="WNA">
                                WNA (Warga Negara Asing)
                            </option>
                        </select>
                    </div>
                    <div v-if="form.kewarganegaraan === 'WNA'">
                        <label class="mb-1.5 block font-semibold">
                            Asal Negara (WNA)
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.asal_negara"
                            type="text"
                            :disabled="isLocked"
                            placeholder="Contoh: Malaysia"
                            class="field border-emerald-500/70"
                        />
                        <p
                            v-if="form.errors.asal_negara"
                            class="mt-1 text-red-500"
                        >
                            {{ form.errors.asal_negara }}
                        </p>
                    </div>
                    <div v-else>
                        <label class="mb-1.5 block font-semibold">
                            Anak Ke- / Jumlah Saudara
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model.number="form.anak_ke"
                                type="number"
                                min="1"
                                :disabled="isLocked"
                                placeholder="Anak ke"
                                class="field"
                            />
                            <input
                                v-model.number="form.jml_saudara"
                                type="number"
                                min="0"
                                :disabled="isLocked"
                                placeholder="Jml Sdr"
                                class="field"
                            />
                        </div>
                    </div>
                </div>

                <!-- Wilayah & Alamat Calon Siswa -->
                <div class="space-y-3 border-t border-border/60 pt-4">
                    <p class="font-bold text-emerald-600 dark:text-emerald-400">
                        Alamat Sesuai Kartu Keluarga (Search Wilayah + Input
                        Manual)
                    </p>
                    <RegionSelector
                        v-model:provinsi="form.provinsi"
                        v-model:kabupaten="form.kabupaten"
                        v-model:kecamatan="form.kecamatan"
                        v-model:desa="form.desa"
                        v-model:dusun="form.dusun"
                        v-model:alamat="form.alamat_jalan"
                        v-model:rt="form.rt"
                        v-model:rw="form.rw"
                        :disabled="isLocked"
                    />
                </div>

                <!-- Anak ke (jika WNA), Cita-cita & Hobi -->
                <div
                    class="grid grid-cols-1 gap-4 border-t border-border/60 pt-4 md:grid-cols-2"
                >
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Cita-Cita
                        </label>
                        <SelectOrCustom
                            v-model="form.cita_cita"
                            :options="citaCitaOptions"
                            placeholder="-- Pilih Cita-Cita --"
                            custom-placeholder="Ketik cita-cita anak…"
                            :disabled="isLocked"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">Hobi</label>
                        <SelectOrCustom
                            v-model="form.hobi"
                            :options="hobiOptions"
                            placeholder="-- Pilih Hobi --"
                            custom-placeholder="Ketik hobi anak…"
                            :disabled="isLocked"
                        />
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 3: JENIS PENDAFTARAN & ASAL SEKOLAH                  -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 3" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    3. Jenis Pendaftaran &amp; Asal Sekolah
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Pendaftaran (Otomatis)
                        </label>
                        <input
                            :value="registration.no_pendaftaran"
                            type="text"
                            disabled
                            class="field bg-muted/50 font-mono font-bold text-emerald-600"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Pendaftaran
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.pmb_registration_type_id"
                            :disabled="isLocked"
                            class="field font-semibold"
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

                    <div v-if="isPindahan" class="md:col-span-2">
                        <label
                            class="mb-1.5 block font-semibold text-emerald-600"
                        >
                            Mendaftar Pindahan ke Kelas
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.tingkat_tujuan"
                            :disabled="isLocked"
                            class="field border-emerald-500/70 font-semibold"
                        >
                            <option value="1">Kelas 1 MI</option>
                            <option value="2">Kelas 2 MI</option>
                            <option value="3">Kelas 3 MI</option>
                            <option value="4">Kelas 4 MI</option>
                            <option value="5">Kelas 5 MI</option>
                            <option value="6">Kelas 6 MI</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Asal Sekolah (RA / TK / PAUD / SD / MI)
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.master_school_id"
                            :disabled="isLocked"
                            class="field"
                        >
                            <option value="">
                                -- Lainnya / Tidak Ada di Daftar (Ketik Manual)
                                --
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

                    <div v-if="isManualSchool">
                        <label class="mb-1.5 block font-semibold">
                            Ketik Nama Sekolah Asal
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.asal_sekolah"
                            type="text"
                            :disabled="isLocked"
                            placeholder="Contoh: RA Nurul Iman / Langsung dari Rumah"
                            class="field border-emerald-500/70 uppercase"
                        />
                        <p
                            v-if="form.errors.asal_sekolah"
                            class="mt-1 text-red-500"
                        >
                            {{ form.errors.asal_sekolah }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Surat Keterangan Lulus (Opsional)
                        </label>
                        <input
                            v-model="form.no_ijazah_asal"
                            type="text"
                            :disabled="isLocked"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Registrasi Akta Lahir (Opsional)
                        </label>
                        <input
                            v-model="form.no_akta_lahir"
                            type="text"
                            :disabled="isLocked"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 4: ALAMAT DOMISILI & PESANTREN                       -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 4" class="space-y-5">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    4. Alamat Tempat Tinggal &amp; Pesantren
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Tempat Tinggal
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.tempat_tinggal"
                            :disabled="isLocked"
                            class="field font-semibold"
                        >
                            <option value="Bersama Orang Tua">
                                Bersama Orang Tua
                            </option>
                            <option value="Pondok Pesantren">
                                Pondok Pesantren
                            </option>
                            <option value="Bersama Wali">Bersama Wali</option>
                            <option value="Kos/Asrama">Kos / Asrama</option>
                            <option value="Panti Asuhan">Panti Asuhan</option>
                        </select>
                    </div>

                    <!-- Opsi Tarik Data Alamat dari Step 2 -->
                    <div
                        v-if="canCopyAddressFromStep2 && !isLocked"
                        class="flex items-end"
                    >
                        <button
                            type="button"
                            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg border border-emerald-500/50 bg-emerald-500/10 px-4 font-bold text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-300"
                            @click="copyAddressFromStep2"
                        >
                            <Copy class="size-4" />
                            Tarik Alamat dari Identitas Calon Siswa (Step 2)
                        </button>
                    </div>

                    <!-- Nama Pesantren / Kos / Panti -->
                    <div v-if="institutionLabel">
                        <label class="mb-1.5 block font-semibold">
                            {{ institutionLabel }}
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nama_tempat_tinggal"
                            type="text"
                            :disabled="isLocked"
                            class="field border-emerald-500/70"
                        />
                        <p
                            v-if="form.errors.nama_tempat_tinggal"
                            class="mt-1 text-red-500"
                        >
                            {{ form.errors.nama_tempat_tinggal }}
                        </p>
                    </div>

                    <div v-if="form.tempat_tinggal === 'Pondok Pesantren'">
                        <label class="mb-1.5 block font-semibold">
                            NSP Pondok Pesantren (Opsional)
                        </label>
                        <input
                            v-model="form.nsp_pesantren"
                            type="text"
                            :disabled="isLocked"
                            class="field font-mono"
                        />
                    </div>
                </div>

                <RegionSelector
                    v-model:provinsi="form.tinggal_provinsi"
                    v-model:kabupaten="form.tinggal_kabupaten"
                    v-model:kecamatan="form.tinggal_kecamatan"
                    v-model:desa="form.tinggal_desa"
                    v-model:dusun="form.tinggal_dusun"
                    v-model:alamat="form.tinggal_alamat"
                    v-model:rt="form.tinggal_rt"
                    v-model:rw="form.tinggal_rw"
                    :disabled="isLocked"
                    :alamat-label="
                        institutionLabel
                            ? `Alamat Lengkap ${institutionLabel.replace('Nama ', '')}`
                            : 'Alamat Domisili Saat Ini'
                    "
                />
            </div>

            <!-- ========================================================= -->
            <!-- STEP 5: DATA ORANG TUA & WALI                             -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 5" class="space-y-6">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    5. Data Orang Tua &amp; Wali
                </h3>

                <!-- A. DATA AYAH -->
                <div
                    class="space-y-3 rounded-xl border border-border/60 bg-muted/15 p-4"
                >
                    <p class="font-bold text-emerald-600 dark:text-emerald-400">
                        A. Data Ayah
                    </p>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Hubungan dengan Ayah *
                            </label>
                            <select
                                v-model="form.ayah_hubungan"
                                :disabled="isLocked"
                                class="field"
                            >
                                <option value="Ayah Kandung">
                                    Ayah Kandung
                                </option>
                                <option value="Ayah Tiri">Ayah Tiri</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Nama Lengkap Ayah *
                            </label>
                            <input
                                v-model="form.ayah_nama"
                                type="text"
                                :disabled="isLocked"
                                class="field uppercase"
                            />
                            <p
                                v-if="form.errors.ayah_nama"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.ayah_nama }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Status Ayah *
                            </label>
                            <select
                                v-model="form.ayah_status"
                                :disabled="isLocked"
                                class="field"
                            >
                                <option value="Hidup">Hidup</option>
                                <option value="Meninggal">Meninggal</option>
                                <option value="Tidak Diketahui">
                                    Tidak Diketahui
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NIK Ayah (16 Digit)
                                <span
                                    v-if="form.ayah_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ayah_nik"
                                type="text"
                                maxlength="16"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                            <p
                                v-if="form.errors.ayah_nik"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.ayah_nik }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tempat Lahir Ayah
                                <span
                                    v-if="form.ayah_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ayah_tempat_lahir"
                                type="text"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tanggal Lahir Ayah
                                <span
                                    v-if="form.ayah_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ayah_tgl_lahir"
                                type="date"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pendidikan Terakhir Ayah *
                            </label>
                            <SelectOrCustom
                                v-model="form.ayah_pendidikan"
                                :options="pendidikanOptions"
                                placeholder="-- Pilih Pendidikan --"
                                custom-placeholder="Ketik pendidikan terakhir…"
                                :disabled="isLocked"
                                :error="form.errors.ayah_pendidikan"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pekerjaan Ayah *
                            </label>
                            <SelectOrCustom
                                v-model="form.ayah_pekerjaan"
                                :options="pekerjaanOptions"
                                placeholder="-- Pilih Pekerjaan --"
                                custom-placeholder="Ketik pekerjaan ayah…"
                                :disabled="isLocked"
                                :error="form.errors.ayah_pekerjaan"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Penghasilan Bulanan Ayah *
                            </label>
                            <SelectOrCustom
                                v-model="form.ayah_penghasilan"
                                :options="penghasilanOptions"
                                placeholder="-- Pilih Penghasilan --"
                                custom-placeholder="Ketik kisaran penghasilan…"
                                :disabled="isLocked"
                                :error="form.errors.ayah_penghasilan"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                No. WhatsApp / HP Ayah
                            </label>
                            <input
                                v-model="form.ayah_hp"
                                type="text"
                                :disabled="isLocked"
                                placeholder="08xxxxxxxxxx"
                                class="field font-mono"
                            />
                        </div>
                    </div>
                </div>

                <!-- B. DATA IBU -->
                <div
                    class="space-y-3 rounded-xl border border-border/60 bg-muted/15 p-4"
                >
                    <p class="font-bold text-emerald-600 dark:text-emerald-400">
                        B. Data Ibu
                    </p>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Hubungan dengan Ibu *
                            </label>
                            <select
                                v-model="form.ibu_hubungan"
                                :disabled="isLocked"
                                class="field"
                            >
                                <option value="Ibu Kandung">Ibu Kandung</option>
                                <option value="Ibu Tiri">Ibu Tiri</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Nama Lengkap Ibu *
                            </label>
                            <input
                                v-model="form.ibu_nama"
                                type="text"
                                :disabled="isLocked"
                                class="field uppercase"
                            />
                            <p
                                v-if="form.errors.ibu_nama"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.ibu_nama }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Status Ibu *
                            </label>
                            <select
                                v-model="form.ibu_status"
                                :disabled="isLocked"
                                class="field"
                            >
                                <option value="Hidup">Hidup</option>
                                <option value="Meninggal">Meninggal</option>
                                <option value="Tidak Diketahui">
                                    Tidak Diketahui
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NIK Ibu (16 Digit)
                                <span
                                    v-if="form.ibu_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ibu_nik"
                                type="text"
                                maxlength="16"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                            <p
                                v-if="form.errors.ibu_nik"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.ibu_nik }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tempat Lahir Ibu
                                <span
                                    v-if="form.ibu_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ibu_tempat_lahir"
                                type="text"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tanggal Lahir Ibu
                                <span
                                    v-if="form.ibu_status === 'Hidup'"
                                    class="text-red-500"
                                    >*</span
                                >
                            </label>
                            <input
                                v-model="form.ibu_tgl_lahir"
                                type="date"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pendidikan Terakhir Ibu *
                            </label>
                            <SelectOrCustom
                                v-model="form.ibu_pendidikan"
                                :options="pendidikanOptions"
                                placeholder="-- Pilih Pendidikan --"
                                custom-placeholder="Ketik pendidikan terakhir…"
                                :disabled="isLocked"
                                :error="form.errors.ibu_pendidikan"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pekerjaan Ibu *
                            </label>
                            <SelectOrCustom
                                v-model="form.ibu_pekerjaan"
                                :options="pekerjaanOptions"
                                placeholder="-- Pilih Pekerjaan --"
                                custom-placeholder="Ketik pekerjaan ibu…"
                                :disabled="isLocked"
                                :error="form.errors.ibu_pekerjaan"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Penghasilan Bulanan Ibu *
                            </label>
                            <SelectOrCustom
                                v-model="form.ibu_penghasilan"
                                :options="penghasilanOptions"
                                placeholder="-- Pilih Penghasilan --"
                                custom-placeholder="Ketik kisaran penghasilan…"
                                :disabled="isLocked"
                                :error="form.errors.ibu_penghasilan"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block font-semibold">
                                No. WhatsApp / HP Ibu
                            </label>
                            <input
                                v-model="form.ibu_hp"
                                type="text"
                                :disabled="isLocked"
                                placeholder="08xxxxxxxxxx"
                                class="field font-mono"
                            />
                        </div>
                    </div>
                </div>

                <!-- C. DATA WALI (Wajib & Tampil saat Jenis Tempat Tinggal = Bersama Wali) -->
                <div
                    v-if="showWaliSection"
                    class="space-y-3 rounded-xl border-2 border-emerald-500/40 bg-emerald-500/5 p-4"
                >
                    <p class="font-bold text-emerald-600 dark:text-emerald-400">
                        C. Data Wali (Wajib diisi karena siswa tinggal Bersama
                        Wali)
                    </p>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Nama Lengkap Wali *
                            </label>
                            <input
                                v-model="form.wali_nama"
                                type="text"
                                :disabled="isLocked"
                                class="field uppercase"
                            />
                            <p
                                v-if="form.errors.wali_nama"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.wali_nama }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NIK Wali (16 Digit) *
                            </label>
                            <input
                                v-model="form.wali_nik"
                                type="text"
                                maxlength="16"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                            <p
                                v-if="form.errors.wali_nik"
                                class="mt-1 text-red-500"
                            >
                                {{ form.errors.wali_nik }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                No. WhatsApp / HP Wali
                            </label>
                            <input
                                v-model="form.wali_hp"
                                type="text"
                                :disabled="isLocked"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tempat Lahir Wali
                            </label>
                            <input
                                v-model="form.wali_tempat_lahir"
                                type="text"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Tanggal Lahir Wali
                            </label>
                            <input
                                v-model="form.wali_tgl_lahir"
                                type="date"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pendidikan Terakhir Wali
                            </label>
                            <SelectOrCustom
                                v-model="form.wali_pendidikan"
                                :options="pendidikanOptions"
                                placeholder="-- Pilih Pendidikan --"
                                :disabled="isLocked"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Pekerjaan Wali *
                            </label>
                            <SelectOrCustom
                                v-model="form.wali_pekerjaan"
                                :options="pekerjaanOptions"
                                placeholder="-- Pilih Pekerjaan --"
                                :disabled="isLocked"
                                :error="form.errors.wali_pekerjaan"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Penghasilan Bulanan Wali *
                            </label>
                            <SelectOrCustom
                                v-model="form.wali_penghasilan"
                                :options="penghasilanOptions"
                                placeholder="-- Pilih Penghasilan --"
                                :disabled="isLocked"
                                :error="form.errors.wali_penghasilan"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 6: BANTUAN SOSIAL (PIP / PKH / KKS) & KESEHATAN      -->
            <!-- ========================================================= -->
            <div v-show="currentStep === 6" class="space-y-6">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-600 dark:text-emerald-400"
                >
                    6. Program Bantuan Sosial (PIP / PKH / KKS) &amp; Kesehatan
                </h3>

                <!-- PIP -->
                <div
                    class="grid grid-cols-1 gap-4 rounded-xl border border-border/60 bg-muted/15 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Penerima PIP *
                        </label>
                        <select
                            v-model="form.status_pip"
                            :disabled="isLocked"
                            class="field font-semibold"
                        >
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor KIP
                        </label>
                        <input
                            v-model="form.no_kip"
                            type="text"
                            :disabled="isLocked || form.status_pip !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                        <p v-if="form.errors.no_kip" class="mt-1 text-red-500">
                            {{ form.errors.no_kip }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Bank PIP
                        </label>
                        <SelectOrCustom
                            v-model="form.bank_pip"
                            :options="bankOptions"
                            placeholder="-- Pilih Bank --"
                            custom-placeholder="Ketik nama bank…"
                            :disabled="isLocked || form.status_pip !== 'Ya'"
                            :error="form.errors.bank_pip"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Rekening PIP
                        </label>
                        <input
                            v-model="form.rek_pip"
                            type="text"
                            :disabled="isLocked || form.status_pip !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Atas Nama Rekening PIP
                        </label>
                        <input
                            v-model="form.nama_rek_pip"
                            type="text"
                            :disabled="isLocked || form.status_pip !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- PKH -->
                <div
                    class="grid grid-cols-1 gap-4 rounded-xl border border-border/60 bg-muted/15 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Penerima PKH *
                        </label>
                        <select
                            v-model="form.status_pkh"
                            :disabled="isLocked"
                            class="field font-semibold"
                        >
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor PKH
                        </label>
                        <input
                            v-model="form.no_pkh"
                            type="text"
                            :disabled="isLocked || form.status_pkh !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                        <p v-if="form.errors.no_pkh" class="mt-1 text-red-500">
                            {{ form.errors.no_pkh }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Bank PKH
                        </label>
                        <SelectOrCustom
                            v-model="form.bank_pkh"
                            :options="bankOptions"
                            placeholder="-- Pilih Bank --"
                            custom-placeholder="Ketik nama bank…"
                            :disabled="isLocked || form.status_pkh !== 'Ya'"
                            :error="form.errors.bank_pkh"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Rekening PKH
                        </label>
                        <input
                            v-model="form.rek_pkh"
                            type="text"
                            :disabled="isLocked || form.status_pkh !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Atas Nama Rekening PKH
                        </label>
                        <input
                            v-model="form.nama_rek_pkh"
                            type="text"
                            :disabled="isLocked || form.status_pkh !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- KKS -->
                <div
                    class="grid grid-cols-1 gap-4 rounded-xl border border-border/60 bg-muted/15 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Penerima KKS *
                        </label>
                        <select
                            v-model="form.status_kks"
                            :disabled="isLocked"
                            class="field font-semibold"
                        >
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor KKS
                        </label>
                        <input
                            v-model="form.no_kks"
                            type="text"
                            :disabled="isLocked || form.status_kks !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                        <p v-if="form.errors.no_kks" class="mt-1 text-red-500">
                            {{ form.errors.no_kks }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Bank KKS
                        </label>
                        <SelectOrCustom
                            v-model="form.bank_kks"
                            :options="bankOptions"
                            placeholder="-- Pilih Bank --"
                            custom-placeholder="Ketik nama bank…"
                            :disabled="isLocked || form.status_kks !== 'Ya'"
                            :error="form.errors.bank_kks"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Rekening KKS
                        </label>
                        <input
                            v-model="form.rek_kks"
                            type="text"
                            :disabled="isLocked || form.status_kks !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Atas Nama Rekening KKS
                        </label>
                        <input
                            v-model="form.nama_rek_kks"
                            type="text"
                            :disabled="isLocked || form.status_kks !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- Kesehatan & Disabilitas -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tinggi (cm) / Berat (kg) / Lingkar Kepala (cm)
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="form.tb"
                                type="number"
                                placeholder="TB"
                                :disabled="isLocked"
                                class="field"
                            />
                            <input
                                v-model="form.bb"
                                type="number"
                                placeholder="BB"
                                :disabled="isLocked"
                                class="field"
                            />
                            <input
                                v-model="form.lingkar_kepala"
                                type="number"
                                placeholder="LK"
                                :disabled="isLocked"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Golongan Darah
                        </label>
                        <select
                            v-model="form.gol_darah"
                            :disabled="isLocked"
                            class="field"
                        >
                            <option value="Tidak Tahu">Tidak Tahu</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kebutuhan Khusus / Disabilitas *
                        </label>
                        <select
                            v-model="form.status_disabilitas"
                            :disabled="isLocked"
                            class="field font-semibold"
                        >
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>

                    <template v-if="form.status_disabilitas === 'Ya'">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Jenis Disabilitas *
                            </label>
                            <SelectOrCustom
                                v-model="form.disabilitas"
                                :options="disabilitasOptions"
                                placeholder="-- Pilih Jenis Disabilitas --"
                                custom-placeholder="Ketik jenis kebutuhan khusus…"
                                :disabled="isLocked"
                                :error="form.errors.disabilitas"
                            />
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1.5 block font-semibold">
                                Keterangan Tambahan Disabilitas
                            </label>
                            <input
                                v-model="form.disabilitas_keterangan"
                                type="text"
                                :disabled="isLocked"
                                placeholder="Jelaskan kebutuhan pendampingan di kelas jika ada…"
                                class="field"
                            />
                        </div>
                    </template>
                </div>
            </div>

            <!-- Navigasi Step & Tombol Simpan -->
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t border-border/60 pt-4"
            >
                <button
                    type="button"
                    :disabled="currentStep === 1"
                    class="chip gap-1 disabled:opacity-40"
                    @click="currentStep = Math.max(1, currentStep - 1)"
                >
                    <ChevronLeft class="size-4" />
                    Sebelumnya
                </button>

                <div class="flex items-center gap-2">
                    <button
                        v-if="currentStep < 6"
                        type="button"
                        class="inline-flex h-9 items-center gap-1 rounded-lg bg-foreground px-4 text-xs font-semibold text-background hover:opacity-90"
                        @click="currentStep = Math.min(6, currentStep + 1)"
                    >
                        Selanjutnya
                        <ChevronRight class="size-4" />
                    </button>

                    <button
                        v-if="!isLocked"
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                    >
                        <Save class="size-4" />
                        {{
                            form.processing
                                ? "Menyimpan…"
                                : "Simpan Data Formulir"
                        }}
                    </button>
                </div>
            </div>
        </form>

        <!-- MODAL PREVIEW BERKAS & PAS FOTO -->
        <Dialog v-model:open="previewModal.open">
            <DialogContent class="max-w-3xl">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-sm">
                        <FileText class="size-4 text-emerald-600" />
                        {{ previewModal.title }}
                    </DialogTitle>
                </DialogHeader>

                <div
                    class="max-h-[75vh] overflow-auto rounded-lg bg-muted/40 p-2"
                >
                    <iframe
                        v-if="previewModal.isPdf && previewModal.url"
                        :src="previewModal.url"
                        class="h-[65vh] w-full rounded border border-border"
                    />
                    <img
                        v-else-if="previewModal.url"
                        :src="previewModal.url"
                        :alt="previewModal.title"
                        class="mx-auto max-h-[68vh] rounded object-contain"
                    />
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
