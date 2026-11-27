<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-xl bg-gradient-to-br from-primary via-primary to-chart-2 text-primary-foreground shadow-sm shadow-primary/30"
    >
        <AppLogoIcon class="size-5 fill-current" />
    </div>
    <div
        class="ml-2 grid flex-1 text-left text-sm group-data-[collapsible=icon]:hidden"
    >
        <span class="truncate leading-tight font-semibold">{{ name }}</span>
        <span
            class="text-[10px] font-medium tracking-[0.16em] text-muted-foreground uppercase"
        >
            Admin suite
        </span>
    </div>
</template>
