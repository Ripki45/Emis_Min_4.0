<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { smoothPath } from '@/lib/chart';
import { formatCurrency } from '@/lib/format';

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
        showGrid?: boolean;
    }>(),
    {
        color: '#6366f1',
        height: 260,
        formatter: (value: number) => formatCurrency(value),
        showGrid: true,
    },
);

const chartRef = ref<HTMLDivElement | null>(null);
const hoveredIndex = ref<number | null>(null);
const gradientId = `area-${useId()}`;

const values = computed(() => props.data.map((item) => item.value));
const max = computed(() => Math.max(...values.value, 1));
const min = 0;

const points = computed(() =>
    props.data.map((item, index) => {
        const x =
            props.data.length > 1
                ? (index / (props.data.length - 1)) * 100
                : 50;
        const ratio = (item.value - min) / (max.value - min || 1);
        const y = 92 - ratio * 84;

        return { x, y };
    }),
);

const linePath = computed(() => smoothPath(points.value));

const areaPath = computed(() => {
    if (points.value.length === 0) {
        return '';
    }

    return `${linePath.value} L 100 92 L 0 92 Z`;
});

const labelIndices = computed(() => {
    const count = Math.min(6, props.data.length);

    if (count <= 1) {
        return [0];
    }

    return Array.from({ length: count }, (_, index) =>
        Math.round((index / (count - 1)) * (props.data.length - 1)),
    );
});

const hovered = computed(() =>
    hoveredIndex.value !== null ? props.data[hoveredIndex.value] : null,
);

const hoverX = computed(() => {
    if (hoveredIndex.value === null) {
        return 0;
    }

    return props.data.length > 1
        ? (hoveredIndex.value / (props.data.length - 1)) * 100
        : 50;
});

const hoverY = computed(() => {
    if (hoveredIndex.value === null) {
        return 0;
    }

    return points.value[hoveredIndex.value]?.y ?? 0;
});

const tooltipTransform = computed(() => {
    if (hoverX.value < 16) {
        return 'translateX(0)';
    }

    if (hoverX.value > 84) {
        return 'translateX(-100%)';
    }

    return 'translateX(-50%)';
});

function handleMove(event: MouseEvent) {
    const element = chartRef.value;

    if (!element || props.data.length === 0) {
        return;
    }

    const rect = element.getBoundingClientRect();
    const ratio = Math.min(
        1,
        Math.max(0, (event.clientX - rect.left) / rect.width),
    );

    hoveredIndex.value = Math.round(ratio * (props.data.length - 1));
}

function clearHover() {
    hoveredIndex.value = null;
}
</script>

<template>
    <div class="w-full">
        <div
            ref="chartRef"
            class="relative w-full cursor-crosshair"
            :style="{ height: `${height}px` }"
            @mousemove="handleMove"
            @mouseleave="clearHover"
        >
            <svg
                class="absolute inset-0 h-full w-full"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                fill="none"
                aria-hidden="true"
            >
                <defs>
                    <linearGradient
                        :id="gradientId"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop
                            offset="0%"
                            :stop-color="color"
                            stop-opacity="0.3"
                        />
                        <stop
                            offset="70%"
                            :stop-color="color"
                            stop-opacity="0.06"
                        />
                        <stop
                            offset="100%"
                            :stop-color="color"
                            stop-opacity="0"
                        />
                    </linearGradient>
                </defs>

                <template v-if="showGrid">
                    <line
                        v-for="step in [8, 29, 50, 71, 92]"
                        :key="step"
                        x1="0"
                        :y1="step"
                        x2="100"
                        :y2="step"
                        stroke="currentColor"
                        stroke-opacity="0.08"
                        stroke-width="1"
                        vector-effect="non-scaling-stroke"
                    />
                </template>

                <path :d="areaPath" :fill="`url(#${gradientId})`" />
                <path
                    :d="linePath"
                    :stroke="color"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    vector-effect="non-scaling-stroke"
                />
            </svg>

            <div
                v-if="hovered"
                class="pointer-events-none absolute inset-y-0 w-px bg-primary/30"
                :style="{ left: `${hoverX}%` }"
            />
            <div
                v-if="hovered"
                class="pointer-events-none absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-card bg-primary shadow-sm"
                :style="{ left: `${hoverX}%`, top: `${hoverY}%` }"
            />

            <div
                v-if="hovered"
                class="pointer-events-none absolute top-0 z-10 rounded-lg border border-border/80 bg-popover/95 px-3 py-2 text-xs shadow-lg backdrop-blur"
                :style="{
                    left: `${hoverX}%`,
                    transform: tooltipTransform,
                }"
            >
                <p class="font-medium text-muted-foreground">
                    {{ hovered.label }}
                </p>
                <p class="mt-0.5 text-sm font-semibold tabular text-foreground">
                    {{ formatter(hovered.value) }}
                </p>
            </div>
        </div>

        <div class="mt-3 flex justify-between text-[11px] text-muted-foreground">
            <span
                v-for="(index, position) in labelIndices"
                :key="index"
                :class="{
                    'text-center': position > 0 && position < labelIndices.length - 1,
                    'text-right': position === labelIndices.length - 1,
                }"
            >
                {{ data[index]?.label }}
            </span>
        </div>
    </div>
</template>
