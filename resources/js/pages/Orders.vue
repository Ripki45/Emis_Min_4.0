<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Check,
    Copy,
    Download,
    Ellipsis,
    Search,
    ShoppingBag,
} from '@lucide/vue';
import { onUnmounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatCurrency, formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Orders', href: '/orders' },
        ],
    },
});

type Order = {
    id: number;
    number: string;
    status: string;
    channel: string;
    items_count: number;
    total: number;
    placed_human: string;
    placed_date: string;
    customer: {
        name: string;
        email: string;
        company: string | null;
        avatar_color: string;
    };
};

const props = defineProps<{
    orders: Paginated<Order>;
    filters: {
        search: string;
        status: string;
        channel: string;
        sort: string;
        dir: string;
    };
    summary: Record<string, number>;
    channels: string[];
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const channel = ref(props.filters.channel);
const sort = ref(props.filters.sort);

const statusOptions = [
    { value: 'all', label: 'All orders', key: 'all' },
    { value: 'pending', label: 'Pending', key: 'pending' },
    { value: 'processing', label: 'Processing', key: 'processing' },
    { value: 'shipped', label: 'Shipped', key: 'shipped' },
    { value: 'completed', label: 'Completed', key: 'completed' },
    { value: 'refunded', label: 'Refunded', key: 'refunded' },
    { value: 'cancelled', label: 'Cancelled', key: 'cancelled' },
];

const sortOptions = [
    { value: 'placed_at', label: 'Newest first' },
    { value: 'total', label: 'Highest value' },
    { value: 'number', label: 'Order number' },
];

let searchTimer: ReturnType<typeof setTimeout> | undefined;

function applyFilters() {
    router.get(
        '/orders',
        {
            search: search.value || undefined,
            status: status.value,
            channel: channel.value,
            sort: sort.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function selectStatus(value: string) {
    status.value = value;
    applyFilters();
}

function resetFilters() {
    search.value = '';
    status.value = 'all';
    channel.value = 'all';
    sort.value = 'placed_at';
    applyFilters();
}

function initials(name: string): string {
    return name
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

function copyNumber(number: string) {
    void navigator.clipboard.writeText(number);
    toast.success(`Copied ${number}`);
}

function exportOrders() {
    const rows = props.orders.data.map(
        (order) =>
            `${order.number},${order.customer.name},${order.status},${order.total}`,
    );
    const csv = ['Order,Customer,Status,Total', ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'orders.csv';
    link.click();

    URL.revokeObjectURL(url);
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

onUnmounted(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Orders" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Orders"
            description="Track fulfilment, payments and customer activity in one place."
        >
            <template #actions>
                <button type="button" class="chip" @click="resetFilters">
                    Reset filters
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90"
                    @click="exportOrders"
                >
                    <Download class="size-4" />
                    Export CSV
                </button>
            </template>
        </PageHeader>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="option in statusOptions"
                :key="option.value"
                type="button"
                class="chip"
                :class="{ 'chip-active': status === option.value }"
                @click="selectStatus(option.value)"
            >
                {{ option.label }}
                <span
                    class="rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold tabular text-muted-foreground"
                    :class="{ 'bg-primary/10 text-primary': status === option.value }"
                >
                    {{ summary[option.key] ?? 0 }}
                </span>
            </button>
        </div>

        <section class="surface overflow-hidden">
            <div
                class="flex flex-col gap-3 border-b border-border/60 p-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="relative w-full lg:max-w-sm">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="search"
                        class="field pl-9"
                        placeholder="Search order number, customer or email…"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select v-model="channel" class="field w-auto" @change="applyFilters">
                        <option value="all">All channels</option>
                        <option
                            v-for="option in channels"
                            :key="option"
                            :value="option"
                        >
                            {{ option.charAt(0).toUpperCase() + option.slice(1) }}
                        </option>
                    </select>

                    <select v-model="sort" class="field w-auto" @change="applyFilters">
                        <option
                            v-for="option in sortOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>
            </div>

            <div v-if="orders.data.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[820px]">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Channel</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Placed</th>
                            <th class="text-right">Total</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="order in orders.data" :key="order.id">
                            <td>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                    >
                                        <ShoppingBag class="size-3.5" />
                                    </span>
                                    <span class="font-medium tabular">{{
                                        order.number
                                    }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold text-white"
                                        :style="{
                                            backgroundColor:
                                                order.customer.avatar_color,
                                        }"
                                    >
                                        {{ initials(order.customer.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">
                                            {{ order.customer.name }}
                                        </p>
                                        <p
                                            class="truncate text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                order.customer.company ??
                                                order.customer.email
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="chip capitalize">
                                    {{ order.channel }}
                                </span>
                            </td>
                            <td class="tabular text-muted-foreground">
                                {{ order.items_count }}
                            </td>
                            <td>
                                <StatusBadge :status="order.status" />
                            </td>
                            <td>
                                <p class="text-sm">{{ order.placed_date }}</p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ order.placed_human }}
                                </p>
                            </td>
                            <td class="text-right font-semibold tabular">
                                {{ formatCurrency(order.total, true) }}
                            </td>
                            <td>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                                            aria-label="Order actions"
                                        >
                                            <Ellipsis class="size-4" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end" class="w-48">
                                        <DropdownMenuLabel class="text-xs">
                                            {{ order.number }}
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="copyNumber(order.number)"
                                        >
                                            <Copy class="mr-2 size-4" />
                                            Copy order number
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="
                                                copyNumber(order.customer.email)
                                            "
                                        >
                                            <Check class="mr-2 size-4" />
                                            Copy customer email
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center gap-2 px-6 py-16 text-center"
            >
                <span
                    class="flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
                >
                    <ShoppingBag class="size-5" />
                </span>
                <p class="text-sm font-semibold">No orders match your filters</p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Try adjusting the search term or clear the filters to see
                    every order.
                </p>
                <button type="button" class="chip mt-2" @click="resetFilters">
                    Clear filters
                </button>
            </div>

            <Pagination :paginator="orders" />
        </section>

        <p class="text-xs text-muted-foreground">
            {{ formatNumber(orders.total) }} orders in total ·
            {{ summary.pending ?? 0 }} awaiting fulfilment
        </p>
    </div>
</template>
