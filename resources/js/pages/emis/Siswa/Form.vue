<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
    ArrowLeft,
    Camera,
    ChevronLeft,
    ChevronRight,
    Copy,
    Eye,
    FileText,
    Save,
    Trash2,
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
import type { RombelOption, SchoolOption, StudentItem } from "@/types/emis";

const props = defineProps<{
    student: StudentItem | null;
    rombels: RombelOption[];
    schools: SchoolOption[];
    initialJenisPendaftaran: string;
    initialStep: number;
}>();

const isEdit = computed(() => props.student !== null);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Data Induk Siswa MI", href: "/emis/siswa" },
            { title: "Formulir Siswa EMIS", href: "#" },
        ],
    },
});

const currentStep = ref(props.initialStep || 1);

const steps = [
    { id: 1, label: "1. Foto, Berkas & Identitas" },
    { id: 2, label: "2. Rombel MI & Asal Sekolah" },
    { id: 3, label: "3. Domisili & Pesantren" },
    { id: 4, label: "4. Orang Tua & Wali" },
    { id: 5, label: "5. Bantuan & Kesehatan" },
    { id: 6, label: "6. Keluar & Ijazah MI" },
];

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
    "SMA/Sederajat",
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
    "Petani/Peternak",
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
const jarakOptions = [
    "Kurang dari 1 km",
    "Kurang dari 5 km",
    "1 - 3 km",
    "3 - 5 km",
    "5 - 10 km",
    "Lebih dari 10 km",
];
const transportasiOptions = [
    "Jalan Kaki",
    "Sepeda",
    "Sepeda Motor / Antar Jemput",
    "Angkutan Umum",
    "Ojek",
    "Kendaraan Pribadi",
];
const waktuTempuhOptions = [
    "1 - 10 Menit",
    "10 - 19 Menit",
    "20 - 29 Menit",
    "30 - 59 Menit",
    "Lebih dari 1 Jam",
];

function splitLegacyTtl(ttl: string | null | undefined): {
    tempat: string;
    tgl: string;
} {
    if (!ttl) return { tempat: "", tgl: "" };
    const match = ttl.match(/^(.*?)[,\s]+(\d{4}-\d{2}-\d{2})$/);
    if (match) {
        return { tempat: match[1].trim(), tgl: match[2] };
    }
    return { tempat: ttl.trim(), tgl: "" };
}

const s = props.student;
const parsedAyahTtl = splitLegacyTtl(s?.ayah_ttl);
const parsedIbuTtl = splitLegacyTtl(s?.ibu_ttl);
const defaultRombel = s?.rombel ?? props.rombels[0]?.kode ?? "1-A";
const initialTempatTinggal =
    s?.tempat_tinggal === "Wali"
        ? "Bersama Wali"
        : (s?.tempat_tinggal ?? "Bersama Orang Tua");
const initialHasDisability =
    s?.status_disabilitas === "Ya" ||
    (Boolean(s?.disabilitas) && s?.disabilitas !== "Tidak Ada");

