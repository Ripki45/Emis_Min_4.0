<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
    ArrowLeft,
    Camera,
    ChevronLeft,
    ChevronRight,
    Save,
    Trash2,
} from "@lucide/vue";
import { computed, onUnmounted, ref } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import type { RombelOption, StudentItem } from "@/types/emis";

const props = defineProps<{
    student: StudentItem | null;
    rombels: RombelOption[];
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
    { id: 1, label: "1. Identitas & Foto" },
    { id: 2, label: "2. Rombel MI & Asal RA/TK" },
    { id: 3, label: "3. Alamat & Pesantren" },
    { id: 4, label: "4. Orang Tua & Wali" },
    { id: 5, label: "5. Bantuan & Kesehatan" },
    { id: 6, label: "6. Keluar & Ijazah MI" },
];

const defaultRombel = props.student?.rombel ?? props.rombels[0]?.kode ?? "1-A";

const form = useForm({
    _method: isEdit.value ? "PUT" : "POST",

    // Step 1
    foto: null as File | null,
    remove_foto: false,
    nama: props.student?.nama ?? "",
    jk: props.student?.jk ?? "L",
    nisn: props.student?.nisn ?? "",
    nik: props.student?.nik ?? "",
    no_kk: props.student?.no_kk ?? "",
    nis_lokal: props.student?.nis_lokal ?? "",
    tempat_lahir: props.student?.tempat_lahir ?? "",
    tgl_lahir: props.student?.tgl_lahir ?? "",
    agama: props.student?.agama ?? "Islam",
    kewarganegaraan: props.student?.kewarganegaraan ?? "WNI",
    anak_ke: props.student?.anak_ke ?? 1,
    jml_saudara: props.student?.jml_saudara ?? 0,
    hp_siswa: props.student?.hp_siswa ?? "",
    cita_cita: props.student?.cita_cita ?? "",
    hobi: props.student?.hobi ?? "",

    // Step 2
    tingkat: props.student?.tingkat ?? "1",
    rombel: defaultRombel,
    rombel_masuk: props.student?.rombel_masuk ?? defaultRombel,
    tgl_masuk: props.student?.tgl_masuk ?? "",
    jenis_pendaftaran:
        props.student?.jenis_pendaftaran ?? props.initialJenisPendaftaran,
    status_siswa: props.student?.status_siswa ?? "Aktif",
    asal_sekolah: props.student?.asal_sekolah ?? "",
    npsn_asal: props.student?.npsn_asal ?? "",
    no_ijazah_asal: props.student?.no_ijazah_asal ?? "",
    no_un_sebelumnya: props.student?.no_un_sebelumnya ?? "",

    // Step 3
    tempat_tinggal: props.student?.tempat_tinggal ?? "Bersama Orang Tua",
    nama_pondok: props.student?.nama_pondok ?? "",
    nsp_pesantren: props.student?.nsp_pesantren ?? "",
    alamat_jalan: props.student?.alamat_jalan ?? "",
    rt: props.student?.rt ?? "",
    rw: props.student?.rw ?? "",
    desa: props.student?.desa ?? "Maparah",
    kecamatan: props.student?.kecamatan ?? "Panjalu",
    kabupaten: props.student?.kabupaten ?? "Kab. Ciamis",
    provinsi: props.student?.provinsi ?? "Jawa Barat",
    kode_pos: props.student?.kode_pos ?? "46264",
    jarak: props.student?.jarak ?? "Kurang dari 5 km",
    transportasi: props.student?.transportasi ?? "Jalan Kaki",
    waktu_tempuh: props.student?.waktu_tempuh ?? "1 - 10 Menit",

    // Step 4
    ayah_nama: props.student?.ayah_nama ?? "",
    ayah_status: props.student?.ayah_status ?? "Masih Hidup",
    ayah_nik: props.student?.ayah_nik ?? "",
    ayah_ttl: props.student?.ayah_ttl ?? "",
    ayah_pendidikan: props.student?.ayah_pendidikan ?? "SMA/Sederajat",
    ayah_pekerjaan: props.student?.ayah_pekerjaan ?? "Petani/Peternak",
    ayah_penghasilan:
        props.student?.ayah_penghasilan ?? "Rp 1.000.000 - Rp 1.999.999",
    ibu_nama: props.student?.ibu_nama ?? "",
    ibu_status: props.student?.ibu_status ?? "Masih Hidup",
    ibu_nik: props.student?.ibu_nik ?? "",
    ibu_ttl: props.student?.ibu_ttl ?? "",
    ibu_pendidikan: props.student?.ibu_pendidikan ?? "SMA/Sederajat",
    ibu_pekerjaan: props.student?.ibu_pekerjaan ?? "Ibu Rumah Tangga",
    ibu_penghasilan: props.student?.ibu_penghasilan ?? "Tidak Berpenghasilan",
    ortu_hp: props.student?.ortu_hp ?? "",
    wali_nama: props.student?.wali_nama ?? "",
    wali_nik: props.student?.wali_nik ?? "",
    wali_pekerjaan: props.student?.wali_pekerjaan ?? "",
    wali_penghasilan: props.student?.wali_penghasilan ?? "",
    wali_hubungan: props.student?.wali_hubungan ?? "",
    wali_hp: props.student?.wali_hp ?? "",

    // Step 5
    status_pip: props.student?.status_pip ?? "Tidak",
    no_kip: props.student?.no_kip ?? "",
    rek_pip: props.student?.rek_pip ?? "",
    nama_rek_pip: props.student?.nama_rek_pip ?? "",
    status_pkh: props.student?.status_pkh ?? "Tidak",
    no_pkh: props.student?.no_pkh ?? "",
    status_kks: props.student?.status_kks ?? "Tidak",
    no_kks: props.student?.no_kks ?? "",
    tb: props.student?.tb ?? ("" as number | ""),
    bb: props.student?.bb ?? ("" as number | ""),
    lingkar_kepala: props.student?.lingkar_kepala ?? ("" as number | ""),
    gol_darah: props.student?.gol_darah ?? "Tidak Tahu",
    disabilitas: props.student?.disabilitas ?? "Tidak Ada",

    // Step 6
    keluar_dari_madrasah: props.student?.keluar_dari_madrasah ?? "Masih Aktif",
    tgl_keluar: props.student?.tgl_keluar ?? "",
    no_seri_ijazah_madrasah: props.student?.no_seri_ijazah_madrasah ?? "",
    sekolah_tujuan: props.student?.sekolah_tujuan ?? "",
    keterangan_keluar: props.student?.keterangan_keluar ?? "",
});

