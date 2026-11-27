<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, ChevronLeft, ChevronRight, Save } from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import PageHeader from "@/components/PageHeader.vue";
import type { GuruItem } from "@/types/emis";

const props = defineProps<{
    guru: GuruItem | null;
}>();

const isEdit = computed(() => props.guru !== null);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Data Guru & GTK", href: "/emis/guru" },
            { title: "Formulir GTK", href: "#" },
        ],
    },
});

const currentStep = ref(1);

const steps = [
    { id: 1, label: "1. Identitas Pribadi" },
    { id: 2, label: "2. Registrasi & Kepegawaian" },
    { id: 3, label: "3. Pendidikan & Sertifikasi" },
    { id: 4, label: "4. Penugasan & JTM" },
];

const form = useForm({
    // Step 1
    gelar_depan: props.guru?.gelar_depan ?? "",
    nama: props.guru?.nama ?? "",
    gelar_belakang: props.guru?.gelar_belakang ?? "",
    nik: props.guru?.nik ?? "",
    no_kk: props.guru?.no_kk ?? "",
    jk: props.guru?.jk ?? "L",
    agama: props.guru?.agama ?? "Islam",
    tempat_lahir: props.guru?.tempat_lahir ?? "",
    tgl_lahir: props.guru?.tgl_lahir ?? "",
    nama_ibu: props.guru?.nama_ibu ?? "",
    status_nikah: props.guru?.status_nikah ?? "Kawin",
    hp: props.guru?.hp ?? "",
    email: props.guru?.email ?? "",
    alamat: props.guru?.alamat ?? "",

    // Step 2
    pegid: props.guru?.pegid ?? "",
    npk: props.guru?.npk ?? "",
    nuptk: props.guru?.nuptk ?? "",
    nip: props.guru?.nip ?? "",
    status_pegawai: props.guru?.status_pegawai ?? "PNS",
    jenis_ptk: props.guru?.jenis_ptk ?? "Guru Kelas MI",
    golongan: props.guru?.golongan ?? "",
    tmt_awal: props.guru?.tmt_awal ?? "",
    tmt_madrasah: props.guru?.tmt_madrasah ?? "",
    inpassing: props.guru?.inpassing ?? "Belum",
    status_aktif: props.guru?.status_aktif ?? "Aktif",
    no_sk: props.guru?.no_sk ?? "",

    // Step 3
    pendidikan: props.guru?.pendidikan ?? "D4/S1",
    prodi: props.guru?.prodi ?? "",
    kampus: props.guru?.kampus ?? "",
    tahun_lulus: props.guru?.tahun_lulus ?? "",
    status_sertifikasi: props.guru?.status_sertifikasi ?? "Belum Sertifikasi",
    nrg: props.guru?.nrg ?? "",
    no_serdik: props.guru?.no_serdik ?? "",
    mapel_sertifikasi: props.guru?.mapel_sertifikasi ?? "",
    tahun_sertifikasi: props.guru?.tahun_sertifikasi ?? "",

    // Step 4
    satminkal: props.guru?.satminkal ?? "Satminkal (Induk)",
    mapel_utama: props.guru?.mapel_utama ?? "",
    jtm: props.guru?.jtm ?? 24,
    tugas_tambahan: props.guru?.tugas_tambahan ?? "Tidak Ada",
    rekening: props.guru?.rekening ?? "",
    npwp: props.guru?.npwp ?? "",
});

const step1Fields = ["nama", "nik", "no_kk", "jk", "email", "tgl_lahir"];
const step2Fields = [
    "status_pegawai",
    "jenis_ptk",
    "status_aktif",
    "tmt_awal",
    "tmt_madrasah",
];
const step3Fields = [
    "pendidikan",
    "status_sertifikasi",
    "tahun_lulus",
    "tahun_sertifikasi",
];

function jumpToFirstErrorStep(errors: Record<string, string>) {
    const keys = Object.keys(errors);
    if (keys.some((k) => step1Fields.includes(k))) {
        currentStep.value = 1;
    } else if (keys.some((k) => step2Fields.includes(k))) {
        currentStep.value = 2;
    } else if (keys.some((k) => step3Fields.includes(k))) {
        currentStep.value = 3;
    } else {
        currentStep.value = 4;
    }
}

function submitForm() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(
                isEdit.value
                    ? "Data GTK berhasil diperbarui."
                    : "Data GTK baru berhasil ditambahkan.",
            );
        },
        onError: (errors: Record<string, string>) => {
            jumpToFirstErrorStep(errors);
            const firstMsg = Object.values(errors)[0];
            toast.error(firstMsg || "Periksa kembali isian formulir GTK.");
        },
    };

    if (isEdit.value && props.guru) {
        form.put(`/emis/guru/${props.guru.id}`, options);
    } else {
        form.post("/emis/guru", options);
    }
}
</script>

