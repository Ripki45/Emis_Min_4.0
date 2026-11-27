<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { updateAppearance } = useAppearance();

function toggle() {
    const isDark = document.documentElement.classList.contains('dark');

    updateAppearance(isDark ? 'light' : 'dark');
}
</script>

<template>
    <button
        type="button"
        class="inline-flex size-9 items-center justify-center rounded-lg border border-border/70 bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
        aria-label="Toggle color theme"
        @click="toggle"
    >
        <Sun class="hidden size-4 dark:block" />
        <Moon class="size-4 dark:hidden" />
    </button>
</template>
