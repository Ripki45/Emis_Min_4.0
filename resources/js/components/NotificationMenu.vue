<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    CheckCheck,
    Database,
    Layers,
    School,
    Settings,
    UserCheck,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { HeaderNotificationItem } from '@/types/global';

const page = usePage();

const notificationState = computed(
    () =>
        page.props.notifications ?? {
            unread_count: 0,
            items: [] as HeaderNotificationItem[],
        },
);

const items = computed(() => notificationState.value.items ?? []);
const unreadCount = computed(() => notificationState.value.unread_count ?? 0);

const categoryConfig: Record<
    string,
    { icon: typeof Bell; tone: string }
> = {
    registration: {
        icon: UserPlus,
        tone: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300',
    },
    school_registration: {
        icon: School,
        tone: 'bg-teal-500/15 text-teal-600 dark:text-teal-300',
    },
    verification: {
        icon: UserCheck,
        tone: 'bg-blue-500/15 text-blue-600 dark:text-blue-300',
    },
    sorting: {
        icon: Layers,
        tone: 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-300',
    },
    emis_sync: {
        icon: Database,
        tone: 'bg-emerald-600/15 text-emerald-700 dark:text-emerald-300',
    },
    student_update: {
        icon: CheckCheck,
        tone: 'bg-cyan-500/15 text-cyan-600 dark:text-cyan-300',
    },
    system_update: {
        icon: Settings,
        tone: 'bg-amber-500/15 text-amber-600 dark:text-amber-300',
    },
};

function iconFor(category: string) {
    return categoryConfig[category]?.icon ?? Bell;
}

function toneFor(category: string): string {
    return (
        categoryConfig[category]?.tone ??
        'bg-muted text-muted-foreground'
    );
}

function openNotification(item: HeaderNotificationItem) {
    if (!item.read) {
        router.post(
            `/notifications/${item.id}/read`,
            {},
            {
                preserveScroll: true,
                onFinish: () => router.visit(item.href || '/dashboard'),
            },
        );
        return;
    }

    router.visit(item.href || '/dashboard');
}

function markAllRead() {
    router.post(
        '/notifications/read-all',
        {},
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="relative inline-flex size-9 items-center justify-center rounded-lg border border-border/70 bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                aria-label="Pemberitahuan"
            >
                <Bell class="size-4" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -top-1 -right-1 flex min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white ring-2 ring-background"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent
            class="w-[360px] overflow-hidden p-0"
            align="end"
            :side-offset="8"
        >
            <div
                class="flex items-center justify-between border-b border-border/70 px-4 py-3"
            >
                <div>
                    <p class="text-sm font-semibold">Pemberitahuan</p>
                    <p class="text-xs text-muted-foreground">
                        {{ unreadCount }} belum dibaca
                    </p>
                </div>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="text-xs font-medium text-primary hover:underline"
                    @click="markAllRead"
                >
                    Tandai semua dibaca
                </button>
            </div>

            <div class="max-h-[340px] overflow-y-auto py-1">
                <div
                    v-if="items.length === 0"
                    class="px-4 py-8 text-center text-xs text-muted-foreground"
                >
                    Belum ada pemberitahuan terbaru.
                </div>

                <DropdownMenuItem
                    v-for="notification in items"
                    :key="notification.id"
                    as-child
                >
                    <button
                        type="button"
                        class="flex w-full cursor-pointer items-start gap-3 px-4 py-3 text-left"
                        :class="{ 'bg-muted/25': !notification.read }"
                        @click="openNotification(notification)"
                    >
                        <span
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="toneFor(notification.category)"
                        >
                            <component
                                :is="iconFor(notification.category)"
                                class="size-4"
                            />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-sm font-medium">
                                    {{ notification.title }}
                                </span>
                                <span
                                    v-if="!notification.read"
                                    class="size-1.5 shrink-0 rounded-full bg-rose-500"
                                />
                            </span>
                            <span
                                class="mt-0.5 line-clamp-2 block text-xs text-muted-foreground"
                            >
                                {{ notification.description }}
                            </span>
                            <span
                                class="mt-1 block text-[11px] text-muted-foreground/75"
                            >
                                {{ notification.time }}
                            </span>
                        </span>
                    </button>
                </DropdownMenuItem>
            </div>

            <DropdownMenuSeparator class="m-0" />
            <Link
                href="/dashboard"
                class="block px-4 py-2.5 text-center text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                Buka Dashboard Utama
            </Link>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
