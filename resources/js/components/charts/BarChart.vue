<script setup lang="ts">
import { computed } from 'vue';
import { formatCompact } from '@/lib/format';

type Datum = {
    label: string;
    value: number;
};

const props = withDefaults(
    defineProps<{
        data: Datum[];
        color?: string;
        height?: number;
        formatter?: (value: number) => string;
        accentIndex?: number;
    }>(),
    {
        color: '#6366f1',
        height: 220,
        formatter: (value: number) => formatCompact(value),
        accentIndex: -1,
    },
);

const max = computed(() => Math.max(...props.data.map((item) => item.value), 1));
</script>

<template>
    <div class="w-full">
        <div
            class="relative flex w-full items-end gap-2"
            :style="{ height: `${height}px` }"
        >
            <div
                class="pointer-events-none absolute inset-0 flex flex-col justify-between"
                aria-hidden="true"
            >
                <span
                    v-for="line in 4"
                    :key="line"
                    class="border-t border-dashed border-border/60"
                />
            </div>

            <div
                v-for="(item, index) in data"
                :key="item.label"
                class="group relative flex h-full flex-1 items-end"
            >
                <div
                    class="w-full rounded-t-lg transition-all duration-500 ease-out"
                    :class="
                        index === accentIndex
                            ? 'bg-gradient-to-t from-primary/50 to-primary'
                            : 'bg-muted-foreground/25 group-hover:bg-muted-foreground/40'
                    "
                    :style="{
                        height: `${Math.max(2, (item.value / max) * 100)}%`,
                    }"
                />
                <div
                    class="pointer-events-none absolute -top-1 left-1/2 z-10 -translate-x-1/2 -translate-y-full rounded-md border border-border/80 bg-popover px-2 py-1 text-[11px] font-medium whitespace-nowrap opacity-0 shadow-md transition-opacity group-hover:opacity-100"
                >
                    {{ formatter(item.value) }}
                </div>
            </div>
        </div>

        <div class="mt-3 flex gap-2">
            <span
                v-for="(item, index) in data"
                :key="item.label"
                class="flex-1 text-center text-[11px] text-muted-foreground"
                :class="{
                    'font-semibold text-foreground': index === accentIndex,
                }"
            >
                {{ item.label }}
            </span>
        </div>
    </div>
</template>
