<script setup lang="ts">
import type { MadrasahProfileData } from "@/types/emis";
import type { PmbRegistrationItem } from "@/types/pmb";

defineProps<{
    registrations: PmbRegistrationItem[];
    profile: MadrasahProfileData;
    schoolName: string;
}>();

function resolvePasswordDisplay(item: PmbRegistrationItem): string {
    const cleanNisn = (item.nisn ?? "").replace(/\D/g, "");
    if (cleanNisn.length === 10) {
        return `${cleanNisn} (NISN)`;
    }
    if (item.tgl_lahir) {
        const parts = item.tgl_lahir.split("-");
        if (parts.length === 3) {
            return `${parts[2]}${parts[1]}${parts[0]} (Tgl Lahir DDMMYYYY)`;
        }
    }
    return "min1ciamis";
}
</script>

<template>
    <div
        class="mx-auto w-full max-w-[210mm] bg-white p-4 text-[11px] text-black"
    >
        <div class="mb-4 border-b-2 border-black pb-2 text-center">
            <h2 class="text-sm font-bold uppercase">
                SLIP AKSES AKUN ORANG TUA / WALI — PPMBM
                {{ profile.nama_madrasah }}
            </h2>
            <p class="text-[11px]">
                Pendaftar Kolektif dari: <strong>{{ schoolName }}</strong> ·
                Potong sepanjang garis putus-putus dan serahkan kepada wali
                murid.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div
                v-for="item in registrations"
                :key="item.id"
                class="break-inside-avoid rounded border border-dashed border-slate-700 p-3"
            >
                <div class="border-b border-slate-300 pb-1.5">
                    <p class="text-[10px] font-bold text-emerald-800 uppercase">
                        {{ profile.nama_madrasah }} · PPMBM
                        {{ item.tahun_pelajaran }}
                    </p>
                    <p class="text-xs font-extrabold uppercase">
                        {{ item.nama }}
                    </p>
                </div>

                <table class="mt-2 w-full text-[10px]">
                    <tbody>
                        <tr>
                            <td class="w-28 py-0.5 text-slate-600">
                                NIK / Asal
                            </td>
                            <td class="py-0.5 font-mono">
                                {{ item.nik }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-0.5 text-slate-600">
                                No. Pendaftaran
                            </td>
                            <td class="py-0.5 font-mono text-xs font-bold">
                                {{ item.no_pendaftaran }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-0.5 text-slate-600">Password Awal</td>
                            <td class="py-0.5 font-mono font-bold">
                                {{ resolvePasswordDisplay(item) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-0.5 text-slate-600">Portal Login</td>
                            <td class="py-0.5 font-mono text-[9px]">
                                kesiswaan.min1ciamis.sch.id/pmb/orang-tua/login
                            </td>
                        </tr>
                    </tbody>
                </table>

                <p
                    class="mt-2 border-t border-slate-200 pt-1 text-[9px] text-slate-600"
                >
                    Gunakan akun di atas untuk melengkapi biodata, unggah
                    foto/berkas, dan memantau jadwal Daftar Ulang.
                </p>
            </div>
        </div>
    </div>
</template>
