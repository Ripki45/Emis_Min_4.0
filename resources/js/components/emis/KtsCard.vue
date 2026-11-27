<script setup lang="ts">
import { Building2, User } from "@lucide/vue";
import type { MadrasahProfileData, StudentItem } from "@/types/emis";

defineProps<{
    student: StudentItem;
    profile: MadrasahProfileData;
}>();
</script>

<template>
    <div
        class="overflow-hidden rounded-xl border-2 border-emerald-800 bg-white text-slate-900 shadow-sm"
    >
        <div
            class="flex items-center gap-2.5 bg-emerald-800 px-4 py-2.5 text-white"
        >
            <div
                class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded bg-white/15"
            >
                <img
                    v-if="profile.logo_kiri_url"
                    :src="profile.logo_kiri_url"
                    alt="Logo"
                    class="h-full w-full bg-white object-contain p-0.5"
                />
                <Building2 v-else class="size-4 text-emerald-200" />
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold uppercase">
                    KARTU TANDA SISWA (KTS)
                </div>
                <div class="truncate text-[10px] text-emerald-200">
                    {{ profile.nama_madrasah }} - KEMENAG RI
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-4 text-xs">
            <div
                class="flex h-28 w-20 shrink-0 items-center justify-center overflow-hidden rounded border border-slate-400 bg-slate-100"
            >
                <img
                    v-if="student.foto_url"
                    :src="student.foto_url"
                    alt="Pas Foto"
                    class="h-full w-full object-cover"
                />
                <User v-else class="size-8 text-slate-400" />
            </div>
            <div class="min-w-0 space-y-1">
                <div
                    class="truncate text-sm font-bold text-slate-900 uppercase"
                >
                    {{ student.nama }}
                </div>
                <div>
                    <span class="text-slate-500">NISN:</span>
                    <strong class="ml-1 font-mono">{{ student.nisn }}</strong>
                </div>
                <div>
                    <span class="text-slate-500">Kelas:</span>
                    <strong class="ml-1 text-emerald-800">
                        Kelas {{ student.rombel || "-" }}
                    </strong>
                </div>
                <div>
                    <span class="text-slate-500">TTL:</span>
                    <span class="ml-1">
                        {{ student.tempat_lahir || "-" }},
                        {{ student.tgl_lahir || "-" }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