const fotoPreview = ref<string | null>(props.student?.foto_url ?? null);
const objectUrls: string[] = [];

const matchingRombels = computed(() =>
    props.rombels.filter((r) => r.tingkat === form.tingkat),
);

const otherRombels = computed(() =>
    props.rombels.filter((r) => r.tingkat !== form.tingkat),
);

function handleFotoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const url = URL.createObjectURL(file);
    objectUrls.push(url);
    form.foto = file;
    form.remove_foto = false;
    fotoPreview.value = url;
    input.value = "";
}

function removeFoto() {
    form.foto = null;
    form.remove_foto = true;
    fotoPreview.value = null;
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

function syncKeluarKeStatus() {
    const alasan = form.keluar_dari_madrasah;
    if (alasan === "Masih Aktif") form.status_siswa = "Aktif";
    else if (alasan === "Lulus") form.status_siswa = "Lulus";
    else if (alasan === "Putus Sekolah") form.status_siswa = "Putus Sekolah";
    else form.status_siswa = "Mutasi Keluar";
}

function jumpToFirstErrorStep(errors: Record<string, string>) {
    const keys = Object.keys(errors);
    const step1 = ["foto", "nama", "nisn", "nik", "no_kk", "jk", "tgl_lahir"];
    const step2 = [
        "tingkat",
        "rombel",
        "status_siswa",
        "tgl_masuk",
        "jenis_pendaftaran",
    ];
    const step3 = ["alamat_jalan", "desa", "kecamatan", "kode_pos"];
    const step4 = ["ayah_nama", "ayah_nik", "ibu_nama", "ibu_nik", "wali_nik"];
    const step5 = ["status_pip", "tb", "bb", "lingkar_kepala"];

    if (keys.some((k) => step1.includes(k))) currentStep.value = 1;
    else if (keys.some((k) => step2.includes(k))) currentStep.value = 2;
    else if (keys.some((k) => step3.includes(k))) currentStep.value = 3;
    else if (keys.some((k) => step4.includes(k))) currentStep.value = 4;
    else if (keys.some((k) => step5.includes(k))) currentStep.value = 5;
    else currentStep.value = 6;
}

function submitForm() {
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
            description="Isi 6 bagian atribut lengkap EMIS 4.0 khusus tingkat Madrasah Ibtidaiyah."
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
            <!-- STEP 1: IDENTITAS & PAS FOTO 3x4 -->
            <div v-show="currentStep === 1" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    1. Identitas Diri &amp; Pas Foto 3x4
                </h3>

                <div
                    class="flex flex-col items-center gap-4 rounded-xl border border-border/60 bg-muted/30 p-4 sm:flex-row"
                >
                    <div
                        class="flex h-32 w-24 shrink-0 flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-emerald-500/60 bg-card text-muted-foreground"
                    >
                        <img
                            v-if="fotoPreview"
                            :src="fotoPreview"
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
                                    @change="handleFotoChange"
                                />
                            </label>
                            <button
                                v-if="fotoPreview"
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
                            Jenis Kelamin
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
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Kartu Keluarga (KK)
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
                            NIS Lokal Madrasah
                        </label>
                        <input
                            v-model="form.nis_lokal"
                            type="text"
                            class="field font-mono"
                        />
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
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Anak Ke- / Jumlah Saudara
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model.number="form.anak_ke"
                                type="number"
                                min="1"
                                placeholder="Anak ke"
                                class="field"
                            />
                            <input
                                v-model.number="form.jml_saudara"
                                type="number"
                                min="0"
                                placeholder="Jml Sdr"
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
                        <input
                            v-model="form.cita_cita"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">Hobi</label>
                        <input v-model="form.hobi" type="text" class="field" />
                    </div>
                </div>
            </div>

            <!-- STEP 2: ROMBEL MI & ASAL RA/TK -->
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

            <!-- STEP 3: ALAMAT & PESANTREN -->
            <div v-show="currentStep === 3" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    3. Alamat Tempat Tinggal &amp; Asrama Pesantren
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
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
                            <option value="Wali">Wali</option>
                            <option value="Kos/Asrama">Kos/Asrama</option>
                            <option value="Panti Asuhan">Panti Asuhan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Pondok Pesantren (Jika Mukim)
                        </label>
                        <input
                            v-model="form.nama_pondok"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NSP Pesantren
                        </label>
                        <input
                            v-model="form.nsp_pesantren"
                            type="text"
                            class="field font-mono"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Alamat Jalan / Dusun / Kampung
                        </label>
                        <input
                            v-model="form.alamat_jalan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1.5 block font-semibold">RT</label>
                            <input
                                v-model="form.rt"
                                type="text"
                                class="field font-mono"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block font-semibold">RW</label>
                            <input
                                v-model="form.rw"
                                type="text"
                                class="field font-mono"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kelurahan / Desa
                        </label>
                        <input v-model="form.desa" type="text" class="field" />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kecamatan
                        </label>
                        <input
                            v-model="form.kecamatan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kabupaten / Kota
                        </label>
                        <input
                            v-model="form.kabupaten"
                            type="text"
                            class="field"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Provinsi
                        </label>
                        <input
                            v-model="form.provinsi"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Kode Pos
                        </label>
                        <input
                            v-model="form.kode_pos"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jarak ke Madrasah
                        </label>
                        <input v-model="form.jarak" type="text" class="field" />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Moda Transportasi
                        </label>
                        <input
                            v-model="form.transportasi"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Waktu Tempuh
                        </label>
                        <input
                            v-model="form.waktu_tempuh"
                            type="text"
                            class="field"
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
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Ayah Kandung
                        </label>
                        <input
                            v-model="form.ayah_nama"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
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
                        <label class="mb-1.5 block font-semibold">
                            NIK Ayah
                        </label>
                        <input
                            v-model="form.ayah_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tempat, Tgl Lahir Ayah
                        </label>
                        <input
                            v-model="form.ayah_ttl"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pendidikan Ayah
                        </label>
                        <input
                            v-model="form.ayah_pendidikan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pekerjaan &amp; Penghasilan Ayah
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.ayah_pekerjaan"
                                type="text"
                                placeholder="Pekerjaan"
                                class="field"
                            />
                            <input
                                v-model="form.ayah_penghasilan"
                                type="text"
                                placeholder="Penghasilan"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Ibu Kandung
                        </label>
                        <input
                            v-model="form.ibu_nama"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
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
                        <label class="mb-1.5 block font-semibold">
                            NIK Ibu
                        </label>
                        <input
                            v-model="form.ibu_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tempat, Tgl Lahir Ibu
                        </label>
                        <input
                            v-model="form.ibu_ttl"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pendidikan Ibu
                        </label>
                        <input
                            v-model="form.ibu_pendidikan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pekerjaan &amp; Penghasilan Ibu
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.ibu_pekerjaan"
                                type="text"
                                placeholder="Pekerjaan"
                                class="field"
                            />
                            <input
                                v-model="form.ibu_penghasilan"
                                type="text"
                                placeholder="Penghasilan"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. HP / WhatsApp Orang Tua
                        </label>
                        <input
                            v-model="form.ortu_hp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nama Wali (Opsional)
                        </label>
                        <input
                            v-model="form.wali_nama"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NIK Wali
                        </label>
                        <input
                            v-model="form.wali_nik"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pekerjaan Wali
                        </label>
                        <input
                            v-model="form.wali_pekerjaan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Penghasilan Wali
                        </label>
                        <input
                            v-model="form.wali_penghasilan"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Hubungan &amp; No. HP Wali
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.wali_hubungan"
                                type="text"
                                placeholder="Hubungan"
                                class="field"
                            />
                            <input
                                v-model="form.wali_hp"
                                type="text"
                                placeholder="No. HP"
                                class="field font-mono"
                            />
                        </div>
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
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Penerima PIP
                        </label>
                        <select v-model="form.status_pip" class="field">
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
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. Rekening PIP &amp; Atas Nama
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.rek_pip"
                                type="text"
                                placeholder="No. Rek"
                                class="field font-mono"
                            />
                            <input
                                v-model="form.nama_rek_pip"
                                type="text"
                                placeholder="Atas Nama"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status PKH &amp; Nomor PKH
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <select v-model="form.status_pkh" class="field">
                                <option value="Tidak">Tidak</option>
                                <option value="Ya">Ya</option>
                            </select>
                            <input
                                v-model="form.no_pkh"
                                type="text"
                                placeholder="No. PKH"
                                class="field font-mono"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status KKS &amp; Nomor KKS
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <select v-model="form.status_kks" class="field">
                                <option value="Tidak">Tidak</option>
                                <option value="Ya">Ya</option>
                            </select>
                            <input
                                v-model="form.no_kks"
                                type="text"
                                placeholder="No. KKS"
                                class="field font-mono"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tinggi (cm) / Berat (kg) / Lingkar Kepala
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="form.tb"
                                type="number"
                                placeholder="TB"
                                class="field"
                            />
                            <input
                                v-model="form.bb"
                                type="number"
                                placeholder="BB"
                                class="field"
                            />
                            <input
                                v-model="form.lingkar_kepala"
                                type="number"
                                placeholder="LK"
                                class="field"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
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
                        <label class="mb-1.5 block font-semibold">
                            Kebutuhan Khusus / Disabilitas
                        </label>
                        <input
                            v-model="form.disabilitas"
                            type="text"
                            class="field"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 6: RIWAYAT KELUAR & IJAZAH MI -->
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
    </div>
</template>