const form = useForm({
    _method: isEdit.value ? "PUT" : "POST",

    // Step 1: Foto, Berkas & Identitas
    foto: null as File | null,
    remove_foto: false,
    file_kk: null as File | null,
    file_ijazah_ra: null as File | null,
    file_akta: null as File | null,
    file_kip: null as File | null,
    file_pkh: null as File | null,
    file_kks: null as File | null,

    nama: s?.nama ?? "",
    jk: s?.jk ?? "L",
    nisn: s?.nisn ?? "",
    nik: s?.nik ?? "",
    no_kk: s?.no_kk ?? "",
    nis_lokal: s?.nis_lokal ?? "",
    tempat_lahir: s?.tempat_lahir ?? "",
    tgl_lahir: s?.tgl_lahir ?? "",
    agama: s?.agama ?? "Islam",
    kewarganegaraan: s?.kewarganegaraan ?? "WNI",
    asal_negara: s?.asal_negara ?? "",
    anak_ke: s?.anak_ke ?? 1,
    jml_saudara: s?.jml_saudara ?? 0,
    hp_siswa: s?.hp_siswa ?? "",
    cita_cita: s?.cita_cita ?? "",
    hobi: s?.hobi ?? "",
    provinsi: s?.provinsi ?? "JAWA BARAT",
    kabupaten: s?.kabupaten ?? "KABUPATEN CIAMIS",
    kecamatan: s?.kecamatan ?? "PANJALU",
    desa: s?.desa ?? "MAPARAH",
    dusun: s?.dusun ?? "",
    alamat_jalan: s?.alamat_jalan ?? "",
    rt: s?.rt ?? "",
    rw: s?.rw ?? "",
    kode_pos: s?.kode_pos ?? "46264",

    // Step 2: Rombel MI & Asal Sekolah
    tingkat: s?.tingkat ?? "1",
    rombel: defaultRombel,
    rombel_masuk: s?.rombel_masuk ?? defaultRombel,
    tgl_masuk: s?.tgl_masuk ?? "",
    jenis_pendaftaran: s?.jenis_pendaftaran ?? props.initialJenisPendaftaran,
    status_siswa: s?.status_siswa ?? "Aktif",
    master_school_id: s?.master_school_id ?? ("" as number | ""),
    asal_sekolah: s?.asal_sekolah ?? "",
    npsn_asal: s?.npsn_asal ?? "",
    no_ijazah_asal: s?.no_ijazah_asal ?? "",
    no_un_sebelumnya: s?.no_un_sebelumnya ?? "",

    // Step 3: Domisili, Pesantren & Transportasi
    tempat_tinggal: initialTempatTinggal,
    nama_pondok: s?.nama_pondok ?? "",
    nsp_pesantren: s?.nsp_pesantren ?? "",
    tinggal_provinsi: s?.tinggal_provinsi ?? "",
    tinggal_kabupaten: s?.tinggal_kabupaten ?? "",
    tinggal_kecamatan: s?.tinggal_kecamatan ?? "",
    tinggal_desa: s?.tinggal_desa ?? "",
    tinggal_dusun: s?.tinggal_dusun ?? "",
    tinggal_alamat: s?.tinggal_alamat ?? "",
    tinggal_rt: s?.tinggal_rt ?? "",
    tinggal_rw: s?.tinggal_rw ?? "",
    jarak: s?.jarak ?? "Kurang dari 5 km",
    transportasi: s?.transportasi ?? "Jalan Kaki",
    waktu_tempuh: s?.waktu_tempuh ?? "1 - 10 Menit",

    // Step 4: Orang Tua & Wali
    ayah_hubungan: s?.ayah_hubungan ?? "Ayah Kandung",
    ayah_nama: s?.ayah_nama ?? "",
    ayah_status: s?.ayah_status ?? "Masih Hidup",
    ayah_nik: s?.ayah_nik ?? "",
    ayah_tempat_lahir: s?.ayah_tempat_lahir ?? parsedAyahTtl.tempat,
    ayah_tgl_lahir: s?.ayah_tgl_lahir ?? parsedAyahTtl.tgl,
    ayah_ttl: s?.ayah_ttl ?? "",
    ayah_pendidikan: s?.ayah_pendidikan ?? "SMA/Sederajat",
    ayah_pekerjaan: s?.ayah_pekerjaan ?? "Petani/Peternak",
    ayah_penghasilan:
        s?.ayah_penghasilan ?? "Rp 1.000.000 - Rp 1.999.999",
    ayah_hp: s?.ayah_hp ?? s?.ortu_hp ?? "",

    ibu_hubungan: s?.ibu_hubungan ?? "Ibu Kandung",
    ibu_nama: s?.ibu_nama ?? "",
    ibu_status: s?.ibu_status ?? "Masih Hidup",
    ibu_nik: s?.ibu_nik ?? "",
    ibu_tempat_lahir: s?.ibu_tempat_lahir ?? parsedIbuTtl.tempat,
    ibu_tgl_lahir: s?.ibu_tgl_lahir ?? parsedIbuTtl.tgl,
    ibu_ttl: s?.ibu_ttl ?? "",
    ibu_pendidikan: s?.ibu_pendidikan ?? "SMA/Sederajat",
    ibu_pekerjaan: s?.ibu_pekerjaan ?? "Ibu Rumah Tangga",
    ibu_penghasilan: s?.ibu_penghasilan ?? "Tidak Berpenghasilan",
    ibu_hp: s?.ibu_hp ?? "",
    ortu_hp: s?.ortu_hp ?? "",

    wali_nama: s?.wali_nama ?? "",
    wali_nik: s?.wali_nik ?? "",
    wali_tempat_lahir: s?.wali_tempat_lahir ?? "",
    wali_tgl_lahir: s?.wali_tgl_lahir ?? "",
    wali_pendidikan: s?.wali_pendidikan ?? "",
    wali_pekerjaan: s?.wali_pekerjaan ?? "",
    wali_penghasilan: s?.wali_penghasilan ?? "",
    wali_hubungan: s?.wali_hubungan ?? "",
    wali_hp: s?.wali_hp ?? "",

    // Step 5: Bantuan & Kesehatan
    status_pip: s?.status_pip ?? "Tidak",
    no_kip: s?.no_kip ?? "",
    bank_pip: s?.bank_pip ?? "",
    rek_pip: s?.rek_pip ?? "",
    nama_rek_pip: s?.nama_rek_pip ?? "",
    status_pkh: s?.status_pkh ?? "Tidak",
    no_pkh: s?.no_pkh ?? "",
    bank_pkh: s?.bank_pkh ?? "",
    rek_pkh: s?.rek_pkh ?? "",
    nama_rek_pkh: s?.nama_rek_pkh ?? "",
    status_kks: s?.status_kks ?? "Tidak",
    no_kks: s?.no_kks ?? "",
    bank_kks: s?.bank_kks ?? "",
    rek_kks: s?.rek_kks ?? "",
    nama_rek_kks: s?.nama_rek_kks ?? "",
    tb: s?.tb ?? ("" as number | ""),
    bb: s?.bb ?? ("" as number | ""),
    lingkar_kepala: s?.lingkar_kepala ?? ("" as number | ""),
    gol_darah: s?.gol_darah ?? "Tidak Tahu",
    status_disabilitas: initialHasDisability ? "Ya" : "Tidak",
    disabilitas:
        s?.disabilitas && s.disabilitas !== "Tidak Ada" ? s.disabilitas : "",
    disabilitas_keterangan: s?.disabilitas_keterangan ?? "",

    // Step 6: Keluar & Ijazah MI
    keluar_dari_madrasah: s?.keluar_dari_madrasah ?? "Masih Aktif",
    tgl_keluar: s?.tgl_keluar ?? "",
    no_seri_ijazah_madrasah: s?.no_seri_ijazah_madrasah ?? "",
    sekolah_tujuan: s?.sekolah_tujuan ?? "",
    keterangan_keluar: s?.keterangan_keluar ?? "",
});

