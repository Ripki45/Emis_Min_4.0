<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        status: string;
        class?: string;
        dot?: boolean;
    }>(),
    {
        dot: true,
    },
);

type Style = {
    badge: string;
    dot: string;
    label: string;
};

const styles: Record<string, Style> = {
    completed: {
        badge: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
        dot: 'bg-emerald-500',
        label: 'Completed',
    },
    paid: {
        badge: 'bg-teal-500/10 text-teal-700 ring-teal-500/20 dark:text-teal-300',
        dot: 'bg-teal-500',
        label: 'Paid',
    },
    processing: {
        badge: 'bg-indigo-500/10 text-indigo-700 ring-indigo-500/20 dark:text-indigo-300',
        dot: 'bg-indigo-500',
        label: 'Processing',
    },
    shipped: {
        badge: 'bg-sky-500/10 text-sky-700 ring-sky-500/20 dark:text-sky-300',
        dot: 'bg-sky-500',
        label: 'Shipped',
    },
    pending: {
        badge: 'bg-amber-500/10 text-amber-700 ring-amber-500/20 dark:text-amber-300',
        dot: 'bg-amber-500',
        label: 'Pending',
    },
    refunded: {
        badge: 'bg-orange-500/10 text-orange-700 ring-orange-500/20 dark:text-orange-300',
        dot: 'bg-orange-500',
        label: 'Refunded',
    },
    cancelled: {
        badge: 'bg-rose-500/10 text-rose-700 ring-rose-500/20 dark:text-rose-300',
        dot: 'bg-rose-500',
        label: 'Cancelled',
    },
    active: {
        badge: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
        dot: 'bg-emerald-500',
        label: 'Active',
    },
    vip: {
        badge: 'bg-violet-500/10 text-violet-700 ring-violet-500/20 dark:text-violet-300',
        dot: 'bg-violet-500',
        label: 'VIP',
    },
    new: {
        badge: 'bg-blue-500/10 text-blue-700 ring-blue-500/20 dark:text-blue-300',
        dot: 'bg-blue-500',
        label: 'New',
    },
    inactive: {
        badge: 'bg-slate-500/10 text-slate-600 ring-slate-500/20 dark:text-slate-300',
        dot: 'bg-slate-400',
        label: 'Inactive',
    },
    draft: {
        badge: 'bg-amber-500/10 text-amber-700 ring-amber-500/20 dark:text-amber-300',
        dot: 'bg-amber-500',
        label: 'Draft',
    },
    archived: {
        badge: 'bg-slate-500/10 text-slate-600 ring-slate-500/20 dark:text-slate-300',
        dot: 'bg-slate-400',
        label: 'Archived',
    },
};

const style = computed(
    () =>
        styles[props.status.toLowerCase()] ?? {
            badge: 'bg-muted text-muted-foreground ring-border',
            dot: 'bg-muted-foreground',
            label: props.status,
        },
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset',
                style.badge,
                props.class,
            )
        "
    >
        <span
            v-if="dot"
            :class="cn('size-1.5 rounded-full', style.dot)"
            aria-hidden="true"
        />
        {{ style.label }}
    </span>
</template>
