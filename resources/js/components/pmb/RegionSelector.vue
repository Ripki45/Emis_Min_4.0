<script setup lang="ts">
import { Loader2, RefreshCw, Search, X } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

type RegionItem = { id: string; name: string };
type BoxKey = 'prov' | 'kab' | 'kec' | 'desa';

// Cache global & in-flight deduplication agar dua RegionSelector tidak fetch bersamaan
const cache = new Map<string, RegionItem[]>();
const inFlight = new Map<string, Promise<RegionItem[] | null>>();
const EXTERNAL_API_BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api';

async function fetchEndpointWithFallback(
    endpoint: string,
): Promise<RegionItem[] | null> {
    const urls = [`/api/wilayah/${endpoint}`, `${EXTERNAL_API_BASE}/${endpoint}`];

    for (const url of urls) {
        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) continue;
            const data = (await res.json()) as unknown;
            if (Array.isArray(data)) {
                return data as RegionItem[];
            }
        } catch {
            // Coba sumber berikutnya
        }
    }

    return null;
}

async function fetchRegions(
    endpoint: string,
): Promise<{ data: RegionItem[]; failed: boolean }> {
    if (cache.has(endpoint)) {
        return { data: cache.get(endpoint)!, failed: false };
    }

    let pending = inFlight.get(endpoint);
    if (!pending) {
        pending = fetchEndpointWithFallback(endpoint).finally(() => {
            inFlight.delete(endpoint);
        });
        inFlight.set(endpoint, pending);
    }

    const data = await pending;
    if (data !== null) {
        cache.set(endpoint, data);
        return { data, failed: false };
    }

    return { data: [], failed: true };
}

function normalizeName(value: string): string {
    return value.trim().toLowerCase().replace(/\s+/g, ' ');
}

function findRegionMatch(
    list: RegionItem[],
    rawValue: string,
): RegionItem | undefined {
    const q = normalizeName(rawValue);
    if (!q) return undefined;

    return (
        list.find((item) => normalizeName(item.name) === q) ??
        list.find((item) => {
            const name = normalizeName(item.name);
            return (
                name === `kabupaten ${q}` ||
                name === `kota ${q}` ||
                name.replace(/^(kabupaten|kota)\s+/, '') === q
            );
        })
    );
}

const props = withDefaults(
    defineProps<{
        provinsi: string;
        kabupaten: string;
        kecamatan: string;
        desa: string;
        dusun: string;
        alamat: string;
        rt: string;
        rw: string;
        disabled?: boolean;
        alamatLabel?: string;
    }>(),
    {
        disabled: false,
        alamatLabel: 'Alamat Jalan / Kampung',
    },
);

const emit = defineEmits<{
    (e: 'update:provinsi', v: string): void;
    (e: 'update:kabupaten', v: string): void;
    (e: 'update:kecamatan', v: string): void;
    (e: 'update:desa', v: string): void;
    (e: 'update:dusun', v: string): void;
    (e: 'update:alamat', v: string): void;
    (e: 'update:rt', v: string): void;
    (e: 'update:rw', v: string): void;
}>();

const provinces = ref<RegionItem[]>([]);
const regencies = ref<RegionItem[]>([]);
const districts = ref<RegionItem[]>([]);
const villages = ref<RegionItem[]>([]);

const selectedProvId = ref<string | null>(null);
const selectedRegId = ref<string | null>(null);
const selectedDistId = ref<string | null>(null);

const loadingBox = ref<BoxKey | null>(null);
const failedBox = ref<BoxKey | null>(null);
const openBox = ref<BoxKey | null>(null);
// Hanya menyaring saat user benar-benar mengetik, sehingga fokus awal selalu menampilkan semua opsi
const filteringBox = ref<BoxKey | null>(null);

let blurTimer: ReturnType<typeof setTimeout> | null = null;
let syncRunning = false;

