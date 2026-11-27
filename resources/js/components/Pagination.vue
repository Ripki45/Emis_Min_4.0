<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

const props = defineProps<{
    paginator: {
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
        current_page: number;
        last_page: number;
    };
}>();

const pages = computed(() =>
    props.paginator.links
        .filter(
            (link) =>
                link.label !== '&laquo; Previous' &&
                link.label !== 'Next &raquo;',
        )
        .map((link) => ({
            ...link,
            label: link.label === '...' ? '…' : link.label,
        })),
);

const previous = computed(() => props.paginator.links[0]);
const next = computed(
    () => props.paginator.links[props.paginator.links.length - 1],
);
</script>

<template>
    <div
        class="flex flex-col gap-3 border-t border-border/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-xs text-muted-foreground">
            Showing
            <span class="font-medium text-foreground">{{
                paginator.from ?? 0
            }}</span>
            to
            <span class="font-medium text-foreground">{{ paginator.to ?? 0 }}</span>
            of
            <span class="font-medium text-foreground">{{ paginator.total }}</span>
            results
        </p>

        <div class="flex flex-wrap items-center gap-1">
            <component
                :is="previous.url ? Link : 'span'"
                :href="previous.url ?? undefined"
                preserve-scroll
                class="inline-flex size-8 items-center justify-center rounded-lg border border-border/70 text-muted-foreground transition-colors"
                :class="
                    previous.url
                        ? 'hover:bg-accent hover:text-accent-foreground'
                        : 'pointer-events-none opacity-40'
                "
                aria-label="Previous page"
            >
                <ChevronLeft class="size-4" />
            </component>

            <component
                :is="link.url ? Link : 'span'"
                v-for="link in pages"
                :key="link.label"
                :href="link.url ?? undefined"
                preserve-scroll
                class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-medium tabular transition-colors"
                :class="
                    link.active
                        ? 'bg-primary text-primary-foreground shadow-sm'
                        : link.url
                          ? 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                          : 'pointer-events-none text-muted-foreground/40'
                "
            >
                {{ link.label }}
            </component>

            <component
                :is="next.url ? Link : 'span'"
                :href="next.url ?? undefined"
                preserve-scroll
                class="inline-flex size-8 items-center justify-center rounded-lg border border-border/70 text-muted-foreground transition-colors"
                :class="
                    next.url
                        ? 'hover:bg-accent hover:text-accent-foreground'
                        : 'pointer-events-none opacity-40'
                "
                aria-label="Next page"
            >
                <ChevronRight class="size-4" />
            </component>
        </div>
    </div>
</template>