type DocField =
    | "foto"
    | "file_kk"
    | "file_ijazah_ra"
    | "file_akta"
    | "file_kip"
    | "file_pkh"
    | "file_kks";

const previews = ref<Record<DocField, { url: string | null; isPdf: boolean }>>({
    foto: { url: s?.foto_url ?? null, isPdf: false },
    file_kk: {
        url: s?.file_kk_url ?? null,
        isPdf: Boolean(s?.file_kk_url?.toLowerCase().endsWith(".pdf")),
    },
    file_ijazah_ra: {
        url: s?.file_ijazah_ra_url ?? null,
        isPdf: Boolean(s?.file_ijazah_ra_url?.toLowerCase().endsWith(".pdf")),
    },
    file_akta: {
        url: s?.file_akta_url ?? null,
        isPdf: Boolean(s?.file_akta_url?.toLowerCase().endsWith(".pdf")),
    },
    file_kip: {
        url: s?.file_kip_url ?? null,
        isPdf: Boolean(s?.file_kip_url?.toLowerCase().endsWith(".pdf")),
    },
    file_pkh: {
        url: s?.file_pkh_url ?? null,
        isPdf: Boolean(s?.file_pkh_url?.toLowerCase().endsWith(".pdf")),
    },
    file_kks: {
        url: s?.file_kks_url ?? null,
        isPdf: Boolean(s?.file_kks_url?.toLowerCase().endsWith(".pdf")),
    },
});

const docCards: Array<{ field: Exclude<DocField, "foto">; label: string }> = [
    { field: "file_kk", label: "Scan Kartu Keluarga (KK)" },
    { field: "file_ijazah_ra", label: "Scan Ijazah / SKL RA / TK" },
    { field: "file_akta", label: "Scan Akta Kelahiran" },
    { field: "file_kip", label: "Kartu PIP / KIP" },
    { field: "file_pkh", label: "Kartu PKH" },
    { field: "file_kks", label: "Kartu KKS" },
];

const previewModal = ref<{
    open: boolean;
    title: string;
    url: string | null;
    isPdf: boolean;
}>({
    open: false,
    title: "",
    url: null,
    isPdf: false,
});

const objectUrls: string[] = [];

const matchingRombels = computed(() =>
    props.rombels.filter((r) => r.tingkat === form.tingkat),
);

const otherRombels = computed(() =>
    props.rombels.filter((r) => r.tingkat !== form.tingkat),
);

const canCopyAddressFromStep1 = computed(() =>
    ["Bersama Orang Tua", "Bersama Wali"].includes(form.tempat_tinggal),
);

function handleFileChange(field: DocField, event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const url = URL.createObjectURL(file);
    objectUrls.push(url);
    form[field] = file;
    if (field === "foto") {
        form.remove_foto = false;
    }
    previews.value[field] = { url, isPdf: file.type === "application/pdf" };
    input.value = "";
}

function removeFoto() {
    form.foto = null;
    form.remove_foto = true;
    previews.value.foto = { url: null, isPdf: false };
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

function onTingkatChange() {
    const firstMatch = matchingRombels.value[0];
    if (firstMatch) {
        form.rombel = firstMatch.kode;
    }
}

function onRombelChange() {
    const found = props.rombels.find((r) => r.kode === form.rombel);
    if (found) {
        form.tingkat = found.tingkat;
    }
}

function onMasterSchoolChange() {
    const selected = props.schools.find(
        (item) => Number(item.id) === Number(form.master_school_id),
    );
    if (selected) {
        form.asal_sekolah = selected.nama_sekolah;
        form.npsn_asal = selected.npsn ?? "";
    }
}

function copyAddressFromStep1() {
    form.tinggal_provinsi = form.provinsi;
    form.tinggal_kabupaten = form.kabupaten;
    form.tinggal_kecamatan = form.kecamatan;
    form.tinggal_desa = form.desa;
    form.tinggal_dusun = form.dusun;
    form.tinggal_alamat = form.alamat_jalan;
    form.tinggal_rt = form.rt;
    form.tinggal_rw = form.rw;
    toast.success("Alamat domisili disalin dari Alamat Identitas (Step 1).");
}

function syncKeluarKeStatus() {
    const alasan = form.keluar_dari_madrasah;
    if (alasan === "Masih Aktif") form.status_siswa = "Aktif";
    else if (alasan === "Lulus") form.status_siswa = "Lulus";
    else if (alasan === "Putus Sekolah") form.status_siswa = "Putus Sekolah";
    else form.status_siswa = "Mutasi Keluar";
}

function jumpToFirstErrorStep(errors: Record<string, string>) {
    const keys = Object.keys(errors);
    const step1 = [
        "foto",
        "file_kk",
        "file_ijazah_ra",
        "file_akta",
        "file_kip",
        "file_pkh",
        "file_kks",
        "nama",
        "nisn",
        "nik",
        "no_kk",
        "nis_lokal",
        "jk",
        "tempat_lahir",
        "tgl_lahir",
        "agama",
        "kewarganegaraan",
        "asal_negara",
        "provinsi",
        "kabupaten",
        "kecamatan",
        "desa",
        "dusun",
        "alamat_jalan",
        "kode_pos",
    ];
    const step2 = [
        "tingkat",
        "rombel",
        "rombel_masuk",
        "status_siswa",
        "tgl_masuk",
        "jenis_pendaftaran",
        "master_school_id",
        "asal_sekolah",
        "npsn_asal",
        "no_ijazah_asal",
        "no_un_sebelumnya",
    ];
    const step3 = [
        "tempat_tinggal",
        "nama_pondok",
        "nsp_pesantren",
        "tinggal_provinsi",
        "tinggal_kabupaten",
        "tinggal_kecamatan",
        "tinggal_desa",
        "tinggal_dusun",
        "tinggal_alamat",
        "jarak",
        "transportasi",
        "waktu_tempuh",
    ];
    const step4 = [
        "ayah_nama",
        "ayah_nik",
        "ayah_hp",
        "ibu_nama",
        "ibu_nik",
        "ibu_hp",
        "ortu_hp",
        "wali_nama",
        "wali_nik",
        "wali_hp",
    ];
    const step5 = [
        "status_pip",
        "no_kip",
        "bank_pip",
        "rek_pip",
        "status_pkh",
        "no_pkh",
        "status_kks",
        "no_kks",
        "tb",
        "bb",
        "lingkar_kepala",
        "disabilitas",
    ];

    if (keys.some((k) => step1.includes(k))) currentStep.value = 1;
    else if (keys.some((k) => step2.includes(k))) currentStep.value = 2;
    else if (keys.some((k) => step3.includes(k))) currentStep.value = 3;
    else if (keys.some((k) => step4.includes(k))) currentStep.value = 4;
    else if (keys.some((k) => step5.includes(k))) currentStep.value = 5;
    else currentStep.value = 6;
}

function submitForm() {
    if (!form.ortu_hp) {
        form.ortu_hp = form.ayah_hp || form.ibu_hp || form.wali_hp || "";
    }

    const url =
        isEdit.value && props.student
            ? `/emis/siswa/${props.student.id}`
            : "/emis/siswa";

    form.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            toast.success(
                isEdit.value
                    ? "Data siswa berhasil diperbarui."
                    : "Data siswa baru berhasil ditambahkan.",
            );
        },
        onError: (errors) => {
            jumpToFirstErrorStep(errors);
            const firstMsg = Object.values(errors)[0];
            toast.error(firstMsg || "Periksa kembali isian formulir siswa.");
        },
    });
}

