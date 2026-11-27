<script setup lang="ts">
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import { formatTanggalIndonesia } from "@/lib/print";
import type { MadrasahProfileData, MutasiStudentItem } from "@/types/emis";

defineProps<{
    student: MutasiStudentItem;
    profile: MadrasahProfileData;
    nomorSurat: string;
    permintaanDari: string;
    noMutasiEmis: string;
    berkasLampiran: string;
}>();

const tanggalSurat = formatTanggalIndonesia();
</script>

<template>
    <div
        class="surat-pindah mx-auto w-full max-w-[210mm] border border-slate-300 bg-white p-8 text-[12px] text-black shadow-xs"
    >
        <div class="mb-4">
            <OfficialKopSurat :profile="profile" />
        </div>

        <div class="mb-4 text-center">
            <div class="text-[14px] font-bold underline">
                SURAT KETERANGAN PINDAH MADRASAH / SEKOLAH
            </div>
            <div>
                Nomor:
                <span class="font-bold">{{ nomorSurat || "-" }}</span>
            </div>
        </div>

        <p class="mb-3">
            Yang bertanda tangan di bawah ini Kepala
            <strong>{{ profile.nama_madrasah }}</strong> menerangkan bahwa:
        </p>

        <table class="mb-3 w-full">
            <tbody>
                <tr>
                    <td class="w-48 py-0.5">Nama Peserta Didik</td>
                    <td class="w-3">:</td>
                    <td class="font-bold uppercase">{{ student.nama }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Jenis Kelamin</td>
                    <td>:</td>
                    <td>
                        {{ student.jk === "P" ? "Perempuan" : "Laki-laki" }}
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Kewarganegaraan / Agama</td>
                    <td>:</td>
                    <td>
                        {{ student.kewarganegaraan || "WNI" }} /
                        {{ student.agama || "Islam" }}
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Tempat, Tanggal Lahir</td>
                    <td>:</td>
                    <td>
                        {{ student.tempat_lahir || "-" }},
                        {{ student.tgl_lahir || "-" }}
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">NISN</td>
                    <td>:</td>
                    <td class="font-mono">{{ student.nisn || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Kelas / Rombel</td>
                    <td>:</td>
                    <td>Kelas {{ student.rombel || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Nama Orang Tua / Wali</td>
                    <td>:</td>
                    <td>{{ student.ayah_nama || student.ibu_nama || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Tanggal Pindah / Keluar</td>
                    <td>:</td>
                    <td>{{ student.tgl_keluar || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Madrasah / Sekolah Tujuan</td>
                    <td>:</td>
                    <td class="font-bold">
                        {{ student.sekolah_tujuan || "-" }}
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Atas Permintaan</td>
                    <td>:</td>
                    <td>{{ permintaanDari || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">No. Bukti Mutasi EMIS</td>
                    <td>:</td>
                    <td class="font-mono">{{ noMutasiEmis || "-" }}</td>
                </tr>
                <tr>
                    <td class="py-0.5">Lampiran Berkas</td>
                    <td>:</td>
                    <td>{{ berkasLampiran || "-" }}</td>
                </tr>
            </tbody>
        </table>

        <p class="mb-6">
            Demikian surat keterangan pindah ini dibuat dengan sebenarnya untuk
            dapat dipergunakan sebagaimana mestinya.
        </p>

        <div class="flex justify-end">
            <div class="w-64 leading-snug">
                <div>
                    {{ profile.tempat_surat || "Ciamis" }}, {{ tanggalSurat }}
                </div>
                <div>Kepala Madrasah,</div>
                <div class="h-14" />
                <div class="font-bold underline">
                    {{ profile.kepala_nama || "-" }}
                </div>
                <div>NIP. {{ profile.kepala_nip || "-" }}</div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.surat-pindah {
    font-family: "Times New Roman", Times, serif;
}
</style>
