<script setup lang="ts">
export type MadrasahKopData = {
    nama_madrasah: string;
    kemenag_kab?: string | null;
    alamat?: string | null;
    nsm?: string | null;
    npsn?: string | null;
    website?: string | null;
    email?: string | null;
    logo_kiri_url?: string | null;
    logo_kanan_url?: string | null;
};

defineProps<{
    profile: MadrasahKopData;
}>();
</script>

<template>
    <div
        class="kop-surat flex items-center justify-between gap-3 border-b-[3px] border-double border-black pb-2 text-black"
    >
        <!-- Logo Kiri (Kemenag) -->
        <img
            v-if="profile.logo_kiri_url"
            :src="profile.logo_kiri_url"
            alt="Logo Kemenag"
            class="h-[62px] w-[62px] shrink-0 object-contain"
        />
        <div
            v-else
            class="flex h-[56px] w-[56px] shrink-0 items-center justify-center rounded-full border-[1.5px] border-black text-[9px] font-bold"
        >
            KEMENAG
        </div>

        <!-- Teks Kop Surat -->
        <div class="flex-1 text-center leading-tight">
            <div class="text-[12px] font-bold tracking-wide">
                KEMENTERIAN AGAMA REPUBLIK INDONESIA
            </div>
            <div class="text-[11.5px] font-bold uppercase">
                {{
                    profile.kemenag_kab ||
                    "KANTOR KEMENTERIAN AGAMA KABUPATEN CIAMIS"
                }}
            </div>
            <div class="text-[15px] font-bold uppercase">
                {{
                    profile.nama_madrasah ||
                    "MADRASAH IBTIDAIYAH NEGERI 1 CIAMIS"
                }}
            </div>
            <div class="text-[10.5px]">
                {{ profile.alamat || "-" }}
            </div>
            <div class="text-[9.5px]">
                NSM: {{ profile.nsm || "-" }} | NPSN:
                {{ profile.npsn || "-" }} | Website:
                {{ profile.website || "-" }} | Email:
                {{ profile.email || "-" }}
            </div>
        </div>

        <!-- Logo Kanan (Madrasah) -->
        <img
            v-if="profile.logo_kanan_url"
            :src="profile.logo_kanan_url"
            alt="Logo Madrasah"
            class="h-[62px] w-[62px] shrink-0 object-contain"
        />
        <div v-else class="w-[56px] shrink-0" />
    </div>
</template>
<style scoped>
.kop-surat {
    font-family: "Times New Roman", Times, serif;
}
</style>
