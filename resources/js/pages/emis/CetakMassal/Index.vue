<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import { Printer } from "@lucide/vue";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import BukuIndukSheet from "@/components/emis/BukuIndukSheet.vue";
import KtsCard from "@/components/emis/KtsCard.vue";
import OfficialKopSurat from "@/components/emis/OfficialKopSurat.vue";
import TranskripRdmSheet from "@/components/emis/TranskripRdmSheet.vue";
import PageHeader from "@/components/PageHeader.vue";
import { printElement } from "@/lib/print";
import type {
    MadrasahProfileData,
    RombelOption,
    StudentWithRdmItem,
} from "@/types/emis";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "EMIS MI", href: "/emis/dashboard" },
            { title: "Menu Cetak Massal", href: "/emis/cetak-massal" },
        ],
    },
});

const props = defineProps<{
    students: StudentWithRdmItem[];
    rombels: RombelOption[];
    profile: MadrasahProfileData;
    subjects: string[];
    semesters: number[];
}>();

type DocType = "KTS" | "NOMINATIF" | "BUKU_INDUK" | "TRANSKRIP_RDM";
type SortType = "AZ" | "ZA" | "ROMBEL_AZ" | "NIS";

const docType = ref<DocType>("KTS");
const filterRombel = ref<string>("AKTIF");
const sortBy = ref<SortType>("AZ");
const printAreaRef = ref<HTMLElement | null>(null);

const docLabels: Record<DocType, string> = {
    KTS: "Kartu Tanda Siswa (KTS)",
    NOMINATIF: "Daftar Nominatif & Presensi Siswa",
    BUKU_INDUK: "Lembar Buku Induk Siswa (A4)",
    TRANSKRIP_RDM: "Transkrip Nilai RDM MI (Smt 1 - 12)",
};

const filteredStudents = computed(() => {
    let list = [...props.students];

    if (filterRombel.value === "AKTIF") {
        list = list.filter((s) => s.status_siswa === "Aktif");
    } else if (filterRombel.value === "LULUS") {
        list = list.filter((s) => s.status_siswa === "Lulus");
    } else if (filterRombel.value !== "ALL") {
        list = list.filter((s) => s.rombel === filterRombel.value);
    }

    if (sortBy.value === "AZ") {
        list.sort((a, b) => a.nama.localeCompare(b.nama, "id"));
    } else if (sortBy.value === "ZA") {
        list.sort((a, b) => b.nama.localeCompare(a.nama, "id"));
    } else if (sortBy.value === "ROMBEL_AZ") {
        list.sort(
            (a, b) =>
                (a.rombel ?? "").localeCompare(b.rombel ?? "", "id", {
                    numeric: true,
                }) || a.nama.localeCompare(b.nama, "id"),
        );
    } else if (sortBy.value === "NIS") {
        list.sort((a, b) =>
            (a.nis_lokal ?? "").localeCompare(b.nis_lokal ?? "", "id", {
                numeric: true,
            }),
        );
    }

    return list;
});

function executePrint() {
    if (filteredStudents.value.length === 0) {
        toast.error("Tidak ada siswa yang sesuai filter untuk dicetak.");
        return;
    }
    printElement(
        printAreaRef.value,
        `Cetak Massal ${docLabels[docType.value]} - ${props.profile.nama_madrasah}`,
    );
}
</script>

