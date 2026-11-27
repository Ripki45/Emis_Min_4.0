<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Download,
    Package,
    ShoppingBag,
    Sparkles,
    TrendingUp,
    UserPlus,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AreaChart from '@/components/charts/AreaChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatCurrency, formatNumber } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
        ],
    },
});

type Stat = {
    key: string;
    label: string;
    value: number;
    format: 'currency' | 'number';
    change: number;
    icon: 'wallet' | 'shopping-bag' | 'users' | 'trending-up';
    tone: 'indigo' | 'teal' | 'amber' | 'violet';
    spark: number[];
};

type RevenuePoint = {
    date: string;
    label: string;
    revenue: number;
};

type Category = {
    name: string;
    value: number;
    color: string;
};

type TopProduct = {
    id: number;
    name: string;
    category: string;
    price: number;
    stock: number;
    color: string;
    units: number;
    revenue: number;
};

type RecentOrder = {
    id: number;
    number: string;
    status: string;
    channel: string;
    total: number;
    placed_human: string;
    customer: {
        name: string;
        email: string;
        avatar_color: string;
    };
};

type ActivityItem = {
    id: string;
    type: 'order' | 'customer';
    title: string;
    description: string;
    status: string;
    amount: number | null;
    time: string;
    color: string;
};

const props = defineProps<{
    stats: Stat[];
    revenueSeries: RevenuePoint[];
    categoryBreakdown: Category[];
    topProducts: TopProduct[];
    recentOrders: RecentOrder[];
    activity: ActivityItem[];
    goal: {
        label: string;
        current: number;
        target: number;
        percent: number;
    };
    inventory: {
        low_stock: number;
        out_of_stock: number;
        total_units: number;
    };
}>();

const page = usePage();

const iconMap = {
    wallet: Wallet,
    'shopping-bag': ShoppingBag,
    users: Users,
    'trending-up': TrendingUp,
};

const firstName = computed(
    () => String(page.props.auth.user?.name ?? 'there').split(' ')[0],
);

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    if (hour < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
});

