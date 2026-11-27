<script setup lang="ts">
import { computed, useId } from 'vue';
import { smoothPath, toPoints } from '@/lib/chart';

const props = withDefaults(
    defineProps<{
        data: number[];
        color?: string;
        height?: number;
        strokeWidth?: number;
    }>(),
    {
        color: '#6366f1',
        height: 36,
        strokeWidth: 2,
    },
);

const gradientId = `spark-${useId()}`;
const width = 120;

const points = computed(() => {
    const values = props.data.length > 1 ? props.data : [0, ...props.data];

    return toPoints(values, width, props.height, 3);
});

const linePath = computed(() => smoothPath(points.value));

const areaPath = computed(() => {
    if (points.value.length === 0) {
        return '';
    }

    const first = points.value[0];
    const last = points.value[points.value.length - 1];

    return `${linePath.value} L ${last.x} ${props.height} L ${first.x} ${props.height} Z`;
});
</script>

<template>
    <svg
        :viewBox="`0 0 ${width} ${height}`"
        fill="none"
        preserveAspectRatio="none"
        aria-hidden="true"
    >
        <defs>
            <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" :stop-color="color" stop-opacity="0.28" />
                <stop offset="100%" :stop-color="color" stop-opacity="0" />
            </linearGradient>
        </defs>
        <path :d="areaPath" :fill="`url(#${gradientId})`" />
        <path
            :d="linePath"
            :stroke="color"
            :stroke-width="strokeWidth"
            stroke-linecap="round"
            stroke-linejoin="round"
            vector-effect="non-scaling-stroke"
        />
    </svg>
</template>