function filterList(
    list: RegionItem[],
    value: string,
    box: BoxKey,
    limit: number,
): RegionItem[] {
    if (filteringBox.value !== box) {
        return list.slice(0, limit);
    }
    const q = normalizeName(value);
    if (!q) return list.slice(0, limit);
    return list
        .filter((item) => normalizeName(item.name).includes(q))
        .slice(0, limit);
}

const filteredProvinces = computed(() =>
    filterList(provinces.value, props.provinsi, 'prov', 60),
);
const filteredRegencies = computed(() =>
    filterList(regencies.value, props.kabupaten, 'kab', 80),
);
const filteredDistricts = computed(() =>
    filterList(districts.value, props.kecamatan, 'kec', 80),
);
const filteredVillages = computed(() =>
    filterList(villages.value, props.desa, 'desa', 100),
);

async function loadProvinces(): Promise<void> {
    if (provinces.value.length > 0) return;
    loadingBox.value = 'prov';
    failedBox.value = failedBox.value === 'prov' ? null : failedBox.value;
    const { data, failed } = await fetchRegions('provinces.json');
    provinces.value = data;
    if (failed) failedBox.value = 'prov';
    if (loadingBox.value === 'prov') loadingBox.value = null;
}

async function loadRegenciesFor(provId: string): Promise<void> {
    loadingBox.value = 'kab';
    failedBox.value = failedBox.value === 'kab' ? null : failedBox.value;
    const { data, failed } = await fetchRegions(`regencies/${provId}.json`);
    if (selectedProvId.value === provId) {
        regencies.value = data;
        if (failed) failedBox.value = 'kab';
    }
    if (loadingBox.value === 'kab') loadingBox.value = null;
}

async function loadDistrictsFor(regId: string): Promise<void> {
    loadingBox.value = 'kec';
    failedBox.value = failedBox.value === 'kec' ? null : failedBox.value;
    const { data, failed } = await fetchRegions(`districts/${regId}.json`);
    if (selectedRegId.value === regId) {
        districts.value = data;
        if (failed) failedBox.value = 'kec';
    }
    if (loadingBox.value === 'kec') loadingBox.value = null;
}

async function loadVillagesFor(distId: string): Promise<void> {
    loadingBox.value = 'desa';
    failedBox.value = failedBox.value === 'desa' ? null : failedBox.value;
    const { data, failed } = await fetchRegions(`villages/${distId}.json`);
    if (selectedDistId.value === distId) {
        villages.value = data;
        if (failed) failedBox.value = 'desa';
    }
    if (loadingBox.value === 'desa') loadingBox.value = null;
}

async function syncCascadeFromProps(): Promise<void> {
    if (syncRunning) return;
    syncRunning = true;
    try {
        await loadProvinces();

        const matchedProv = findRegionMatch(provinces.value, props.provinsi);
        if (!matchedProv) {
            selectedProvId.value = null;
            selectedRegId.value = null;
            selectedDistId.value = null;
            regencies.value = [];
            districts.value = [];
            villages.value = [];
            return;
        }

        if (
            selectedProvId.value !== matchedProv.id ||
            regencies.value.length === 0
        ) {
            selectedProvId.value = matchedProv.id;
            await loadRegenciesFor(matchedProv.id);
        }

        const matchedReg = findRegionMatch(regencies.value, props.kabupaten);
        if (!matchedReg) {
            selectedRegId.value = null;
            selectedDistId.value = null;
            districts.value = [];
            villages.value = [];
            return;
        }

        if (
            selectedRegId.value !== matchedReg.id ||
            districts.value.length === 0
        ) {
            selectedRegId.value = matchedReg.id;
            await loadDistrictsFor(matchedReg.id);
        }

        const matchedDist = findRegionMatch(districts.value, props.kecamatan);
        if (!matchedDist) {
            selectedDistId.value = null;
            villages.value = [];
            return;
        }

        if (
            selectedDistId.value !== matchedDist.id ||
            villages.value.length === 0
        ) {
            selectedDistId.value = matchedDist.id;
            await loadVillagesFor(matchedDist.id);
        }
    } finally {
        syncRunning = false;
    }
}

