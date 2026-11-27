<script setup lang="ts">
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import { formatTanggalIndonesia, maskLast10Digits } from "@/lib/print";
import type { MadrasahProfileData, StudentItem } from "@/types/emis";

defineProps<{
    student: StudentItem;
    profile: MadrasahProfileData;
}>();

const tanggalCetak = formatTanggalIndonesia();
</script>

<template>
    <div
        class="buku-induk-a4 page-break mx-auto w-full max-w-[210mm] space-y-3 border border-slate-300 bg-white p-6 text-slate-900 shadow-xs"
    >
        <OfficialKopSurat :profile="profile" />

        <div
            class="flex items-center justify-between gap-4 border-b-2 border-emerald-800 pb-2.5"
        >
            <div>
                <h2 class="text-sm font-bold text-emerald-950 uppercase">
                    LEMBAR BUKU INDUK PESERTA DIDIK MI (EMIS 4.0)
                </h2>
                <p class="text-[11px] font-semibold text-slate-700">
                    {{ profile.nama_madrasah }}
                </p>
                <p class="text-[10px] text-slate-500">
                    NSM: {{ profile.nsm || "-" }} | NPSN:
                    {{ profile.npsn || "-" }} | T.P.
                    {{ profile.tahun_pelajaran }}
                </p>
            </div>
            <div
                class="flex h-[4cm] w-[3cm] shrink-0 items-center justify-center overflow-hidden border-2 border-slate-800 bg-white"
            >
                <img
                    v-if="student.foto_url"
                    :src="student.foto_url"
                    alt="Pas Foto 3x4"
                    class="h-full w-full object-cover"
                />
                <span v-else class="text-[11px] font-bold text-slate-600">
                    FOTO 3 x 4
                </span>
            </div>
        </div>

        <table
            class="w-full border-collapse border border-slate-400 text-[10.5px]"
        >
            <tbody class="divide-y divide-slate-300">
                <tr class="bg-emerald-800 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        I. IDENTITAS DIRI SISWA
                    </td>
                </tr>
                <tr>
                    <td
                        class="w-56 border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nama Lengkap Siswa
                    </td>
                    <td class="w-3 px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-bold uppercase">
                        {{ student.nama }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Jenis Kelamin
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.jk === "P" ? "Perempuan" : "Laki-laki" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        NISN
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono font-bold">
                        {{ student.nisn || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        NIK Siswa
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ maskLast10Digits(student.nik) }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        No. Kartu Keluarga
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ maskLast10Digits(student.no_kk) }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        NIS Lokal Madrasah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ student.nis_lokal || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Tempat, Tanggal Lahir
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.tempat_lahir || "-" }},
                        {{ student.tgl_lahir || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Agama / Kewarganegaraan
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.agama || "Islam" }} /
                        {{ student.kewarganegaraan || "WNI" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Anak Ke / Jumlah Saudara
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        Anak ke-{{ student.anak_ke ?? 1 }} dari
                        {{ (student.jml_saudara ?? 0) + 1 }} bersaudara
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Cita-cita / Hobi
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.cita_cita || "-" }} /
                        {{ student.hobi || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nomor HP / WhatsApp
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ student.hp_siswa || "-" }}
                    </td>
                </tr>

                <tr class="bg-emerald-800 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        II. RIWAYAT MASUK, ROMBEL MI &amp; SEKOLAH ASAL
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Tingkat / Rombel Aktif
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-bold">
                        Kelas {{ student.tingkat || "-" }} / Rombel
                        {{ student.rombel || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Rombel Awal Masuk
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.rombel_masuk || student.rombel || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Tanggal Masuk Madrasah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">{{ student.tgl_masuk || "-" }}</td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Jenis Pendaftaran
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.jenis_pendaftaran || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Asal RA / TK / PAUD
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.asal_sekolah || "-" }} (NPSN:
                        {{ student.npsn_asal || "-" }})
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        No. Surat Keterangan RA/TK
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ student.no_ijazah_asal || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        No. Registrasi Akta Lahir
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ student.no_un_sebelumnya || "-" }}
                    </td>
                </tr>

                <tr class="bg-emerald-800 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        III. TEMPAT TINGGAL, PESANTREN &amp; TRANSPORTASI
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Jenis Tempat Tinggal
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.tempat_tinggal || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nama Pondok Pesantren / NSP
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{
                            student.nama_pondok
                                ? `${student.nama_pondok} (NSP: ${student.nsp_pesantren || "-"})`
                                : "-"
                        }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Alamat Lengkap &amp; Kode Pos
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.alamat_jalan || "-" }}, RT
                        {{ student.rt || "-" }}/RW {{ student.rw || "-" }},
                        Desa/Kel. {{ student.desa || "-" }}, Kec.
                        {{ student.kecamatan || "-" }},
                        {{ student.kabupaten || "-" }}, Prov.
                        {{ student.provinsi || "-" }} ({{
                            student.kode_pos || "-"
                        }})
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Transportasi / Jarak / Waktu
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.transportasi || "-" }} /
                        {{ student.jarak || "-" }} ({{
                            student.waktu_tempuh || "-"
                        }})
                    </td>
                </tr>

                <tr class="bg-emerald-800 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        IV. DATA ORANG TUA KANDUNG &amp; WALI
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nama Ayah Kandung
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-semibold">
                        {{ student.ayah_nama || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        NIK / Tempat, Tgl Lahir Ayah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        NIK: {{ maskLast10Digits(student.ayah_nik) }} | TTL:
                        {{ student.ayah_ttl || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Pendidikan / Pekerjaan Ayah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.ayah_pendidikan || "-" }} /
                        {{ student.ayah_pekerjaan || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Penghasilan Bulanan Ayah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.ayah_penghasilan || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nama Ibu Kandung
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-semibold">
                        {{ student.ibu_nama || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        NIK / Tempat, Tgl Lahir Ibu
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        NIK: {{ maskLast10Digits(student.ibu_nik) }} | TTL:
                        {{ student.ibu_ttl || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Pendidikan / Pekerjaan Ibu
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.ibu_pendidikan || "-" }} /
                        {{ student.ibu_pekerjaan || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Penghasilan Ibu / No. HP Ortu
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.ibu_penghasilan || "-" }} | HP Ortu:
                        {{ student.ortu_hp || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Nama Wali / Hubungan / NIK
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{
                            student.wali_nama
                                ? `${student.wali_nama} (${student.wali_hubungan || "Wali"}) | NIK: ${maskLast10Digits(student.wali_nik)}`
                                : "-"
                        }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Pekerjaan / Penghasilan / HP Wali
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{
                            student.wali_nama
                                ? `${student.wali_pekerjaan || "-"} / ${student.wali_penghasilan || "-"} / HP: ${student.wali_hp || "-"}`
                                : "-"
                        }}
                    </td>
                </tr>

                <tr class="bg-emerald-800 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        V. PROGRAM BANTUAN SOSIAL (PIP / PKH / KKS) &amp;
                        KESEHATAN
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Status PIP / Nomor KIP
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{ student.status_pip || "Tidak" }} (No. KIP:
                        {{ student.no_kip || "-" }})
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        No. Rekening PIP &amp; Atas Nama
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        {{
                            student.rek_pip
                                ? `${student.rek_pip} a.n. ${student.nama_rek_pip || "-"}`
                                : "-"
                        }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Kartu PKH / Kartu KKS
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-mono">
                        PKH: {{ student.status_pkh || "Tidak" }} ({{
                            student.no_pkh || "-"
                        }}) | KKS: {{ student.status_kks || "Tidak" }} ({{
                            student.no_kks || "-"
                        }})
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        TB / BB / Lingkar Kepala / Gol. Darah
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        TB: {{ student.tb || "-" }} cm, BB:
                        {{ student.bb || "-" }} kg, LK:
                        {{ student.lingkar_kepala || "-" }} cm, Gol. Darah:
                        {{ student.gol_darah || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Kebutuhan Khusus / Disabilitas
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.disabilitas || "Tidak Ada" }}
                    </td>
                </tr>

                <tr class="bg-purple-900 font-bold text-white uppercase">
                    <td colspan="3" class="px-2.5 py-1">
                        VI. RIWAYAT KELUAR &amp; IJAZAH MADRASAH IBTIDAIYAH
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Status Siswa / Alasan Keluar
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5 font-bold">
                        {{ student.status_siswa || "Aktif" }} ({{
                            student.keluar_dari_madrasah || "Masih Aktif"
                        }})
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Tanggal Keluar / Lulus
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">{{ student.tgl_keluar || "-" }}</td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        No. Seri Ijazah MI
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td
                        class="px-2 py-0.5 font-mono font-bold text-emerald-900"
                    >
                        {{ student.no_seri_ijazah_madrasah || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        MTs / SMP Tujuan Lanjutan
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.sekolah_tujuan || "-" }}
                    </td>
                </tr>
                <tr>
                    <td
                        class="border-r border-slate-300 px-2 py-0.5 text-slate-600"
                    >
                        Keterangan Keluar
                    </td>
                    <td class="px-1 py-0.5 text-center">:</td>
                    <td class="px-2 py-0.5">
                        {{ student.keterangan_keluar || "-" }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="signature-block flex justify-end pt-3 text-[11px]">
            <div class="w-56 leading-snug">
                <div>
                    {{ profile.tempat_surat || "Ciamis" }}, {{ tanggalCetak }}
                </div>
                <div>Kepala Madrasah,</div>
                <div class="h-12" />
                <div class="font-bold underline">
                    {{ profile.kepala_nama || "-" }}
                </div>
                <div>NIP. {{ profile.kepala_nip || "-" }}</div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.signature-block {
    font-family: "Times New Roman", Times, serif;
}
</style>
