<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, CornerDownLeft, Search } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useCommandPalette } from '@/composables/useCommandPalette';
import { navGroups } from '@/lib/navigation';
import type { NavItem } from '@/types';

type PaletteItem = NavItem & { group: string };

const { open } = useCommandPalette();

const query = ref('');
const activeIndex = ref(0);
const inputRef = ref<HTMLInputElement | null>(null);

const items = computed<PaletteItem[]>(() =>
    navGroups.flatMap((group) =>
        group.items.map((item) => ({ ...item, group: group.label })),
    ),
);

const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (!term) {
        return items.value;
    }

    return items.value.filter(
        (item) =>
            item.title.toLowerCase().includes(term) ||
            item.group.toLowerCase().includes(term),
    );
});

watch(open, async (value) => {
    if (!value) {
        return;
    }

    query.value = '';
    activeIndex.value = 0;
    await nextTick();
    inputRef.value?.focus();
});

watch(filtered, () => {
    activeIndex.value = 0;
});

function move(delta: number) {
    const total = filtered.value.length;

    if (total === 0) {
        return;
    }

    activeIndex.value = (activeIndex.value + delta + total) % total;
}

function select(item: PaletteItem) {
    open.value = false;
    router.visit(String(item.href));
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        move(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        move(-1);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        const item = filtered.value[activeIndex.value];

        if (item) {
            select(item);
        }
    }
}

function handleShortcut(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = !open.value;
    }
}

onMounted(() => window.addEventListener('keydown', handleShortcut));
onUnmounted(() => window.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="top-[16%] max-w-xl translate-y-0 gap-0 overflow-hidden p-0"
            :show-close-button="false"
        >
            <DialogTitle class="sr-only">Command palette</DialogTitle>
            <DialogDescription class="sr-only">
                Search pages and quickly navigate around the dashboard.
            </DialogDescription>

            <div
                class="flex items-center gap-3 border-b border-border/70 px-4"
            >
                <Search class="size-4 shrink-0 text-muted-foreground" />
                <input
                    ref="inputRef"
                    v-model="query"
                    type="text"
                    class="h-12 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground/70"
                    placeholder="Search pages, reports and settings…"
                    @keydown="handleKeydown"
                />
                <kbd
                    class="hidden rounded border border-border/80 bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground sm:inline-block"
                >
                    ESC
                </kbd>
            </div>

            <div class="max-h-[320px] overflow-y-auto p-2">
                <p
                    v-if="filtered.length === 0"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    No results found for “{{ query }}”.
                </p>

                <button
                    v-for="(item, index) in filtered"
                    :key="String(item.href)"
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm transition-colors"
                    :class="
                        index === activeIndex
                            ? 'bg-accent text-accent-foreground'
                            : 'text-foreground hover:bg-muted'
                    "
                    @mouseenter="activeIndex = index"
                    @click="select(item)"
                >
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                    >
                        <component :is="item.icon" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{
                            item.title
                        }}</span>
                        <span
                            class="block text-xs text-muted-foreground"
                            >{{ item.group }}</span
                        >
                    </span>
                    <CornerDownLeft
                        v-if="index === activeIndex"
                        class="size-4 text-muted-foreground"
                    />
                </button>
            </div>

            <div
                class="flex items-center justify-between border-t border-border/70 bg-muted/40 px-4 py-2.5 text-[11px] text-muted-foreground"
            >
                <span class="flex items-center gap-3">
                    <span class="flex items-center gap-1">
                        <ArrowUp class="size-3" />
                        <ArrowDown class="size-3" />
                        to navigate
                    </span>
                    <span class="flex items-center gap-1">
                        <CornerDownLeft class="size-3" />
                        to open
                    </span>
                </span>
                <span class="hidden sm:inline">Quick navigation</span>
            </div>
        </DialogContent>
    </Dialog>
</template>
