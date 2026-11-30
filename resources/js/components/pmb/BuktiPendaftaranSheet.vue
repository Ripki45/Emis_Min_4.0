<script setup lang="ts">
import { computed } from "vue";
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import { formatTanggalIndonesia } from "@/lib/print";
import type { MadrasahProfileData } from "@/types/emis";
import type { PmbRegistrationItem } from "@/types/pmb";

const props = defineProps<{
    registration: PmbRegistrationItem;
    profile: MadrasahProfileData;
    passwordHint?: string | null;
}>();

const isDaftarUlang = computed(
    () =>
        props.registration.sudah_daftar_ulang ||
        props.registration.status_pendaftaran === "Daftar Ulang" ||
        props.registration.status_pendaftaran === "Sudah Masuk EMIS",
);

const tanggalCetak = formatTanggalIndonesia();
</script>

<template>
    <div
        class="bukti-pmb page-break mx-auto w-full max-w-[210mm] space-y-4 border border-slate-300 bg-white p-6 text-[11px] text-black shadow-xs"
    >
        <OfficialKopSurat :profile="profile" />

        <div class="text-center">
            <h2 class="text-sm font-bold underline uppercase">
                KARTU BUKTI PENDAFTARAN MURID BARU (PPMBM)
            </h2>
            <p class="text-[11px]">
                Tahun Pelajaran {{ registration.tahun_pelajaran }} · Status:
                <strong>{{ registration.status_pendaftaran }}</strong>
            </p>
        </div>

        <div class="flex items-start gap-4">
            <div
                class="flex h-[4cm] w-[3cm] shrink-0 items-center justify-center overflow-hidden border-2 border-slate-800 bg-white"
            >
                <img
                    v-if="registration.foto_url"
                    :src="registration.foto_url"
                    alt="Pas Foto 3x4"
                    class="h-full w-full object-cover"
                />
                <span v-else class="text-[10px] font-bold text-slate-600">
                    FOTO 3 x 4
                </span>
            </div>

            <table class="w-full border-collapse border border-slate-500">
                <tbody>
                    <tr class="bg-emerald-50">
                        <td
                            class="w-44 border border-slate-500 px-2 py-1 font-bold"
                        >
                            Nomor Pendaftaran
                        </td>
                        <td
                            class="border border-slate-500 px-2 py-1 font-mono text-sm font-bold"
                        >
                            {{ registration.no_pendaftaran }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Nama Calon Siswa
                        </td>
                        <td
                            class="border border-slate-500 px-2 py-1 font-bold uppercase"
                        >
                            {{ registration.nama }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            NIK / NISN
                        </td>
                        <td class="border border-slate-500 px-2 py-1 font-mono">
                            {{ registration.nik }} /
                            {{ registration.nisn || "-" }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Tempat, Tanggal Lahir
                        </td>
                        <td class="border border-slate-500 px-2 py-1">
                            {{ registration.tempat_lahir || "-" }},
                            {{ registration.tgl_lahir || "-" }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Jenis Kelamin
                        </td>
                        <td class="border border-slate-500 px-2 py-1">
                            {{
                                registration.jk === "P"
                                    ? "Perempuan"
                                    : "Laki-laki"
                            }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Jenis Pendaftaran / Tujuan
                        </td>
                        <td class="border border-slate-500 px-2 py-1">
                            {{
                                registration.registration_type?.nama ||
                                "Murid Baru"
                            }}
                            (Kelas {{ registration.tingkat_tujuan }})
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Sekolah Asal (RA / TK / PAUD)
                        </td>
                        <td class="border border-slate-500 px-2 py-1">
                            {{ registration.asal_sekolah || "-" }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            Nama Ayah / Ibu Kandung
                        </td>
                        <td class="border border-slate-500 px-2 py-1">
                            {{ registration.ayah_nama || "-" }} /
                            {{ registration.ibu_nama || "-" }}
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-slate-500 px-2 py-1">
                            No. WhatsApp Orang Tua
                        </td>
                        <td class="border border-slate-500 px-2 py-1 font-mono">
                            {{ registration.ortu_hp || "-" }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="rounded border border-dashed border-slate-600 bg-slate-50 p-3"
        >
            <div class="font-bold">
                Informasi Akses Portal Orang Tua (Untuk Lengkapi Biodata &amp;
                Berkas):
            </div>
            <div class="mt-1 font-mono text-[11px]">
                Username / No. Pendaftaran:
                <strong>{{ registration.no_pendaftaran }}</strong> | Password
                Awal:
                <strong>
                    {{
                        passwordHint ||
                        (registration.default_password_source === "nisn"
                            ? "NISN 10 Digit Anak"
                            : "Tanggal Lahir Anak (Format DDMMYYYY)")
                    }}
                </strong>
            </div>
            <div
                v-if="isDaftarUlang"
                class="mt-2 rounded border border-emerald-600 bg-emerald-50 px-2.5 py-2 text-[10px] font-bold text-emerald-900"
            >
                Daftar Ulang telah berhasil dilakukan. Mohon tunggu pengumuman
                selanjutnya dari {{ profile.nama_madrasah }} untuk jadwal masuk
                sekolah, pembagian kelas, dan informasi lainnya.
            </div>
            <p v-else class="mt-1 text-[10px] text-slate-600">
                Bawa kartu ini beserta fotokopi KK, Akta Kelahiran, Ijazah/SKL
                RA/TK, dan Pas Foto 3x4 saat jadwal Daftar Ulang di
                {{ profile.nama_madrasah }}.
            </p>
        </div>

        <div class="flex justify-between pt-4 text-[11px]">
            <div class="w-52 text-center leading-snug">
                <div>Orang Tua / Wali,</div>
                <div class="h-14" />
                <div class="font-bold">
                    (
                    {{
                        registration.ayah_nama ||
                        registration.ibu_nama ||
                        "........................"
                    }}
                    )
                </div>
            </div>
            <div class="w-56 text-center leading-snug">
                <div>
                    {{ profile.tempat_surat || "Ciamis" }}, {{ tanggalCetak }}
                </div>
                <div>Panitia PMB Madrasah,</div>
                <div class="h-14" />
                <div class="font-bold underline">
                    {{ profile.operator_nama || "Panitia PPMBM" }}
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bukti-pmb {
    font-family: "Times New Roman", Times, serif;
}
</style>