<template>
    <Head title="Menu Cetak Massal EMIS" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="`Menu Cetak Dokumen Massal EMIS — ${profile.nama_madrasah}`"
            description="Cetak Kartu Tanda Siswa (KTS), Daftar Nominatif, Buku Induk A4 (masking NIK/KK & kop resmi), serta Transkrip RDM secara massal."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    @click="executePrint"
                >
                    <Printer class="size-4" />
                    Cetak Dokumen Sekarang ({{ filteredStudents.length }} Siswa)
                </button>
            </template>
        </PageHeader>

        <!-- Pengaturan Filter & Jenis Dokumen -->
        <section
            class="surface grid grid-cols-1 gap-3 p-4 text-xs md:grid-cols-3"
        >
            <div>
                <label class="mb-1.5 block font-semibold">
                    Jenis Dokumen Massal
                </label>
                <select v-model="docType" class="field font-semibold">
                    <option value="KTS">Kartu Tanda Siswa (KTS)</option>
                    <option value="NOMINATIF">
                        Daftar Nominatif &amp; Presensi Siswa
                    </option>
                    <option value="BUKU_INDUK">
                        Lembar Buku Induk Siswa (A4)
                    </option>
                    <option value="TRANSKRIP_RDM">
                        Transkrip Nilai RDM MI (Smt 1 - 12)
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">
                    Filter Rombel / Status
                </label>
                <select v-model="filterRombel" class="field font-semibold">
                    <option value="ALL">Semua Siswa</option>
                    <option value="AKTIF">Semua Siswa Aktif</option>
                    <option v-for="r in rombels" :key="r.id" :value="r.kode">
                        Kelas {{ r.kode }}
                    </option>
                    <option value="LULUS">Alumni / Lulus MI</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block font-semibold">Urutan Cetak</label>
                <select v-model="sortBy" class="field font-semibold">
                    <option value="AZ">Alfabet (A - Z)</option>
                    <option value="ZA">Alfabet (Z - A)</option>
                    <option value="ROMBEL_AZ">Rombel + Alfabet</option>
                    <option value="NIS">NIS Lokal</option>
                </select>
            </div>
        </section>

        <!-- Area Pratinjau Cetak -->
        <section
            class="space-y-3 rounded-xl border border-border bg-slate-200/80 p-4 dark:bg-slate-900"
        >
            <div class="flex items-center justify-between text-xs font-bold">
                <span>
                    Pratinjau: {{ docLabels[docType] }} ({{
                        filteredStudents.length
                    }}
                    Siswa)
                </span>
            </div>

            <div
                v-if="filteredStudents.length === 0"
                class="rounded-xl border border-dashed border-border bg-card py-14 text-center text-xs text-muted-foreground"
            >
                Tidak ada data siswa yang cocok dengan filter cetak massal.
            </div>

            <div v-else ref="printAreaRef" class="space-y-4">
                <!-- 1. KTS -->
                <div
                    v-if="docType === 'KTS'"
                    class="grid grid-cols-1 gap-3 md:grid-cols-2"
                >
                    <KtsCard
                        v-for="s in filteredStudents"
                        :key="`kts-${s.id}`"
                        :student="s"
                        :profile="profile"
                    />
                </div>

                <!-- 2. DAFTAR NOMINATIF & PRESENSI -->
                <div
                    v-else-if="docType === 'NOMINATIF'"
                    class="mx-auto max-w-[210mm] rounded border border-slate-300 bg-white p-6 text-xs text-black shadow-xs"
                >
                    <OfficialKopSurat :profile="profile" />
                    <div class="my-3 text-center text-sm font-bold uppercase">
                        DAFTAR NOMINATIF PESERTA DIDIK —
                        {{ profile.nama_madrasah }}
                    </div>
                    <table
                        class="w-full border-collapse border border-slate-500 text-[11px]"
                    >
                        <thead class="bg-slate-100">
                            <tr>
                                <th class="border border-slate-500 p-1.5">
                                    No
                                </th>
                                <th class="border border-slate-500 p-1.5">
                                    NISN
                                </th>
                                <th
                                    class="border border-slate-500 p-1.5 text-left"
                                >
                                    Nama Lengkap
                                </th>
                                <th class="border border-slate-500 p-1.5">
                                    L/P
                                </th>
                                <th class="border border-slate-500 p-1.5">
                                    Rombel
                                </th>
                                <th class="border border-slate-500 p-1.5">
                                    Tempat, Tgl Lahir
                                </th>
                                <th class="w-24 border border-slate-500 p-1.5">
                                    Paraf
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(s, idx) in filteredStudents"
                                :key="`nom-${s.id}`"
                            >
                                <td
                                    class="border border-slate-500 p-1.5 text-center"
                                >
                                    {{ idx + 1 }}
                                </td>
                                <td
                                    class="border border-slate-500 p-1.5 text-center font-mono"
                                >
                                    {{ s.nisn || "-" }}
                                </td>
                                <td
                                    class="border border-slate-500 p-1.5 font-bold uppercase"
                                >
                                    {{ s.nama }}
                                </td>
                                <td
                                    class="border border-slate-500 p-1.5 text-center"
                                >
                                    {{ s.jk }}
                                </td>
                                <td
                                    class="border border-slate-500 p-1.5 text-center"
                                >
                                    {{ s.rombel || "-" }}
                                </td>
                                <td class="border border-slate-500 p-1.5">
                                    {{ s.tempat_lahir || "-" }},
                                    {{ s.tgl_lahir || "-" }}
                                </td>
                                <td class="border border-slate-500 p-1.5" />
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- 3. BUKU INDUK A4 MASSAL -->
                <template v-else-if="docType === 'BUKU_INDUK'">
                    <BukuIndukSheet
                        v-for="s in filteredStudents"
                        :key="`bi-${s.id}`"
                        :student="s"
                        :profile="profile"
                    />
                </template>

                <!-- 4. TRANSKRIP RDM MASSAL -->
                <template v-else>
                    <TranskripRdmSheet
                        v-for="s in filteredStudents"
                        :key="`rdm-${s.id}`"
                        :student="s"
                        :profile="profile"
                        :subjects="subjects"
                        :semesters="semesters"
                    />
                </template>
            </div>
        </section>
    </div>
</template>
