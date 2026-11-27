<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    GraduationCap,
    IdCard,
    Info,
    Printer,
    RotateCcw,
    Search,
    User,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import OfficialKopSurat from '@/components/emis/OfficialKopSurat.vue';
import { formatTanggalIndonesia, printElement } from '@/lib/print';
import type { MadrasahProfileData, PublicStudentSummary } from '@/types/emis';

const props = defineProps<{
    profile: MadrasahProfileData;
    searchedNisn: string;
    student: PublicStudentSummary | null;
    errorMessage: string | null;
}>();

const nisnInput = ref(props.searchedNisn ?? '');
const isSearching = ref(false);
const printAreaRef = ref<HTMLElement | null>(null);
const tanggalCetak = formatTanggalIndonesia();

watch(
    () => props.searchedNisn,
    (val) => {
        nisnInput.value = val ?? '';
    },
);

function submitLookup() {
    const clean = nisnInput.value.replace(/\D/g, '').trim();
    nisnInput.value = clean;

    isSearching.value = true;
    router.get(window.location.pathname, clean ? { nisn: clean } : {}, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isSearching.value = false;
        },
    });
}

function resetLookup() {
    nisnInput.value = '';
    router.get(
        window.location.pathname,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function statusBadgeClass(status: string): string {
    if (status === 'Aktif') {
        return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300';
    }
    if (status === 'Lulus') {
        return 'bg-purple-100 text-purple-800 dark:bg-purple-500/20 dark:text-purple-300';
    }
    return 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300';
}

function handlePrintSummary() {
    if (!props.student) return;
    printElement(
        printAreaRef.value,
        `Ringkasan Data Siswa - ${props.student.nama}`,
    );
}
</script>

<template>
    <div class="space-y-4 text-xs">
        <div
            class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/80 p-3.5 text-emerald-950 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-100"
        >
            <Info
                class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
            />
            <div>
                <div class="font-bold">
                    Layanan Mandiri Cek Data Induk &amp; Nilai RDM MI
                </div>
                <p
                    class="mt-0.5 text-[11px] text-emerald-800 dark:text-emerald-200/80"
                >
                    Masukkan <strong>10 digit NISN</strong> peserta didik
                    {{ profile.nama_madrasah }} untuk melihat biodata EMIS 4.0,
                    kelas/rombel MI, status keaktifan, dan rekap nilai RDM
                    Semester 1 - 12.
                </p>
            </div>
        </div>

        <form
            class="flex flex-col gap-2.5 sm:flex-row"
            @submit.prevent="submitLookup"
        >
            <div class="relative flex-1">
                <IdCard
                    class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="nisnInput"
                    type="text"
                    maxlength="10"
                    inputmode="numeric"
                    placeholder="Masukkan 10 digit NISN (Contoh: 0191234567)"
                    class="w-full rounded-xl border border-input bg-background py-2.5 pr-3 pl-10 font-mono text-sm font-bold text-foreground outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30"
                />
            </div>
            <div class="flex gap-2">
                <button
                    type="submit"
                    :disabled="isSearching"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 font-bold whitespace-nowrap text-white shadow-sm transition hover:bg-emerald-800 disabled:opacity-60 sm:flex-none dark:bg-emerald-600 dark:hover:bg-emerald-500"
                >
                    <Search class="size-4" />
                    <span>
                        {{ isSearching ? 'Mencari…' : 'Cari Data' }}
                    </span>
                </button>
                <button
                    v-if="searchedNisn"
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-border bg-muted px-3 py-2.5 text-muted-foreground transition hover:bg-accent hover:text-foreground"
                    title="Reset Pencarian"
                    @click="resetLookup"
                >
                    <RotateCcw class="size-4" />
                </button>
            </div>
        </form>

        <!-- Pesan Error / Tidak Ditemukan -->
        <div
            v-if="errorMessage"
            class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
        >
            <AlertCircle class="size-4 shrink-0 text-red-500" />
            <span>{{ errorMessage }}</span>
        </div>

        <!-- Hasil Pencarian Siswa -->
        <div
            v-if="student"
            class="overflow-hidden rounded-2xl border border-border bg-muted/30 shadow-inner"
        >
            <div
                class="flex flex-col items-center gap-4 border-b border-border bg-card p-4 sm:flex-row sm:items-start"
            >
                <div
                    class="flex h-28 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border-2 border-emerald-600 bg-muted"
                >
                    <img
                        v-if="student.foto_url"
                        :src="student.foto_url"
                        :alt="student.nama"
                        class="h-full w-full object-cover"
                    />
                    <div v-else class="text-center text-muted-foreground">
                        <User class="mx-auto size-7" />
                        <span class="text-[9px] font-bold">FOTO 3x4</span>
                    </div>
                </div>

                <div class="flex-1 space-y-1 text-center sm:text-left">
                    <div
                        class="flex flex-wrap items-center justify-center gap-2 sm:justify-start"
                    >
                        <h3 class="text-base font-bold text-foreground uppercase">
                            {{ student.nama }}
                        </h3>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                            :class="statusBadgeClass(student.status_siswa)"
                        >
                            {{ student.status_siswa }}
                        </span>
                    </div>
                    <div class="font-mono text-muted-foreground">
                        NISN:
                        <strong class="text-foreground">
                            {{ student.nisn }}
                        </strong>
                        | NIS Lokal:
                        <strong class="text-foreground">
                            {{ student.nis_lokal || '-' }}
                        </strong>
                    </div>
                    <div class="text-muted-foreground">
                        Rombel MI:
                        <strong class="text-emerald-700 dark:text-emerald-400">
                            Kelas {{ student.rombel || '-' }}
                        </strong>
                        | Jenis Kelamin:
                        <strong class="text-foreground">
                            {{
                                student.jk === 'P' ? 'Perempuan' : 'Laki-laki'
                            }}
                        </strong>
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        {{ student.tempat_lahir || '-' }},
                        {{ student.tgl_lahir || '-' }}
                    </div>
                </div>

                <button
                    type="button"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600"
                    @click="handlePrintSummary"
                >
                    <Printer class="size-3.5" />
                    Cetak Ringkas
                </button>
            </div>

            <div class="space-y-3 p-4">
                <div
                    class="grid grid-cols-1 gap-2.5 rounded-xl border border-border bg-card p-3.5 text-[11px] sm:grid-cols-2"
                >
                    <div>
                        <span class="block text-muted-foreground">
                            Asal RA / TK / PAUD
                        </span>
                        <strong class="text-foreground">
                            {{ student.asal_sekolah || '-' }}
                        </strong>
                    </div>
                    <div>
                        <span class="block text-muted-foreground">
                            Tanggal Masuk Madrasah
                        </span>
                        <strong class="text-foreground">
                            {{ student.tgl_masuk || '-' }}
                        </strong>
                    </div>
                    <div>
                        <span class="block text-muted-foreground">
                            Nama Ayah / Ibu Kandung
                        </span>
                        <strong class="text-foreground">
                            {{ student.ayah_nama || '-' }} /
                            {{ student.ibu_nama || '-' }}
                        </strong>
                    </div>
                    <div>
                        <span class="block text-muted-foreground">
                            Status Bantuan Sosial (PIP)
                        </span>
                        <strong class="text-foreground">
                            {{
                                student.status_pip === 'Ya'
                                    ? `Penerima PIP (${student.no_kip || 'Aktif'})`
                                    : 'Bukan Penerima PIP'
                            }}
                        </strong>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-muted-foreground">
                            Alamat Tempat Tinggal
                        </span>
                        <strong class="text-foreground">
                            {{ student.alamat_ringkas }}
                        </strong>
                    </div>
                    <div
                        v-if="student.status_siswa !== 'Aktif'"
                        class="border-t border-border pt-2 sm:col-span-2"
                    >
                        <span
                            class="block font-bold text-purple-700 dark:text-purple-400"
                        >
                            Riwayat Keluar / Nomor Seri Ijazah MI
                        </span>
                        <strong class="text-foreground">
                            {{ student.status_siswa }} ({{
                                student.tgl_keluar || '-'
                            }}) — No. Seri Ijazah MI:
                            {{ student.no_seri_ijazah_madrasah || '-' }}
                            <template v-if="student.sekolah_tujuan">
                                | Tujuan: {{ student.sekolah_tujuan }}
                            </template>
                        </strong>
                    </div>
                </div>

                <!-- Rekap Nilai RDM Smt 1 - 12 -->
                <div class="rounded-xl border border-border bg-card p-3.5">
                    <div
                        class="mb-2 flex flex-wrap items-center justify-between gap-2 font-bold text-foreground"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <GraduationCap
                                class="size-4 text-emerald-600 dark:text-emerald-400"
                            />
                            Rekap Rata-Rata Nilai RDM MI (Smt 1 - 12)
                        </span>
                        <span
                            class="rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-mono text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300"
                        >
                            Rata-rata:
                            {{
                                student.rdm_overall !== null
                                    ? student.rdm_overall.toFixed(2)
                                    : '-'
                            }}
                        </span>
                    </div>

                    <div
                        class="grid grid-cols-3 gap-1.5 text-center font-mono text-[11px] sm:grid-cols-6"
                    >
                        <div
                            v-for="item in student.rdm_semesters"
                            :key="item.semester"
                            class="rounded-lg border border-border bg-muted/40 p-2"
                        >
                            <div class="text-[9px] text-muted-foreground">
                                SMT {{ item.semester }} (Kls {{ item.kelas }})
                            </div>
                            <div class="font-bold text-foreground">
                                {{
                                    item.avg !== null
                                        ? item.avg.toFixed(1)
                                        : '-'
                                }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kontainer Cetak Ringkas Ber-Kop Resmi -->
        <div v-if="student" ref="printAreaRef" class="hidden">
            <div
                class="mx-auto max-w-[210mm] space-y-4 bg-white p-6 text-xs text-black"
            >
                <OfficialKopSurat :profile="profile" />

                <div class="text-center">
                    <div class="text-sm font-bold underline uppercase">
                        RINGKASAN DATA PESERTA DIDIK &amp; REKAP NILAI RDM MI
                    </div>
                    <div class="text-[11px]">
                        Dicetak melalui Layanan Mandiri NISN pada
                        {{ tanggalCetak }}
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div
                        class="flex h-32 w-24 shrink-0 items-center justify-center overflow-hidden border border-slate-800"
                    >
                        <img
                            v-if="student.foto_url"
                            :src="student.foto_url"
                            :alt="student.nama"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="text-[10px] font-bold">
                            FOTO 3x4
                        </span>
                    </div>

                    <table
                        class="w-full border-collapse border border-slate-400 text-[11px]"
                    >
                        <tbody>
                            <tr>
                                <td class="w-44 border border-slate-400 p-1.5">
                                    Nama Lengkap
                                </td>
                                <td
                                    class="border border-slate-400 p-1.5 font-bold uppercase"
                                >
                                    {{ student.nama }}
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 p-1.5">
                                    NISN / NIS Lokal
                                </td>
                                <td
                                    class="border border-slate-400 p-1.5 font-mono"
                                >
                                    {{ student.nisn }} /
                                    {{ student.nis_lokal || '-' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 p-1.5">
                                    Rombel / Status
                                </td>
                                <td class="border border-slate-400 p-1.5">
                                    Kelas {{ student.rombel || '-' }} ({{
                                        student.status_siswa
                                    }})
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 p-1.5">
                                    Tempat, Tanggal Lahir
                                </td>
                                <td class="border border-slate-400 p-1.5">
                                    {{ student.tempat_lahir || '-' }},
                                    {{ student.tgl_lahir || '-' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 p-1.5">
                                    Orang Tua (Ayah / Ibu)
                                </td>
                                <td class="border border-slate-400 p-1.5">
                                    {{ student.ayah_nama || '-' }} /
                                    {{ student.ibu_nama || '-' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 p-1.5">
                                    Alamat
                                </td>
                                <td class="border border-slate-400 p-1.5">
                                    {{ student.alamat_ringkas }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div>
                    <div class="mb-1.5 font-bold">
                        Rekap Rata-Rata Nilai RDM MI (Rata-rata Keseluruhan:
                        {{
                            student.rdm_overall !== null
                                ? student.rdm_overall.toFixed(2)
                                : '-'
                        }})
                    </div>
                    <table
                        class="w-full border-collapse border border-slate-400 text-center font-mono text-[10px]"
                    >
                        <thead class="bg-slate-100">
                            <tr>
                                <th
                                    v-for="item in student.rdm_semesters"
                                    :key="`p-th-${item.semester}`"
                                    class="border border-slate-400 p-1"
                                >
                                    S{{ item.semester }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td
                                    v-for="item in student.rdm_semesters"
                                    :key="`p-td-${item.semester}`"
                                    class="border border-slate-400 p-1"
                                >
                                    {{
                                        item.avg !== null
                                            ? item.avg.toFixed(1)
                                            : '-'
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
