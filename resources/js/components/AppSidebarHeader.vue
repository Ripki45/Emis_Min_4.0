<script setup lang="ts">
import { Search } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import HeaderUserMenu from '@/components/HeaderUserMenu.vue';
import NotificationMenu from '@/components/NotificationMenu.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useCommandPalette } from '@/composables/useCommandPalette';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { show } = useCommandPalette();
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-border/60 bg-background/80 px-4 backdrop-blur-xl transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <div class="hidden h-5 w-px bg-border sm:block" />
            <div class="hidden min-w-0 sm:block">
                <Breadcrumbs
                    v-if="breadcrumbs && breadcrumbs.length > 0"
                    :breadcrumbs="breadcrumbs"
                />
            </div>
        </div>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            <button
                type="button"
                class="flex h-9 items-center gap-2 rounded-lg border border-border/70 bg-card px-2.5 text-sm text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground md:min-w-[220px]"
                aria-label="Open command palette"
                @click="show"
            >
                <Search class="size-4" />
                <span class="hidden flex-1 text-left md:inline">Search…</span>
                <kbd
                    class="hidden rounded border border-border/80 bg-muted px-1.5 py-0.5 text-[10px] font-medium md:inline-block"
                >
                    ⌘K
                </kbd>
            </button>

            <NotificationMenu />
            <ThemeToggle />

            <div class="mx-1 hidden h-6 w-px bg-border sm:block" />

            <HeaderUserMenu />
        </div>

        <CommandPalette />
    </header>
</template>
