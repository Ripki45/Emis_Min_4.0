<script setup lang="ts">
import type { Component } from 'vue';
import Sparkline from '@/components/charts/Sparkline.vue';
import TrendBadge from '@/components/TrendBadge.vue';
import { cn } from '@/lib/utils';

type Tone = 'indigo' | 'teal' | 'amber' | 'violet' | 'rose' | 'sky';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string;
        change: number;
        icon: Component;
        spark: number[];
        tone?: Tone;
        caption?: string;
        delay?: string;
    }>(),
    {
        tone: 'indigo',
        caption: 'vs previous 30 days',
        delay: '',
    },
);

const tones: Record<Tone, { tile: string; spark: string }> = {
    indigo: {
        tile: 'bg-indigo-500/10 text-indigo-600 ring-indigo-500/20 dark:text-indigo-300',
        spark: '#6366f1',
    },
    teal: {
        tile: 'bg-teal-500/10 text-teal-600 ring-teal-500/20 dark:text-teal-300',
        spark: '#14b8a6',
    },
    amber: {
        tile: 'bg-amber-500/10 text-amber-600 ring-amber-500/20 dark:text-amber-300',
        spark: '#f59e0b',
    },
    violet: {
        tile: 'bg-violet-500/10 text-violet-600 ring-violet-500/20 dark:text-violet-300',
        spark: '#8b5cf6',
    },
    rose: {
        tile: 'bg-rose-500/10 text-rose-600 ring-rose-500/20 dark:text-rose-300',
        spark: '#f43f5e',
    },
    sky: {
        tile: 'bg-sky-500/10 text-sky-600 ring-sky-500/20 dark:text-sky-300',
        spark: '#0ea5e9',
    },
};

const tone = tones[props.tone];
</script>

<template>
    <article
        :class="
            cn(
                'surface surface-hover animate-fade-up p-5',
                delay,
            )
        "
    >
        <div class="flex items-start justify-between gap-3">
            <span class="icon-tile" :class="tone.tile">
                <component :is="icon" class="size-5" />
            </span>
            <TrendBadge :value="change" :suffix="caption" />
        </div>

        <div class="mt-5">
            <p class="text-sm font-medium text-muted-foreground">{{ label }}</p>
            <p
                class="mt-1 text-2xl font-semibold tracking-tight tabular text-foreground"
            >
                {{ value }}
            </p>
        </div>

        <div class="mt-4 flex items-end justify-between gap-3">
            <p class="text-xs text-muted-foreground">{{ caption }}</p>
            <Sparkline
                :data="spark"
                :color="tone.spark"
                class="h-9 w-24 shrink-0"
            />
        </div>
    </article>
</template>
