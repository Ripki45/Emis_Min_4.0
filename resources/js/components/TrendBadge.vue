<script setup lang="ts">
import { ArrowDownRight, ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        value: number;
        suffix?: string;
        invert?: boolean;
        class?: string;
    }>(),
    {
        suffix: 'vs previous 30 days',
        invert: false,
    },
);

const isPositive = computed(() =>
    props.invert ? props.value <= 0 : props.value >= 0,
);

const display = computed(() => {
    const absolute = Math.abs(props.value);

    return `${absolute.toFixed(absolute % 1 === 0 ? 0 : 1)}%`;
});
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums',
                isPositive
                    ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                    : 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                props.class,
            )
        "
        :title="suffix"
    >
        <component
            :is="value >= 0 ? ArrowUpRight : ArrowDownRight"
            class="size-3"
        />
        {{ display }}
    </span>
</template>