async function openDropdown(box: BoxKey) {
    if (props.disabled) return;
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    openBox.value = box;
    filteringBox.value = null;

    if (box === 'prov' && provinces.value.length === 0) {
        await loadProvinces();
    } else if (
        (box === 'kab' && regencies.value.length === 0) ||
        (box === 'kec' && districts.value.length === 0) ||
        (box === 'desa' && villages.value.length === 0)
    ) {
        await syncCascadeFromProps();
    }
}

function closeDelayed(box: BoxKey) {
    if (blurTimer) clearTimeout(blurTimer);
    blurTimer = setTimeout(() => {
        if (openBox.value === box) {
            openBox.value = null;
            filteringBox.value = null;
        }
    }, 160);
}

async function retryBox(box: BoxKey) {
    failedBox.value = null;
    if (box === 'prov') {
        provinces.value = [];
        await loadProvinces();
    } else if (box === 'kab' && selectedProvId.value) {
        await loadRegenciesFor(selectedProvId.value);
    } else if (box === 'kec' && selectedRegId.value) {
        await loadDistrictsFor(selectedRegId.value);
    } else if (box === 'desa' && selectedDistId.value) {
        await loadVillagesFor(selectedDistId.value);
    } else {
        await syncCascadeFromProps();
    }
}

async function selectProvince(item: RegionItem) {
    emit('update:provinsi', item.name);
    emit('update:kabupaten', '');
    emit('update:kecamatan', '');
    emit('update:desa', '');
    selectedProvId.value = item.id;
    selectedRegId.value = null;
    selectedDistId.value = null;
    districts.value = [];
    villages.value = [];
    openBox.value = null;
    filteringBox.value = null;
    await loadRegenciesFor(item.id);
}

async function selectRegency(item: RegionItem) {
    emit('update:kabupaten', item.name);
    emit('update:kecamatan', '');
    emit('update:desa', '');
    selectedRegId.value = item.id;
    selectedDistId.value = null;
    villages.value = [];
    openBox.value = null;
    filteringBox.value = null;
    await loadDistrictsFor(item.id);
}

async function selectDistrict(item: RegionItem) {
    emit('update:kecamatan', item.name);
    emit('update:desa', '');
    selectedDistId.value = item.id;
    openBox.value = null;
    filteringBox.value = null;
    await loadVillagesFor(item.id);
}

function selectVillage(item: RegionItem) {
    emit('update:desa', item.name);
    openBox.value = null;
    filteringBox.value = null;
}

async function onInputField(box: BoxKey, val: string) {
    openBox.value = box;
    filteringBox.value = box;

    if (box === 'prov') {
        emit('update:provinsi', val);
        const match = findRegionMatch(provinces.value, val);
        if (match && match.id !== selectedProvId.value) {
            selectedProvId.value = match.id;
            selectedRegId.value = null;
            selectedDistId.value = null;
            districts.value = [];
            villages.value = [];
            await loadRegenciesFor(match.id);
        } else if (!match) {
            selectedProvId.value = null;
            selectedRegId.value = null;
            selectedDistId.value = null;
            regencies.value = [];
            districts.value = [];
            villages.value = [];
        }
    } else if (box === 'kab') {
        emit('update:kabupaten', val);
        const match = findRegionMatch(regencies.value, val);
        if (match && match.id !== selectedRegId.value) {
            selectedRegId.value = match.id;
            selectedDistId.value = null;
            villages.value = [];
            await loadDistrictsFor(match.id);
        } else if (!match) {
            selectedRegId.value = null;
            selectedDistId.value = null;
            districts.value = [];
            villages.value = [];
        }
    } else if (box === 'kec') {
        emit('update:kecamatan', val);
        const match = findRegionMatch(districts.value, val);
        if (match && match.id !== selectedDistId.value) {
            selectedDistId.value = match.id;
            await loadVillagesFor(match.id);
        } else if (!match) {
            selectedDistId.value = null;
            villages.value = [];
        }
    } else {
        emit('update:desa', val);
    }
}

