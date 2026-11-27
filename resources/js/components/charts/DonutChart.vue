<script setup lang="ts">
import { computed } from 'vue';
import { formatCompact } from '@/lib/format';

type Datum = {
    name: string;
    value: number;
    color: string;
};

const props = withDefaults(
    defineProps<{
        data: Datum[];
        size?: number;
        thickness?: number;
        centerLabel?: string;
        centerValue?: string;
        showLegend?: boolean;
        formatter?: (value: number) => string;
    }>(),
    {
        size: 176,
        thickness: 16,
        centerLabel: 'Total',
        centerValue: undefined,
        showLegend: true,
        formatter: (value: number) => formatCompact(value),
    },
);

const radius = 40;
const circumference = 2 * Math.PI * radius;

const total = computed(() =>
    props.data.reduce((sum, item) => sum + item.value, 0),
);

const segments = computed(() => {
    let offset = 0;

    return props.data.map((item) => {
        const fraction = total.value > 0 ? item.value / total.value : 0;
        const length = fraction * circumference;
        const segment = {
            ...item,
            length: Math.max(0, length - 1.5),
            offset,
            percent: fraction * 100,
        };

        offset += length;

        return segment;
    });
});

const center = computed(
    () => props.centerValue ?? props.formatter(total.value),
);
</script>

<template>
    <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center">
        <div
            class="relative shrink-0"
            :style="{ width: `${size}px`, height: `${size}px` }"
        >
            <svg viewBox="0 0 100 100" class="size-full -rotate-90">
                <circle
                    cx="50"
                    cy="50"
                    :r="radius"
                    fill="none"
                    stroke="currentColor"
                    class="text-muted/70"
                    :stroke-width="thickness"
                />
                <circle
                    v-for="segment in segments"
                    :key="segment.name"
                    cx="50"
                    cy="50"
                    :r="radius"
                    fill="none"
                    :stroke="segment.color"
                    :stroke-width="thickness"
                    :stroke-dasharray="`${segment.length} ${circumference}`"
                    :stroke-dashoffset="-segment.offset"
                    stroke-linecap="round"
                    class="transition-all duration-500"
                >
                    <title>
                        {{ segment.name }}: {{ formatter(segment.value) }} ({{
                            segment.percent.toFixed(1)
                        }}%)
                    </title>
                </circle>
            </svg>

            <div
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"
            >
                <span
                    class="text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                >
                    {{ centerLabel }}
                </span>
                <span class="mt-0.5 text-lg font-semibold tabular">
                    {{ center }}
                </span>
            </div>
        </div>

        <ul v-if="showLegend" class="w-full space-y-2.5">
            <li
                v-for="segment in segments"
                :key="segment.name"
                class="flex items-center gap-2 text-sm"
            >
                <span
                    class="size-2.5 shrink-0 rounded-full"
                    :style="{ backgroundColor: segment.color }"
                />
                <span class="min-w-0 flex-1 truncate text-muted-foreground">
                    {{ segment.name }}
                </span>
                <span class="font-medium tabular">
                    {{ segment.percent.toFixed(0) }}%
                </span>
            </li>
        </ul>
    </div>
</template>
