<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Copy,
    Download,
    Ellipsis,
    Mail,
    MapPin,
    Search,
    UserPlus,
    Users,
    Crown,
    UserCheck,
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
            { title: 'Customers', href: '/customers' },
        ],
    },
});

type Customer = {
    id: number;
    name: string;
    email: string;
    company: string | null;
    country: string;
    status: string;
    avatar_color: string;
    orders_count: number;
    total_spent: number;
    joined: string;
    last_active: string;
};

const props = defineProps<{
    customers: Paginated<Customer>;
    filters: {
        search: string;
        status: string;
        sort: string;
        dir: string;
    };
    summary: {
        total: number;
        active: number;
        vip: number;
        new: number;
    };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const sort = ref(props.filters.sort);

const statusOptions = [
    { value: 'all', label: 'All customers' },
    { value: 'active', label: 'Active' },
    { value: 'vip', label: 'VIP' },
    { value: 'new', label: 'New' },
    { value: 'inactive', label: 'Inactive' },
];

const sortOptions = [
    { value: 'total_spent', label: 'Highest spend' },
    { value: 'orders_count', label: 'Most orders' },
    { value: 'created_at', label: 'Newest first' },
    { value: 'name', label: 'Name A–Z' },
];

let searchTimer: ReturnType<typeof setTimeout> | undefined;

function applyFilters() {
    router.get(
        '/customers',
        {
            search: search.value || undefined,
            status: status.value,
            sort: sort.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilters() {
    search.value = '';
    status.value = 'all';
    sort.value = 'total_spent';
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

function copyEmail(email: string) {
    void navigator.clipboard.writeText(email);
    toast.success(`Copied ${email}`);
}

function exportCustomers() {
    const rows = props.customers.data.map(
        (customer) =>
            `${customer.name},${customer.email},${customer.company ?? ''},${customer.orders_count},${customer.total_spent}`,
    );
    const csv = ['Name,Email,Company,Orders,Total spent', ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'customers.csv';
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
    <Head title="Customers" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Customers"
            description="Your customer base at a glance — segments, spend and engagement."
        >
            <template #actions>
                <button type="button" class="chip" @click="exportCustomers">
                    <Download class="size-3.5" />
                    Export
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90"
                >
                    <UserPlus class="size-4" />
                    Invite customer
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="surface animate-fade-up p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-300"
                    >
                        <Users class="size-4" />
                    </span>
                    Total customers
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.total) }}
                </p>
            </article>

            <article class="surface animate-fade-up delay-75 p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-300"
                    >
                        <UserCheck class="size-4" />
                    </span>
                    Active
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.active) }}
                </p>
            </article>

            <article class="surface animate-fade-up delay-150 p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-300"
                    >
                        <Crown class="size-4" />
                    </span>
                    VIP members
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.vip) }}
                </p>
            </article>

            <article class="surface animate-fade-up delay-225 p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-300"
                    >
                        <UserPlus class="size-4" />
                    </span>
                    New this month
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.new) }}
                </p>
            </article>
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
                        placeholder="Search name, email or company…"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="status"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>

                    <select
                        v-model="sort"
                        class="field w-auto"
                        @change="applyFilters"
                    >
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

            <div v-if="customers.data.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[860px]">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Company</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="text-right">Orders</th>
                            <th class="text-right">Total spent</th>
                            <th>Joined</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="customer in customers.data" :key="customer.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold text-white"
                                        :style="{
                                            backgroundColor:
                                                customer.avatar_color,
                                        }"
                                    >
                                        {{ initials(customer.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">
                                            {{ customer.name }}
                                        </p>
                                        <p
                                            class="truncate text-[11px] text-muted-foreground"
                                        >
                                            {{ customer.email }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-sm text-muted-foreground">
                                {{ customer.company ?? '—' }}
                            </td>
                            <td>
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <MapPin class="size-3" />
                                    {{ customer.country }}
                                </span>
                            </td>
                            <td>
                                <StatusBadge :status="customer.status" />
                            </td>
                            <td class="text-right tabular text-muted-foreground">
                                {{ formatNumber(customer.orders_count) }}
                            </td>
                            <td class="text-right font-semibold tabular">
                                {{ formatCurrency(customer.total_spent, true) }}
                            </td>
                            <td>
                                <p class="text-xs">{{ customer.joined }}</p>
                                <p class="text-[11px] text-muted-foreground">
                                    active {{ customer.last_active }}
                                </p>
                            </td>
                            <td>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                                            aria-label="Customer actions"
                                        >
                                            <Ellipsis class="size-4" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end" class="w-52">
                                        <DropdownMenuLabel class="text-xs">
                                            {{ customer.name }}
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="copyEmail(customer.email)"
                                        >
                                            <Mail class="mr-2 size-4" />
                                            Copy email
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="copyEmail(customer.email)"
                                        >
                                            <Copy class="mr-2 size-4" />
                                            Copy contact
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
                    <Users class="size-5" />
                </span>
                <p class="text-sm font-semibold">No customers found</p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Try a different search term or clear the status filter.
                </p>
                <button type="button" class="chip mt-2" @click="resetFilters">
                    Clear filters
                </button>
            </div>

            <Pagination :paginator="customers" />
        </section>
    </div>
</template>