function clearField(box: BoxKey) {
    if (props.disabled) return;
    if (box === 'prov') {
        emit('update:provinsi', '');
        emit('update:kabupaten', '');
        emit('update:kecamatan', '');
        emit('update:desa', '');
        selectedProvId.value = null;
        selectedRegId.value = null;
        selectedDistId.value = null;
        regencies.value = [];
        districts.value = [];
        villages.value = [];
    } else if (box === 'kab') {
        emit('update:kabupaten', '');
        emit('update:kecamatan', '');
        emit('update:desa', '');
        selectedRegId.value = null;
        selectedDistId.value = null;
        districts.value = [];
        villages.value = [];
    } else if (box === 'kec') {
        emit('update:kecamatan', '');
        emit('update:desa', '');
        selectedDistId.value = null;
        villages.value = [];
    } else {
        emit('update:desa', '');
    }
    openBox.value = box;
    filteringBox.value = box;
}

watch(
    () => [props.provinsi, props.kabupaten, props.kecamatan],
    () => {
        if (!openBox.value) {
            void syncCascadeFromProps();
        }
    },
);

onMounted(() => {
    void syncCascadeFromProps();
});

onUnmounted(() => {
    if (blurTimer) clearTimeout(blurTimer);
});
</script>

<template>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <!-- Provinsi -->
        <div class="relative">
            <label class="mb-1.5 block font-semibold">Provinsi</label>
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    :value="provinsi"
                    type="text"
                    :disabled="disabled"
                    placeholder="Cari atau ketik Provinsi…"
                    class="field pr-8 pl-8 uppercase"
                    @focus="openDropdown('prov')"
                    @blur="closeDelayed('prov')"
                    @input="
                        onInputField(
                            'prov',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <button
                    v-if="provinsi && !disabled"
                    type="button"
                    tabindex="-1"
                    title="Hapus Provinsi"
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @mousedown.prevent="clearField('prov')"
                >
                    <X class="size-3.5" />
                </button>
            </div>
            <div
                v-if="openBox === 'prov' && !disabled"
                class="absolute z-30 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-border bg-popover p-1 text-xs shadow-lg"
            >
                <div
                    v-if="loadingBox === 'prov'"
                    class="flex items-center gap-2 px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    <Loader2 class="size-3.5 animate-spin" />
                    <span>Memuat daftar provinsi…</span>
                </div>
                <div
                    v-else-if="failedBox === 'prov'"
                    class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-destructive"
                >
                    <span>Gagal memuat data provinsi.</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 font-semibold underline"
                        @mousedown.prevent="retryBox('prov')"
                    >
                        <RefreshCw class="size-3" />
                        Coba lagi
                    </button>
                </div>
                <template v-else>
                    <button
                        v-for="item in filteredProvinces"
                        :key="item.id"
                        type="button"
                        class="block w-full rounded px-2.5 py-1.5 text-left hover:bg-emerald-600 hover:text-white"
                        :class="{
                            'bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300':
                                item.id === selectedProvId,
                        }"
                        @mousedown.prevent="selectProvince(item)"
                    >
                        {{ item.name }}
                    </button>
                    <div
                        v-if="filteredProvinces.length === 0"
                        class="px-2.5 py-2 text-[11px] text-muted-foreground"
                    >
                        Tidak ada di daftar — ketikan Anda otomatis disimpan
                        secara manual.
                    </div>
                </template>
            </div>
        </div>

        <!-- Kabupaten / Kota -->
        <div class="relative">
            <label class="mb-1.5 block font-semibold">Kabupaten / Kota</label>
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    :value="kabupaten"
                    type="text"
                    :disabled="disabled"
                    placeholder="Cari atau ketik Kabupaten…"
                    class="field pr-8 pl-8 uppercase"
                    @focus="openDropdown('kab')"
                    @blur="closeDelayed('kab')"
                    @input="
                        onInputField(
                            'kab',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <button
                    v-if="kabupaten && !disabled"
                    type="button"
                    tabindex="-1"
                    title="Hapus Kabupaten"
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @mousedown.prevent="clearField('kab')"
                >
                    <X class="size-3.5" />
                </button>
            </div>
            <div
                v-if="openBox === 'kab' && !disabled"
                class="absolute z-30 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-border bg-popover p-1 text-xs shadow-lg"
            >
                <div
                    v-if="loadingBox === 'kab'"
                    class="flex items-center gap-2 px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    <Loader2 class="size-3.5 animate-spin" />
                    <span>Memuat kabupaten/kota…</span>
                </div>
                <div
                    v-else-if="failedBox === 'kab'"
                    class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-destructive"
                >
                    <span>Gagal memuat kabupaten/kota.</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 font-semibold underline"
                        @mousedown.prevent="retryBox('kab')"
                    >
                        <RefreshCw class="size-3" />
                        Coba lagi
                    </button>
                </div>
                <div
                    v-else-if="regencies.length === 0"
                    class="px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    Pilih Provinsi dari daftar terlebih dahulu, atau ketik
                    manual.
                </div>
                <template v-else>
                    <button
                        v-for="item in filteredRegencies"
                        :key="item.id"
                        type="button"
                        class="block w-full rounded px-2.5 py-1.5 text-left hover:bg-emerald-600 hover:text-white"
                        :class="{
                            'bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300':
                                item.id === selectedRegId,
                        }"
                        @mousedown.prevent="selectRegency(item)"
                    >
                        {{ item.name }}
                    </button>
                    <div
                        v-if="filteredRegencies.length === 0"
                        class="px-2.5 py-2 text-[11px] text-muted-foreground"
                    >
                        Tidak ditemukan — tersimpan sebagai input manual.
                    </div>
                </template>
            </div>
        </div>

        <!-- Kecamatan -->
        <div class="relative">
            <label class="mb-1.5 block font-semibold">Kecamatan</label>
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    :value="kecamatan"
                    type="text"
                    :disabled="disabled"
                    placeholder="Cari atau ketik Kecamatan…"
                    class="field pr-8 pl-8 uppercase"
                    @focus="openDropdown('kec')"
                    @blur="closeDelayed('kec')"
                    @input="
                        onInputField(
                            'kec',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <button
                    v-if="kecamatan && !disabled"
                    type="button"
                    tabindex="-1"
                    title="Hapus Kecamatan"
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @mousedown.prevent="clearField('kec')"
                >
                    <X class="size-3.5" />
                </button>
            </div>
            <div
                v-if="openBox === 'kec' && !disabled"
                class="absolute z-30 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-border bg-popover p-1 text-xs shadow-lg"
            >
                <div
                    v-if="loadingBox === 'kec'"
                    class="flex items-center gap-2 px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    <Loader2 class="size-3.5 animate-spin" />
                    <span>Memuat kecamatan…</span>
                </div>
                <div
                    v-else-if="failedBox === 'kec'"
                    class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-destructive"
                >
                    <span>Gagal memuat kecamatan.</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 font-semibold underline"
                        @mousedown.prevent="retryBox('kec')"
                    >
                        <RefreshCw class="size-3" />
                        Coba lagi
                    </button>
                </div>
                <div
                    v-else-if="districts.length === 0"
                    class="px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    Pilih Kabupaten/Kota dari daftar terlebih dahulu, atau ketik
                    manual.
                </div>
                <template v-else>
                    <button
                        v-for="item in filteredDistricts"
                        :key="item.id"
                        type="button"
                        class="block w-full rounded px-2.5 py-1.5 text-left hover:bg-emerald-600 hover:text-white"
                        :class="{
                            'bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300':
                                item.id === selectedDistId,
                        }"
                        @mousedown.prevent="selectDistrict(item)"
                    >
                        {{ item.name }}
                    </button>
                    <div
                        v-if="filteredDistricts.length === 0"
                        class="px-2.5 py-2 text-[11px] text-muted-foreground"
                    >
                        Tidak ditemukan — tersimpan sebagai input manual.
                    </div>
                </template>
            </div>
        </div>

        <!-- Desa / Kelurahan -->
        <div class="relative">
            <label class="mb-1.5 block font-semibold">Desa / Kelurahan</label>
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    :value="desa"
                    type="text"
                    :disabled="disabled"
                    placeholder="Cari atau ketik Desa…"
                    class="field pr-8 pl-8 uppercase"
                    @focus="openDropdown('desa')"
                    @blur="closeDelayed('desa')"
                    @input="
                        onInputField(
                            'desa',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <button
                    v-if="desa && !disabled"
                    type="button"
                    tabindex="-1"
                    title="Hapus Desa"
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @mousedown.prevent="clearField('desa')"
                >
                    <X class="size-3.5" />
                </button>
            </div>
            <div
                v-if="openBox === 'desa' && !disabled"
                class="absolute z-30 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-border bg-popover p-1 text-xs shadow-lg"
            >
                <div
                    v-if="loadingBox === 'desa'"
                    class="flex items-center gap-2 px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    <Loader2 class="size-3.5 animate-spin" />
                    <span>Memuat desa/kelurahan…</span>
                </div>
                <div
                    v-else-if="failedBox === 'desa'"
                    class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-destructive"
                >
                    <span>Gagal memuat desa/kelurahan.</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 font-semibold underline"
                        @mousedown.prevent="retryBox('desa')"
                    >
                        <RefreshCw class="size-3" />
                        Coba lagi
                    </button>
                </div>
                <div
                    v-else-if="villages.length === 0"
                    class="px-2.5 py-2 text-[11px] text-muted-foreground"
                >
                    Pilih Kecamatan dari daftar terlebih dahulu, atau ketik
                    manual.
                </div>
                <template v-else>
                    <button
                        v-for="item in filteredVillages"
                        :key="item.id"
                        type="button"
                        class="block w-full rounded px-2.5 py-1.5 text-left hover:bg-emerald-600 hover:text-white"
                        :class="{
                            'bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300':
                                normalizeName(item.name) ===
                                normalizeName(desa),
                        }"
                        @mousedown.prevent="selectVillage(item)"
                    >
                        {{ item.name }}
                    </button>
                    <div
                        v-if="filteredVillages.length === 0"
                        class="px-2.5 py-2 text-[11px] text-muted-foreground"
                    >
                        Tidak ditemukan — tersimpan sebagai input manual.
                    </div>
                </template>
            </div>
        </div>

        <!-- Dusun -->
        <div>
            <label class="mb-1.5 block font-semibold">Dusun / Lingkungan</label>
            <input
                :value="dusun"
                type="text"
                :disabled="disabled"
                placeholder="Ketik nama Dusun…"
                class="field uppercase"
                @input="
                    emit(
                        'update:dusun',
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </div>

        <!-- RT / RW -->
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="mb-1.5 block font-semibold">RT</label>
                <input
                    :value="rt"
                    type="text"
                    maxlength="5"
                    :disabled="disabled"
                    placeholder="001"
                    class="field font-mono"
                    @input="
                        emit(
                            'update:rt',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
            <div>
                <label class="mb-1.5 block font-semibold">RW</label>
                <input
                    :value="rw"
                    type="text"
                    maxlength="5"
                    :disabled="disabled"
                    placeholder="001"
                    class="field font-mono"
                    @input="
                        emit(
                            'update:rw',
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
            </div>
        </div>

        <!-- Alamat Lengkap -->
        <div class="md:col-span-3">
            <label class="mb-1.5 block font-semibold">{{ alamatLabel }}</label>
            <input
                :value="alamat"
                type="text"
                :disabled="disabled"
                placeholder="Nama jalan, blok, nomor rumah, atau patokan…"
                class="field"
                @input="
                    emit(
                        'update:alamat',
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </div>
    </div>
</template>
