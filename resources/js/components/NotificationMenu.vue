<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Bell,
    Boxes,
    CheckCheck,
    ShoppingBag,
    UserPlus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type Notification = {
    id: number;
    icon: typeof ShoppingBag;
    tone: string;
    title: string;
    description: string;
    time: string;
    read: boolean;
    href: string;
};

const notifications = ref<Notification[]>([
    {
        id: 1,
        icon: ShoppingBag,
        tone: 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-300',
        title: 'New order received',
        description: 'ORD-10672 · Aurora Wireless Headphones',
        time: '2 min ago',
        read: false,
        href: '/orders',
    },
    {
        id: 2,
        icon: Boxes,
        tone: 'bg-amber-500/10 text-amber-600 dark:text-amber-300',
        title: 'Low stock alert',
        description: 'Halo Portable Speaker has only 7 left',
        time: '24 min ago',
        read: false,
        href: '/products',
    },
    {
        id: 3,
        icon: UserPlus,
        tone: 'bg-teal-500/10 text-teal-600 dark:text-teal-300',
        title: 'New customer signed up',
        description: 'Maya Chen joined from Singapore',
        time: '1 hour ago',
        read: false,
        href: '/customers',
    },
    {
        id: 4,
        icon: CheckCheck,
        tone: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300',
        title: 'Payout completed',
        description: '$4,280.00 transferred to your bank',
        time: 'Yesterday',
        read: true,
        href: '/analytics',
    },
]);

const unreadCount = computed(
    () => notifications.value.filter((item) => !item.read).length,
);

function markAllRead() {
    notifications.value = notifications.value.map((item) => ({
        ...item,
        read: true,
    }));
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="relative inline-flex size-9 items-center justify-center rounded-lg border border-border/70 bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                aria-label="Notifications"
            >
                <Bell class="size-4" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -top-1 -right-1 flex size-4 items-center justify-center rounded-full bg-rose-500 text-[9px] font-bold text-white ring-2 ring-background"
                >
                    {{ unreadCount }}
                </span>
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent
            class="w-[340px] overflow-hidden p-0"
            align="end"
            :side-offset="8"
        >
            <div
                class="flex items-center justify-between border-b border-border/70 px-4 py-3"
            >
                <div>
                    <p class="text-sm font-semibold">Notifications</p>
                    <p class="text-xs text-muted-foreground">
                        {{ unreadCount }} unread message{{
                            unreadCount === 1 ? '' : 's'
                        }}
                    </p>
                </div>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="text-xs font-medium text-primary hover:underline"
                    @click="markAllRead"
                >
                    Mark all read
                </button>
            </div>

            <div class="max-h-[320px] overflow-y-auto py-1">
                <DropdownMenuItem
                    v-for="notification in notifications"
                    :key="notification.id"
                    as-child
                >
                    <Link
                        :href="notification.href"
                        class="flex cursor-pointer items-start gap-3 px-4 py-3"
                    >
                        <span
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="notification.tone"
                        >
                            <component
                                :is="notification.icon"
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
                                    class="size-1.5 shrink-0 rounded-full bg-primary"
                                />
                            </span>
                            <span
                                class="mt-0.5 block truncate text-xs text-muted-foreground"
                            >
                                {{ notification.description }}
                            </span>
                            <span
                                class="mt-1 block text-[11px] text-muted-foreground/70"
                            >
                                {{ notification.time }}
                            </span>
                        </span>
                    </Link>
                </DropdownMenuItem>
            </div>

            <DropdownMenuSeparator class="m-0" />
            <Link
                href="/dashboard"
                class="block px-4 py-2.5 text-center text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                View all activity
            </Link>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