<template>
    <Head
        :title="
            isEdit
                ? `Edit GTK - ${guru?.nama_lengkap_gelar}`
                : 'Tambah Guru & GTK (EMIS 4.0)'
        "
    />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="
                isEdit
                    ? `Edit Data GTK: ${guru?.nama_lengkap_gelar}`
                    : 'Formulir Tambah Guru & GTK (EMIS 4.0)'
            "
            description="Lengkapi 4 tab atribut kepegawaian, registrasi EMIS/Simpatika, pendidikan, sertifikasi & JTM."
        >
            <template #actions>
                <Link href="/emis/guru" class="chip gap-1.5">
                    <ArrowLeft class="size-3.5" />
                    Kembali ke Daftar GTK
                </Link>
            </template>
        </PageHeader>

        <!-- Stepper Navigation -->
        <div class="surface flex gap-2 overflow-x-auto p-2">
            <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                class="rounded-lg px-3.5 py-2 text-xs font-medium whitespace-nowrap transition-colors"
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
            <!-- STEP 1: IDENTITAS PRIBADI -->
            <div v-show="currentStep === 1" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    1. Identitas Pribadi & Kependudukan GTK
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Gelar Depan
                        </label>
                        <input
                            v-model="form.gelar_depan"
                            type="text"
                            placeholder="Drs. / Hj."
                            class="field"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Nama Lengkap (Tanpa Gelar)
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
                            Gelar Belakang
                        </label>
                        <input
                            v-model="form.gelar_belakang"
                            type="text"
                            placeholder="S.Pd.I., M.Pd."
                            class="field"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NIK (16 Digit KTP)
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
                            Jenis Kelamin
                        </label>
                        <select v-model="form.jk" class="field">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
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
                        <label class="mb-1.5 block font-semibold">
                            Nama Ibu Kandung
                        </label>
                        <input
                            v-model="form.nama_ibu"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Perkawinan
                        </label>
                        <select v-model="form.status_nikah" class="field">
                            <option value="Kawin">Kawin</option>
                            <option value="Belum Kawin">Belum Kawin</option>
                            <option value="Cerai Hidup">Cerai Hidup</option>
                            <option value="Cerai Mati">Cerai Mati</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            No. HP / WhatsApp
                        </label>
                        <input
                            v-model="form.hp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Email Aktif
                        </label>
                        <input
                            v-model="form.email"
                            type="email"
                            class="field"
                        />
                        <p
                            v-if="form.errors.email"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block font-semibold">
                            Alamat Domisili
                        </label>
                        <input
                            v-model="form.alamat"
                            type="text"
                            class="field"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 2: REGISTRASI & KEPEGAWAIAN EMIS -->
            <div v-show="currentStep === 2" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    2. Nomor Registrasi & Kepegawaian EMIS 4.0
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            PegID (Simpatika / EMIS)
                        </label>
                        <input
                            v-model="form.pegid"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NPK (Nomor Pendidik Kemenag)
                        </label>
                        <input
                            v-model="form.npk"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NUPTK (16 Digit)
                        </label>
                        <input
                            v-model="form.nuptk"
                            type="text"
                            maxlength="16"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NIP (18 Digit Khusus PNS/PPPK)
                        </label>
                        <input
                            v-model="form.nip"
                            type="text"
                            maxlength="18"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Kepegawaian
                        </label>
                        <select
                            v-model="form.status_pegawai"
                            class="field font-semibold"
                        >
                            <option value="PNS">PNS</option>
                            <option value="PPPK">PPPK</option>
                            <option value="GTY">
                                GTY (Guru Tetap Yayasan)
                            </option>
                            <option value="GTT / Honorer">GTT / Honorer</option>
                            <option value="Tenaga Kependidikan">
                                Tenaga Kependidikan
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenis PTK
                        </label>
                        <select v-model="form.jenis_ptk" class="field">
                            <option value="Guru Kelas MI">Guru Kelas MI</option>
                            <option value="Guru Mata Pelajaran">
                                Guru Mata Pelajaran
                            </option>
                            <option value="Kepala Madrasah">
                                Kepala Madrasah
                            </option>
                            <option value="Guru BK / Konselor">
                                Guru BK / Konselor
                            </option>
                            <option value="Kepala Tata Usaha">
                                Kepala Tata Usaha
                            </option>
                            <option value="Staff Tata Usaha / Operator">
                                Staff Tata Usaha / Operator
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Pangkat / Golongan
                        </label>
                        <input
                            v-model="form.golongan"
                            type="text"
                            placeholder="III/a, IV/a, IX (PPPK), atau -"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            TMT Pengangkatan Awal
                        </label>
                        <input
                            v-model="form.tmt_awal"
                            type="date"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            TMT Tugas di Madrasah
                        </label>
                        <input
                            v-model="form.tmt_madrasah"
                            type="date"
                            class="field"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Inpassing (Non-PNS)
                        </label>
                        <select v-model="form.inpassing" class="field">
                            <option value="Belum">Belum</option>
                            <option value="Sudah">Sudah Inpassing</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Keaktifan GTK
                        </label>
                        <select
                            v-model="form.status_aktif"
                            class="field font-semibold"
                        >
                            <option value="Aktif">Aktif</option>
                            <option value="Cuti">Cuti</option>
                            <option value="Mutasi Keluar">Mutasi Keluar</option>
                            <option value="Pensiun">Pensiun</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor SK Pengangkatan
                        </label>
                        <input
                            v-model="form.no_sk"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 3: PENDIDIKAN & SERTIFIKASI -->
            <div v-show="currentStep === 3" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    3. Kualifikasi Pendidikan & Sertifikasi Pendidik
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Jenjang Pendidikan Terakhir
                        </label>
                        <select
                            v-model="form.pendidikan"
                            class="field font-semibold"
                        >
                            <option value="D4/S1">D4/S1</option>
                            <option value="S2">S2</option>
                            <option value="S3">S3</option>
                            <option value="D3">D3</option>
                            <option value="SMA/MA Sederajat">
                                SMA/MA Sederajat
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Program Studi / Jurusan
                        </label>
                        <input v-model="form.prodi" type="text" class="field" />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Perguruan Tinggi / LPTK
                        </label>
                        <input
                            v-model="form.kampus"
                            type="text"
                            class="field"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tahun Lulus
                        </label>
                        <input
                            v-model="form.tahun_lulus"
                            type="text"
                            maxlength="4"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Sertifikasi Pendidik
                        </label>
                        <select
                            v-model="form.status_sertifikasi"
                            class="field font-semibold"
                        >
                            <option value="Belum Sertifikasi">
                                Belum Sertifikasi
                            </option>
                            <option value="Sudah Sertifikasi">
                                Sudah Sertifikasi
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            NRG (Nomor Registrasi Guru)
                        </label>
                        <input
                            v-model="form.nrg"
                            type="text"
                            class="field font-mono"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Sertifikat Pendidik
                        </label>
                        <input
                            v-model="form.no_serdik"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Bidang Studi Sertifikasi
                        </label>
                        <input
                            v-model="form.mapel_sertifikasi"
                            type="text"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tahun Lulus Sertifikasi
                        </label>
                        <input
                            v-model="form.tahun_sertifikasi"
                            type="text"
                            maxlength="4"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- STEP 4: PENUGASAN & JTM -->
            <div v-show="currentStep === 4" class="space-y-4">
                <h3
                    class="border-b border-border/60 pb-2 text-sm font-bold text-emerald-700 dark:text-emerald-400"
                >
                    4. Penugasan & Beban Jam Tatap Muka (JTM)
                </h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Status Satminkal
                        </label>
                        <select v-model="form.satminkal" class="field">
                            <option value="Satminkal (Induk)">
                                Satminkal (Induk)
                            </option>
                            <option value="Non-Satminkal">Non-Satminkal</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Mata Pelajaran / Kelas Utama Diampu
                        </label>
                        <input
                            v-model="form.mapel_utama"
                            type="text"
                            placeholder="Guru Kelas 1-A / PJOK / PAI"
                            class="field"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Total JTM per Minggu
                        </label>
                        <input
                            v-model.number="form.jtm"
                            type="number"
                            min="0"
                            max="60"
                            class="field font-mono font-bold"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Tugas Tambahan di Madrasah
                        </label>
                        <select v-model="form.tugas_tambahan" class="field">
                            <option value="Tidak Ada">Tidak Ada</option>
                            <option value="Kepala Madrasah">
                                Kepala Madrasah
                            </option>
                            <option value="Wakil Kepala Bidang Kurikulum">
                                Wakil Kepala Bidang Kurikulum
                            </option>
                            <option value="Wakil Kepala Bidang Kesiswaan">
                                Wakil Kepala Bidang Kesiswaan
                            </option>
                            <option value="Wali Kelas">Wali Kelas</option>
                            <option value="Kepala Perpustakaan / Lab">
                                Kepala Perpustakaan / Lab
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">
                            Nomor Rekening TPG / Gaji
                        </label>
                        <input
                            v-model="form.rekening"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block font-semibold">NPWP</label>
                        <input
                            v-model="form.npwp"
                            type="text"
                            class="field font-mono"
                        />
                    </div>
                </div>
            </div>

            <!-- Footer Navigasi Step -->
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
                        v-if="currentStep < 4"
                        type="button"
                        class="inline-flex h-9 items-center gap-1 rounded-lg bg-foreground px-4 text-xs font-semibold text-background transition-opacity hover:opacity-90"
                        @click="currentStep = Math.min(4, currentStep + 1)"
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
                            form.processing ? "Menyimpan…" : "Simpan Data Guru"
                        }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>
