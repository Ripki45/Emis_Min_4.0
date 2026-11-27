<script setup lang="ts">
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import { formatTanggalIndonesia } from "@/lib/print";
import type { MadrasahProfileData, RdmStudentItem } from "@/types/emis";

const props = defineProps<{
    student: RdmStudentItem;
    profile: MadrasahProfileData;
    subjects: string[];
    semesters: number[];
}>();

const tanggalCetak = formatTanggalIndonesia();

function getScore(subject: string, semester: number): number | null {
    const val = props.student.scores?.[subject]?.[semester];
    return typeof val === "number" && !Number.isNaN(val) ? val : null;
}

function getSubjectAvg(subject: string): string {
    const vals = props.semesters
        .map((smt) => getScore(subject, smt))
        .filter((v): v is number => v !== null);
    if (vals.length === 0) return "-";
    return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(1);
}

function getSemesterAvg(semester: number): string {
    const vals = props.subjects
        .map((subj) => getScore(subj, semester))
        .filter((v): v is number => v !== null);
    if (vals.length === 0) return "-";
    return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(1);
}

function getOverallAvg(): string {
    const smtAvgs = props.semesters
        .map((smt) => {
            const vals = props.subjects
                .map((subj) => getScore(subj, smt))
                .filter((v): v is number => v !== null);
            return vals.length
                ? vals.reduce((a, b) => a + b, 0) / vals.length
                : null;
        })
        .filter((v): v is number => v !== null);

    if (smtAvgs.length === 0) return "-";
    return (smtAvgs.reduce((a, b) => a + b, 0) / smtAvgs.length).toFixed(2);
}
</script>

<template>
    <div
        class="transkrip-rdm page-break mx-auto w-full max-w-[210mm] border border-slate-300 bg-white p-6 text-[10px] text-black shadow-xs"
    >
        <OfficialKopSurat :profile="profile" />

        <div class="my-3 text-center">
            <div class="text-[13px] font-bold underline">
                TRANSKRIP NILAI RAPOR DIGITAL MADRASAH (RDM) MI
            </div>
            <div>
                Semester 1 s.d. 12 (Kelas 1 - 6) | Tahun Pelajaran:
                {{ profile.tahun_pelajaran }}
            </div>
        </div>

        <div class="mb-2.5 text-[11px]">
            <strong>Nama Siswa:</strong>
            <span class="uppercase">{{ student.nama }}</span> |
            <strong>NISN:</strong>
            <span class="font-mono">{{ student.nisn || "-" }}</span> |
            <strong>Rombel:</strong> Kelas {{ student.rombel || "-" }}
        </div>

        <table class="w-full border-collapse border border-slate-800">
            <thead>
                <tr class="bg-slate-100">
                    <th class="border border-slate-800 px-1.5 py-1 text-center">
                        No
                    </th>
                    <th class="border border-slate-800 px-2 py-1 text-left">
                        Mata Pelajaran MI
                    </th>
                    <th
                        v-for="smt in semesters"
                        :key="smt"
                        class="border border-slate-800 px-1 py-1 text-center"
                    >
                        S{{ smt }}
                    </th>
                    <th class="border border-slate-800 px-1.5 py-1 text-center">
                        Rata2
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(subj, idx) in subjects" :key="subj">
                    <td class="border border-slate-800 px-1.5 py-1 text-center">
                        {{ idx + 1 }}
                    </td>
                    <td class="border border-slate-800 px-2 py-1">
                        {{ subj }}
                    </td>
                    <td
                        v-for="smt in semesters"
                        :key="`${subj}-${smt}`"
                        class="border border-slate-800 px-1 py-1 text-center font-mono"
                    >
                        {{
                            getScore(subj, smt) !== null
                                ? getScore(subj, smt)?.toFixed(1)
                                : "-"
                        }}
                    </td>
                    <td
                        class="border border-slate-800 px-1.5 py-1 text-center font-mono font-bold"
                    >
                        {{ getSubjectAvg(subj) }}
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold">
                    <td
                        colspan="2"
                        class="border border-slate-800 px-2 py-1 text-right"
                    >
                        Rata-Rata Semester
                    </td>
                    <td
                        v-for="smt in semesters"
                        :key="`avg-${smt}`"
                        class="border border-slate-800 px-1 py-1 text-center font-mono"
                    >
                        {{ getSemesterAvg(smt) }}
                    </td>
                    <td
                        class="border border-slate-800 px-1.5 py-1 text-center font-mono"
                    >
                        {{ getOverallAvg() }}
                    </td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-5 flex justify-end text-[11px]">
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
.transkrip-rdm {
    font-family: "Times New Roman", Times, serif;
}
</style>