onUnmounted(() => {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
});
</script>

<template>
    <Head
        :title="
            isEdit
                ? `Edit Siswa - ${student?.nama}`
                : 'Formulir Tambah Siswa MI (EMIS 4.0)'
        "
    />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="
                isEdit
                    ? `Edit Data Siswa MI: ${student?.nama}`
                    : 'Formulir Tambah Siswa MI (EMIS 4.0)'
            "
            description="Format isian terstandar sinkron PMB & EMIS 4.0 lengkap dengan atribut Rombel, Asal Sekolah, Wilayah, & Riwayat Ijazah MI."
        >
            <template #actions>
                <Link href="/emis/siswa" class="chip gap-1.5">
                    <ArrowLeft class="size-3.5" />
                    Kembali ke Daftar Siswa
                </Link>
            </template>
        </PageHeader>

        <!-- Stepper 6 Bagian -->
        <div class="surface flex gap-2 overflow-x-auto p-2">
            <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                class="rounded-lg px-3 py-2 text-xs font-medium whitespace-nowrap transition-colors"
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
            <!-- STEP 1: FOTO, BERKAS & IDENTITAS DIRI -->
            <div v-show="currentStep === 1" class="space-y-5">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    1. Pas Foto 3x4, Berkas &amp; Identitas Diri Siswa
                </h3>

                <!-- Pas Foto 3x4 -->
                <div
                    class="flex flex-col items-center gap-4 rounded-xl border border-border/60 bg-muted/30 p-4 sm:flex-row"
                >
                    <div
                        class="flex h-32 w-24 shrink-0 flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-emerald-500/60 bg-card text-muted-foreground"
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
                        <p class="font-semibold">
                            Unggah Pas Foto Resmi Siswa (Rasio 3:4)
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Format JPG, PNG, atau WEBP (maksimal 2 MB). Foto
                            tampil otomatis di Buku Induk A4 &amp; KTS.
                        </p>
                        <div
                            class="flex flex-wrap justify-center gap-2 sm:justify-start"
                        >
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700"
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
                                @click="openPreview('foto', 'Pas Foto 3x4')"
                            >
                                <Eye class="size-3.5" />
                                Preview
                            </button>
                            <button
                                v-if="previews.foto.url"
                                type="button"
                                class="chip gap-1 text-red-600"
                                @click="removeFoto"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus Foto
                            </button>
                        </div>
                        <p v-if="form.errors.foto" class="text-xs text-red-500">
                            {{ form.errors.foto }}
                        </p>
                    </div>
                </div>

                <!-- Berkas Pendukung (Sinkron PMB) -->
                <details
                    class="rounded-xl border border-border/60 bg-muted/15 p-4"
                    :open="
                        Boolean(
                            previews.file_kk.url ||
                            previews.file_ijazah_ra.url ||
                            previews.file_akta.url,
                        )
                    "
                >
                    <summary
                        class="cursor-pointer font-bold text-emerald-700 select-none dark:text-emerald-400"
                    >
                        Berkas Scan Persyaratan (KK, Akta, SKL RA, KIP/PKH/KKS)
                        — Opsional
                    </summary>
                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div
                            v-for="doc in docCards"
                            :key="doc.field"
                            class="flex flex-col gap-2 rounded-xl border border-border/70 bg-card p-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold">{{
                                    doc.label
                                }}</span>
                                <button
                                    v-if="previews[doc.field].url"
                                    type="button"
                                    class="chip gap-1 text-emerald-600"
                                    @click="openPreview(doc.field, doc.label)"
                                >
                                    <Eye class="size-3" /> Preview
                                </button>
                            </div>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                class="text-[11px]"
                                @change="handleFileChange(doc.field, $event)"
                            />
                        </div>
                    </div>
                </details>

                <!-- Identitas Dasar -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Nama Lengkap Siswa
                            <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            class="field font-bold uppercase"
                            :class="{ 'border-red-500': form.errors.nama }"
                        />
                        <p
                            v-if="form.errors.nama"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.nama }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Kelamin <span class="text-red-500">*</span>
                        </label>
                        <select v-model="form.jk" class="field">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NISN (10 Digit) <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.nisn"
                            type="text"
                            maxlength="10"
                            placeholder="10 digit angka"
                            class="field font-mono"
                            :class="{ 'border-red-500': form.errors.nisn }"
                        />
                        <p
                            v-if="form.errors.nisn"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.nisn }}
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
                            placeholder="16 digit angka"
                            class="field font-mono"
                            :class="{ 'border-red-500': form.errors.nik }"
                        />
                        <p
                            v-if="form.errors.nik"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.nik }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                No. KK (16 Digit)
                            </label>
                            <input
                                v-model="form.no_kk"
                                type="text"
                                maxlength="16"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                NIS Lokal
                            </label>
                            <input
                                v-model="form.nis_lokal"
                                type="text"
                                class="field font-mono"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tempat Lahir
                        </label>
                        <input
                            v-model="form.tempat_lahir"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tanggal Lahir
                        </label>
                        <input
                            v-model="form.tgl_lahir"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">Agama</label>
                        <select v-model="form.agama" class="field">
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
                            Kewarganegaraan
                        </label>
                        <select v-model="form.kewarganegaraan" class="field">
                            <option value="WNI">WNI</option>
                            <option value="WNA">WNA</option>
                        </select>
                    </div>
                    <div v-if="form.kewarganegaraan === 'WNA'">
                        <label class="mb-1.5 block font-semibold">
                            Asal Negara
                        </label>
                        <input
                            v-model="form.asal_negara"
                            type="text"
                            placeholder="Contoh: Malaysia"
                            class="field"
                        />
                    </div>
                    <div v-else class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Anak Ke-
                            </label>
                            <input
                                v-model.number="form.anak_ke"
                                type="number"
                                min="1"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">
                                Jml Saudara
                            </label>
                            <input
                                v-model.number="form.jml_saudara"
                                type="number"
                                min="0"
                                class="field"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. HP / WhatsApp Siswa/Ortu
                        </label>
                        <input
                            v-model="form.hp_siswa"
                            type="text"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Cita-Cita
                        </label>
                        <SelectOrCustom
                            v-model="form.cita_cita"
                            :options="citaCitaOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">Hobi</label>
                        <SelectOrCustom
                            v-model="form.hobi"
                            :options="hobiOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kode Pos (Sesuai KK)
                        </label>
                        <input
                            v-model="form.kode_pos"
                            type="text"
                            maxlength="10"
                            class="field font-mono"
                        />
                    </div>
                </div>

                <!-- Alamat Identitas (Sesuai KK) dengan RegionSelector PMB -->
                <div class="space-y-2 rounded-xl border border-border/60 p-4">
                    <p class="font-bold text-emerald-700 dark:text-emerald-400">
                        Alamat Identitas Siswa (Sesuai KK / Akta)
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
                    />
                </div>
            </div>

            <!-- STEP 2: ROMBEL MI & ASAL SEKOLAH -->
            <div v-show="currentStep === 2" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    2. Rombongan Belajar MI &amp; Asal RA / TK / PAUD
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tingkat Kelas MI
                        </label>
                        <select
                            v-model="form.tingkat"
                            class="field font-semibold"
                            @change="onTingkatChange"
                        >
                            <option value="1">
                                Tingkat 1 (Kelas I - Fase A)
                            </option>
                            <option value="2">
                                Tingkat 2 (Kelas II - Fase A)
                            </option>
                            <option value="3">
                                Tingkat 3 (Kelas III - Fase B)
                            </option>
                            <option value="4">
                                Tingkat 4 (Kelas IV - Fase B)
                            </option>
                            <option value="5">
                                Tingkat 5 (Kelas V - Fase C)
                            </option>
                            <option value="6">
                                Tingkat 6 (Kelas VI - Fase C)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Rombel Aktif MI
                        </label>
                        <select
                            v-model="form.rombel"
                            class="field font-semibold"
                            @change="onRombelChange"
                        >
                            <optgroup
                                v-if="matchingRombels.length"
                                :label="`Rombel Kelas ${form.tingkat} MI`"
                            >
                                <option
                                    v-for="r in matchingRombels"
                                    :key="r.id"
                                    :value="r.kode"
                                >
                                    {{ r.kode
                                    }}{{
                                        r.wali_nama
                                            ? ` (Wali: ${r.wali_nama})`
                                            : ""
                                    }}
                                </option>
                            </optgroup>
                            <optgroup
                                v-if="otherRombels.length"
                                label="Rombel MI Lainnya"
                            >
                                <option
                                    v-for="r in otherRombels"
                                    :key="r.id"
                                    :value="r.kode"
                                >
                                    {{ r.kode
                                    }}{{
                                        r.wali_nama
                                            ? ` (Wali: ${r.wali_nama})`
                                            : ""
                                    }}
                                </option>
                            </optgroup>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Rombel Awal Masuk
                        </label>
                        <input
                            v-model="form.rombel_masuk"
                            type="text"
                            placeholder="Contoh: 1-A"
                            class="field uppercase"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tanggal Masuk Madrasah
                        </label>
                        <input
                            v-model="form.tgl_masuk"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Pendaftaran
                        </label>
                        <select
                            v-model="form.jenis_pendaftaran"
                            class="field font-semibold"
                        >
                            <option value="Siswa Baru">Siswa Baru</option>
                            <option value="Pindahan">
                                Pindahan (Mutasi Masuk)
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Keaktifan Siswa
                        </label>
                        <select
                            v-model="form.status_siswa"
                            class="field font-semibold"
                        >
                            <option value="Aktif">Aktif</option>
                            <option value="Lulus">Lulus</option>
                            <option value="Mutasi Keluar">Mutasi Keluar</option>
                            <option value="Putus Sekolah">Putus Sekolah</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Sekolah Asal (Master PMB)
                        </label>
                        <select
                            v-model="form.master_school_id"
                            class="field"
                            @change="onMasterSchoolChange"
                        >
                            <option value="">-- Lainnya / Input Manual --</option>
                            <option
                                v-for="sch in schools"
                                :key="sch.id"
                                :value="sch.id"
                            >
                                {{ sch.nama_sekolah }} ({{ sch.jenjang }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Sekolah Asal (RA / TK / PAUD)
                        </label>
                        <input
                            v-model="form.asal_sekolah"
                            type="text"
                            placeholder="Contoh: RA Al-Huda Maparah"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NPSN Sekolah Asal (RA/TK)
                        </label>
                        <input
                            v-model="form.npsn_asal"
                            type="text"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Surat Keterangan Lulus RA/TK
                        </label>
                        <input
                            v-model="form.no_ijazah_asal"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Registrasi Akta Lahir
                        </label>
                        <input
                            v-model="form.no_un_sebelumnya"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 3: ALAMAT DOMISILI, PESANTREN & TRANSPORTASI -->
            <div v-show="currentStep === 3" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    3. Alamat Tempat Tinggal (Domisili), Pesantren &amp;
                    Transportasi
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis Tempat Tinggal
                        </label>
                        <select v-model="form.tempat_tinggal" class="field">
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
                    <div
                        v-if="canCopyAddressFromStep1"
                        class="flex items-end"
                    >
                        <button
                            type="button"
                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg border border-emerald-500/50 bg-emerald-500/10 px-4 font-bold text-emerald-700 hover:bg-emerald-500/15 dark:text-emerald-300"
                            @click="copyAddressFromStep1"
                        >
                            <Copy class="size-4" />
                            Tarik Alamat dari Identitas (Step 1)
                        </button>
                    </div>
                    <div
                        v-if="
                            [
                                'Pondok Pesantren',
                                'Kos/Asrama',
                                'Panti Asuhan',
                            ].includes(form.tempat_tinggal) ||
                            Boolean(form.nama_pondok)
                        "
                    >
                        <label class="mb-1.5 block font-semibold">
                            Nama Pondok Pesantren / Kos / Panti
                        </label>
                        <input
                            v-model="form.nama_pondok"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div
                        v-if="
                            form.tempat_tinggal === 'Pondok Pesantren' ||
                            Boolean(form.nsp_pesantren)
                        "
                    >
                        <label class="mb-1.5 block font-semibold">
                            NSP Pesantren
                        </label>
                        <input
                            v-model="form.nsp_pesantren"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>

                <div class="space-y-2 rounded-xl border border-border/60 p-4">
                    <p class="font-bold text-emerald-700 dark:text-emerald-400">
                        Alamat Domisili / Tempat Tinggal Saat Ini
                    </p>
                    <RegionSelector
                        v-model:provinsi="form.tinggal_provinsi"
                        v-model:kabupaten="form.tinggal_kabupaten"
                        v-model:kecamatan="form.tinggal_kecamatan"
                        v-model:desa="form.tinggal_desa"
                        v-model:dusun="form.tinggal_dusun"
                        v-model:alamat="form.tinggal_alamat"
                        v-model:rt="form.tinggal_rt"
                        v-model:rw="form.tinggal_rw"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jarak ke Madrasah
                        </label>
                        <SelectOrCustom
                            v-model="form.jarak"
                            :options="jarakOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Moda Transportasi
                        </label>
                        <SelectOrCustom
                            v-model="form.transportasi"
                            :options="transportasiOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Waktu Tempuh
                        </label>
                        <SelectOrCustom
                            v-model="form.waktu_tempuh"
                            :options="waktuTempuhOptions"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 4: DATA ORANG TUA & WALI -->
            <div v-show="currentStep === 4" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    4. Data Orang Tua Kandung &amp; Wali
                </h3>

                <!-- A. Data Ayah -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                >
                    <p
                        class="font-bold text-emerald-700 md:col-span-3 dark:text-emerald-400"
                    >
                        A. Data Ayah
                    </p>
                    <div>
                        <label class="mb-1 block font-semibold">Hubungan</label>
                        <select v-model="form.ayah_hubungan" class="field">
                            <option value="Ayah Kandung">Ayah Kandung</option>
                            <option value="Ayah Tiri">Ayah Tiri</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Nama Ayah
                        </label>
                        <input
                            v-model="form.ayah_nama"
                            type="text"
                            class="field uppercase"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Status Ayah
                        </label>
                        <select v-model="form.ayah_status" class="field">
                            <option value="Masih Hidup">Masih Hidup</option>
                            <option value="Sudah Meninggal">
                                Sudah Meninggal
                            </option>
                            <option value="Tidak Diketahui">
                                Tidak Diketahui
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">NIK Ayah</label>
                        <input
                            v-model="form.ayah_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tempat Lahir Ayah
                        </label>
                        <input
                            v-model="form.ayah_tempat_lahir"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tanggal Lahir Ayah
                        </label>
                        <input
                            v-model="form.ayah_tgl_lahir"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pendidikan Ayah
                        </label>
                        <SelectOrCustom
                            v-model="form.ayah_pendidikan"
                            :options="pendidikanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pekerjaan Ayah
                        </label>
                        <SelectOrCustom
                            v-model="form.ayah_pekerjaan"
                            :options="pekerjaanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Penghasilan Ayah
                        </label>
                        <SelectOrCustom
                            v-model="form.ayah_penghasilan"
                            :options="penghasilanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. WA / HP Ayah
                        </label>
                        <input
                            v-model="form.ayah_hp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>

                <!-- B. Data Ibu -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                >
                    <p
                        class="font-bold text-emerald-700 md:col-span-3 dark:text-emerald-400"
                    >
                        B. Data Ibu
                    </p>
                    <div>
                        <label class="mb-1 block font-semibold">Hubungan</label>
                        <select v-model="form.ibu_hubungan" class="field">
                            <option value="Ibu Kandung">Ibu Kandung</option>
                            <option value="Ibu Tiri">Ibu Tiri</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Nama Ibu</label>
                        <input
                            v-model="form.ibu_nama"
                            type="text"
                            class="field uppercase"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Status Ibu
                        </label>
                        <select v-model="form.ibu_status" class="field">
                            <option value="Masih Hidup">Masih Hidup</option>
                            <option value="Sudah Meninggal">
                                Sudah Meninggal
                            </option>
                            <option value="Tidak Diketahui">
                                Tidak Diketahui
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">NIK Ibu</label>
                        <input
                            v-model="form.ibu_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tempat Lahir Ibu
                        </label>
                        <input
                            v-model="form.ibu_tempat_lahir"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tanggal Lahir Ibu
                        </label>
                        <input
                            v-model="form.ibu_tgl_lahir"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pendidikan Ibu
                        </label>
                        <SelectOrCustom
                            v-model="form.ibu_pendidikan"
                            :options="pendidikanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pekerjaan Ibu
                        </label>
                        <SelectOrCustom
                            v-model="form.ibu_pekerjaan"
                            :options="pekerjaanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Penghasilan Ibu
                        </label>
                        <SelectOrCustom
                            v-model="form.ibu_penghasilan"
                            :options="penghasilanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. WA / HP Ibu
                        </label>
                        <input
                            v-model="form.ibu_hp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. HP / WhatsApp Utama Orang Tua
                        </label>
                        <input
                            v-model="form.ortu_hp"
                            type="text"
                            placeholder="Otomatis dari WA Ayah/Ibu jika kosong"
                            class="field font-mono"
                        />
                    </div>
                </div>

                <!-- C. Data Wali -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                    :class="{
                        'border-2 border-emerald-500/40':
                            form.tempat_tinggal === 'Bersama Wali',
                    }"
                >
                    <p
                        class="font-bold text-emerald-700 md:col-span-3 dark:text-emerald-400"
                    >
                        C. Data Wali (Opsional / Jika Tinggal Bersama Wali)
                    </p>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Nama Wali
                        </label>
                        <input
                            v-model="form.wali_nama"
                            type="text"
                            class="field uppercase"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">NIK Wali</label>
                        <input
                            v-model="form.wali_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Hubungan dengan Siswa
                        </label>
                        <input
                            v-model="form.wali_hubungan"
                            type="text"
                            placeholder="Contoh: Paman / Kakek"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tempat Lahir Wali
                        </label>
                        <input
                            v-model="form.wali_tempat_lahir"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Tanggal Lahir Wali
                        </label>
                        <input
                            v-model="form.wali_tgl_lahir"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pendidikan Wali
                        </label>
                        <SelectOrCustom
                            v-model="form.wali_pendidikan"
                            :options="pendidikanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Pekerjaan Wali
                        </label>
                        <SelectOrCustom
                            v-model="form.wali_pekerjaan"
                            :options="pekerjaanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Penghasilan Wali
                        </label>
                        <SelectOrCustom
                            v-model="form.wali_penghasilan"
                            :options="penghasilanOptions"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. WA / HP Wali
                        </label>
                        <input
                            v-model="form.wali_hp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 5: BANTUAN SOSIAL & KESEHATAN -->
            <div v-show="currentStep === 5" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    5. Program Bantuan Sosial (PIP / PKH / KKS) &amp; Kesehatan
                </h3>

                <!-- PIP -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1 block font-semibold">
                            Status Penerima PIP
                        </label>
                        <select v-model="form.status_pip" class="field">
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">No. KIP</label>
                        <input
                            v-model="form.no_kip"
                            type="text"
                            :disabled="form.status_pip !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Bank PIP</label>
                        <SelectOrCustom
                            v-model="form.bank_pip"
                            :options="bankOptions"
                            :disabled="form.status_pip !== 'Ya'"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. Rekening PIP
                        </label>
                        <input
                            v-model="form.rek_pip"
                            type="text"
                            :disabled="form.status_pip !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block font-semibold">
                            Atas Nama Rekening PIP
                        </label>
                        <input
                            v-model="form.nama_rek_pip"
                            type="text"
                            :disabled="form.status_pip !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- PKH -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1 block font-semibold">
                            Status Penerima PKH
                        </label>
                        <select v-model="form.status_pkh" class="field">
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">No. PKH</label>
                        <input
                            v-model="form.no_pkh"
                            type="text"
                            :disabled="form.status_pkh !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Bank PKH</label>
                        <SelectOrCustom
                            v-model="form.bank_pkh"
                            :options="bankOptions"
                            :disabled="form.status_pkh !== 'Ya'"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. Rekening PKH
                        </label>
                        <input
                            v-model="form.rek_pkh"
                            type="text"
                            :disabled="form.status_pkh !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block font-semibold">
                            Atas Nama Rekening PKH
                        </label>
                        <input
                            v-model="form.nama_rek_pkh"
                            type="text"
                            :disabled="form.status_pkh !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- KKS -->
                <div
                    class="grid grid-cols-1 gap-3 rounded-xl border border-border/60 p-4 md:grid-cols-3"
                >
                    <div>
                        <label class="mb-1 block font-semibold">
                            Status Penerima KKS
                        </label>
                        <select v-model="form.status_kks" class="field">
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">No. KKS</label>
                        <input
                            v-model="form.no_kks"
                            type="text"
                            :disabled="form.status_kks !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Bank KKS</label>
                        <SelectOrCustom
                            v-model="form.bank_kks"
                            :options="bankOptions"
                            :disabled="form.status_kks !== 'Ya'"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            No. Rekening KKS
                        </label>
                        <input
                            v-model="form.rek_kks"
                            type="text"
                            :disabled="form.status_kks !== 'Ya'"
                            class="field font-mono disabled:opacity-45"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block font-semibold">
                            Atas Nama Rekening KKS
                        </label>
                        <input
                            v-model="form.nama_rek_kks"
                            type="text"
                            :disabled="form.status_kks !== 'Ya'"
                            class="field uppercase disabled:opacity-45"
                        />
                    </div>
                </div>

                <!-- Kesehatan & Disabilitas -->
                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="mb-1 block font-semibold">
                                TB (cm)
                            </label>
                            <input
                                v-model="form.tb"
                                type="number"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                BB (kg)
                            </label>
                            <input
                                v-model="form.bb"
                                type="number"
                                class="field"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold">
                                LK (cm)
                            </label>
                            <input
                                v-model="form.lingkar_kepala"
                                type="number"
                                class="field"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Golongan Darah
                        </label>
                        <select v-model="form.gol_darah" class="field">
                            <option value="Tidak Tahu">Tidak Tahu</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">
                            Kebutuhan Khusus / Disabilitas
                        </label>
                        <select v-model="form.status_disabilitas" class="field">
                            <option value="Tidak">Tidak</option>
                            <option value="Ya">Ya</option>
                        </select>
                    </div>
                    <template v-if="form.status_disabilitas === 'Ya'">
                        <div>
                            <label class="mb-1 block font-semibold">
                                Jenis Disabilitas
                            </label>
                            <SelectOrCustom
                                v-model="form.disabilitas"
                                :options="disabilitasOptions"
                            />
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block font-semibold">
                                Keterangan Disabilitas
                            </label>
                            <input
                                v-model="form.disabilitas_keterangan"
                                type="text"
                                class="field"
                            />
                        </div>
                    </template>
                </div>
            </div>

            <!-- STEP 6: RIWAYAT KELUAR & IJAZAH MI (KHUSUS EMIS) -->
            <div v-show="currentStep === 6" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    6. Riwayat Keluar &amp; Nomor Seri Ijazah MI
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Alasan Keluar dari Madrasah
                        </label>
                        <select
                            v-model="form.keluar_dari_madrasah"
                            class="field font-semibold"
                            @change="syncKeluarKeStatus"
                        >
                            <option value="Masih Aktif">Masih Aktif</option>
                            <option value="Lulus">Lulus</option>
                            <option value="Mutasi / Pindah Sekolah">
                                Mutasi / Pindah Sekolah
                            </option>
                            <option value="Mengundurkan Diri">
                                Mengundurkan Diri
                            </option>
                            <option value="Putus Sekolah">Putus Sekolah</option>
                            <option value="Wafat">Wafat</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tanggal Keluar / Lulus
                        </label>
                        <input
                            v-model="form.tgl_keluar"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Seri Ijazah MI
                        </label>
                        <input
                            v-model="form.no_seri_ijazah_madrasah"
                            type="text"
                            placeholder="Contoh: MI-26/02/00123"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            MTs / SMP Tujuan Lanjutan
                        </label>
                        <input
                            v-model="form.sekolah_tujuan"
                            type="text"
                            placeholder="Contoh: MTsN 1 Ciamis"
                            class="field"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Keterangan Keluar
                        </label>
                        <input
                            v-model="form.keterangan_keluar"
                            type="text"
                            class="field"
                        />
                    </div>
                </div>
            </div>

            <!-- Navigasi Step & Simpan -->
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
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                    >
                        <Save class="size-4" />
                        {{
                            form.processing ? "Menyimpan…" : "Simpan Data Siswa"
                        }}
                    </button>
                </div>
            </div>
        </form>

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
                        class="h-[65vh] w-full rounded border"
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