const today = computed(() =>
    new Intl.DateTimeFormat('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    }).format(new Date()),
);

const range = ref<'7' | '30' | '90'>('30');

const rangeOptions = [
    { value: '7', label: '7 days' },
    { value: '30', label: '30 days' },
    { value: '90', label: '90 days' },
] as const;

const visibleRevenue = computed(() => {
    const days = Number(range.value);

    return props.revenueSeries.slice(-days);
});

const revenueTotal = computed(() =>
    visibleRevenue.value.reduce((sum, point) => sum + point.revenue, 0),
);

const revenueAverage = computed(() =>
    visibleRevenue.value.length > 0
        ? revenueTotal.value / visibleRevenue.value.length
        : 0,
);

const categoryTotal = computed(() =>
    props.categoryBreakdown.reduce((sum, item) => sum + item.value, 0),
);

const maxProductRevenue = computed(() =>
    Math.max(...props.topProducts.map((product) => product.revenue), 1),
);

const goalRemaining = computed(() =>
    Math.max(0, props.goal.target - props.goal.current),
);

function statValue(stat: Stat): string {
    return stat.format === 'currency'
        ? formatCurrency(stat.value)
        : formatNumber(stat.value);
}

function initials(name: string): string {
    return name
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

function exportReport() {
    const rows = visibleRevenue.value.map(
        (point) => `${point.date},${point.revenue}`,
    );
    const csv = ['Date,Revenue', ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'revenue-report.csv';
    link.click();

    URL.revokeObjectURL(url);
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            :title="`${greeting}, ${firstName}`"
            :description="`${today} · Here is what is happening with your store.`"
        >
            <template #actions>
                <button type="button" class="chip">
                    <CalendarDays class="size-3.5" />
                    Last 30 days
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90"
                    @click="exportReport"
                >
                    <Download class="size-4" />
                    <span class="hidden sm:inline">Export report</span>
                    <span class="sm:hidden">Export</span>
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                v-for="(stat, index) in stats"
                :key="stat.key"
                :label="stat.label"
                :value="statValue(stat)"
                :change="stat.change"
                :icon="iconMap[stat.icon]"
                :tone="stat.tone"
                :spark="stat.spark"
                :delay="`delay-${Math.min(index * 75, 300)}`"
            />
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up p-5 xl:col-span-2">
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold">
                                Revenue overview
                            </h2>
                            <span
                                class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"
                            >
                                Live
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Revenue from paid, shipped and completed orders
                        </p>
                        <div class="mt-3 flex items-baseline gap-3">
                            <p class="text-2xl font-semibold tracking-tight tabular">
                                {{ formatCurrency(revenueTotal) }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                avg.
                                {{ formatCurrency(revenueAverage) }}/day
                            </p>
                        </div>
                    </div>

                    <div
                        class="inline-flex shrink-0 rounded-lg border border-border/70 bg-muted/50 p-0.5"
                    >
                        <button
                            v-for="option in rangeOptions"
                            :key="option.value"
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                            :class="
                                range === option.value
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="range = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                </div>

                <div class="mt-6">
                    <AreaChart
                        :data="
                            visibleRevenue.map((point) => ({
                                label: point.label,
                                value: point.revenue,
                            }))
                        "
                        :height="250"
                        color="#6366f1"
                    />
                </div>
            </section>

            <section class="surface animate-fade-up delay-75 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-base font-semibold">Sales by category</h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Last 30 days performance
                        </p>
                    </div>
                    <Link
                        href="/analytics"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        Details
                    </Link>
                </div>

                <div class="mt-6">
                    <DonutChart
                        :data="categoryBreakdown"
                        center-label="Total sales"
                        :center-value="formatCurrency(categoryTotal)"
                        :size="168"
                        :thickness="15"
                        :formatter="(value) => formatCurrency(value)"
                    />
                </div>

                <div
                    class="mt-5 flex items-center gap-2 rounded-xl border border-border/60 bg-muted/40 p-3"
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Sparkles class="size-4" />
                    </span>
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        <span class="font-semibold text-foreground">Audio</span>
                        remains your strongest category this month.
                    </p>
                </div>
            </section>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up overflow-hidden xl:col-span-2">
                <div
                    class="flex items-center justify-between gap-3 border-b border-border/60 px-5 py-4"
                >
                    <div>
                        <h2 class="text-base font-semibold">Recent orders</h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Latest transactions across your store
                        </p>
                    </div>
                    <Link
                        href="/orders"
                        class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    >
                        View all
                        <ArrowRight class="size-3.5" />
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table min-w-[560px]">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in recentOrders"
                                :key="order.id"
                            >
                                <td>
                                    <p class="font-medium tabular">
                                        {{ order.number }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-[11px] text-muted-foreground"
                                    >
                                        {{ order.placed_human }}
                                    </p>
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
                                                {{ order.customer.email }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <StatusBadge :status="order.status" />
                                </td>
                                <td class="text-right font-semibold tabular">
                                    {{ formatCurrency(order.total, true) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="surface animate-fade-up delay-75 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold">Activity</h2>
                    <span
                        class="inline-flex items-center gap-1.5 text-[11px] text-muted-foreground"
                    >
                        <span class="size-1.5 animate-pulse rounded-full bg-emerald-500" />
                        Live feed
                    </span>
                </div>

                <ol class="mt-5 space-y-4">
                    <li
                        v-for="(item, index) in activity"
                        :key="item.id"
                        class="relative flex gap-3"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl text-white"
                            :style="{ backgroundColor: item.color }"
                        >
                            <ShoppingBag
                                v-if="item.type === 'order'"
                                class="size-4"
                            />
                            <UserPlus v-else class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1 pb-4">
                            <p class="truncate text-sm font-medium">
                                {{ item.title }}
                            </p>
                            <p
                                class="mt-0.5 flex items-center gap-1.5 truncate text-xs text-muted-foreground"
                            >
                                {{ item.description }}
                                <span class="text-muted-foreground/40">·</span>
                                {{ item.time }}
                            </p>
                            <p
                                v-if="item.amount"
                                class="mt-1 text-xs font-semibold tabular text-emerald-600 dark:text-emerald-400"
                            >
                                +{{ formatCurrency(item.amount, true) }}
                            </p>
                        </div>
                        <span
                            v-if="index < activity.length - 1"
                            class="absolute top-9 left-[17px] h-[calc(100%-2rem)] w-px bg-border/70"
                            aria-hidden="true"
                        />
                    </li>
                </ol>
            </section>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up p-5 xl:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold">Top products</h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Best sellers in the last 30 days
                        </p>
                    </div>
                    <Link
                        href="/products"
                        class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    >
                        All products
                        <ArrowRight class="size-3.5" />
                    </Link>
                </div>

                <div class="mt-5 space-y-4">
                    <div
                        v-for="(product, index) in topProducts"
                        :key="product.id"
                        class="flex items-center gap-3"
                    >
                        <span
                            class="w-4 shrink-0 text-xs font-semibold tabular text-muted-foreground"
                        >
                            {{ index + 1 }}
                        </span>
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-semibold text-white"
                            :style="{ backgroundColor: product.color }"
                        >
                            {{ product.name.charAt(0) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-medium">
                                    {{ product.name }}
                                </p>
                                <p class="shrink-0 text-sm font-semibold tabular">
                                    {{ formatCurrency(product.revenue) }}
                                </p>
                            </div>
                            <div class="mt-1.5 flex items-center gap-3">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :style="{
                                            width: `${(product.revenue / maxProductRevenue) * 100}%`,
                                            backgroundColor: product.color,
                                        }"
                                    />
                                </div>
                                <span
                                    class="shrink-0 text-[11px] text-muted-foreground"
                                >
                                    {{ product.units }} sold
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                class="surface animate-fade-up delay-75 relative overflow-hidden p-5"
            >
                <div class="bg-aurora pointer-events-none absolute inset-0 opacity-70" />
                <div class="relative">
                    <div class="flex items-center gap-2">
                        <span
                            class="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary"
                        >
                            <TrendingUp class="size-4" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold">
                                {{ goal.label }}
                            </h2>
                            <p class="text-[11px] text-muted-foreground">
                                Keep the momentum going
                            </p>
                        </div>
                    </div>

                    <p class="mt-5 text-3xl font-semibold tracking-tight tabular">
                        {{ goal.percent }}%
                    </p>
                    <div class="nav-progress mt-2 h-2">
                        <span :style="{ width: `${goal.percent}%` }" />
                    </div>

                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="text-muted-foreground">
                            {{ formatCurrency(goal.current) }} of
                            {{ formatCurrency(goal.target) }}
                        </span>
                        <span class="font-medium text-foreground">
                            {{ formatCurrency(goalRemaining) }} left
                        </span>
                    </div>

                    <div
                        class="mt-5 rounded-xl border border-border/60 bg-card/80 p-3 backdrop-blur"
                    >
                        <p class="flex items-center gap-1.5 text-xs font-medium">
                            <Package class="size-3.5 text-primary" />
                            Stock watch
                        </p>
                        <p class="mt-1 text-[11px] leading-relaxed text-muted-foreground">
                            <span class="font-semibold text-foreground">{{
                                inventory.low_stock
                            }}</span>
                            product(s) are running low
                            <template v-if="inventory.out_of_stock > 0">
                                · {{ inventory.out_of_stock }} out of stock
                            </template>
                            . Restock soon to avoid missed sales.
                        </p>
                        <Link
                            href="/products"
                            class="mt-2 inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline"
                        >
                            Review inventory
                            <ArrowRight class="size-3" />
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
