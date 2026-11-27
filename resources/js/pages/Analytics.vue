<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Download,
    Globe,
    TrendingUp,
} from '@lucide/vue';
import { computed } from 'vue';
import AreaChart from '@/components/charts/AreaChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import PageHeader from '@/components/PageHeader.vue';
import TrendBadge from '@/components/TrendBadge.vue';
import {
    formatCompact,
    formatCurrency,
    formatNumber,
    formatPercent,
} from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
            {
                title: 'Analytics',
                href: '/analytics',
            },
        ],
    },
});

type Kpi = {
    label: string;
    value: number;
    format: 'currency' | 'percent';
    change: number;
    caption: string;
};

type MonthlyPoint = {
    label: string;
    revenue: number;
    orders: number;
};

type DailyPoint = {
    date: string;
    label: string;
    revenue: number;
};

type Channel = {
    name: string;
    channel: string;
    orders: number;
    revenue: number;
    percent: number;
    color: string;
};

type StatusSlice = {
    name: string;
    status: string;
    value: number;
    color: string;
};

type TopProduct = {
    id: number;
    name: string;
    category: string;
    price: number;
    color: string;
    units: number;
    revenue: number;
};

const props = defineProps<{
    kpis: Kpi[];
    revenueMonthly: MonthlyPoint[];
    revenueDaily: DailyPoint[];
    channelBreakdown: Channel[];
    statusBreakdown: StatusSlice[];
    weekdayRevenue: { label: string; revenue: number }[];
    topProducts: TopProduct[];
    audience: {
        total: number;
        new_this_month: number;
        by_country: { name: string; value: number; percent: number }[];
    };
}>();

const monthlyTotal = computed(() =>
    props.revenueMonthly.reduce((sum, month) => sum + month.revenue, 0),
);

const bestWeekday = computed(() => {
    let bestIndex = 0;

    props.weekdayRevenue.forEach((day, index) => {
        if (day.revenue > props.weekdayRevenue[bestIndex].revenue) {
            bestIndex = index;
        }
    });

    return bestIndex;
});

const statusTotal = computed(() =>
    props.statusBreakdown.reduce((sum, status) => sum + status.value, 0),
);

const maxChannelRevenue = computed(() =>
    Math.max(...props.channelBreakdown.map((channel) => channel.revenue), 1),
);

const maxProductRevenue = computed(() =>
    Math.max(...props.topProducts.map((product) => product.revenue), 1),
);

function formatKpi(kpi: Kpi): string {
    if (kpi.format === 'percent') {
        return `${kpi.value.toFixed(1).replace(/\.0$/, '')}%`;
    }

    return formatCurrency(kpi.value);
}

function exportAnalytics() {
    const rows = props.revenueMonthly.map(
        (month) => `${month.label},${month.revenue},${month.orders}`,
    );
    const csv = ['Month,Revenue,Orders', ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'analytics-report.csv';
    link.click();

    URL.revokeObjectURL(url);
}
</script>

<template>
    <Head title="Analytics" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Analytics"
            description="Understand revenue, customers and where your orders come from."
        >
            <template #actions>
                <button type="button" class="chip">
                    <CalendarDays class="size-3.5" />
                    Last 12 months
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90"
                    @click="exportAnalytics"
                >
                    <Download class="size-4" />
                    Export CSV
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article
                v-for="(kpi, index) in kpis"
                :key="kpi.label"
                class="surface animate-fade-up p-5"
                :class="`delay-${Math.min(index * 75, 300)}`"
            >
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted-foreground">
                        {{ kpi.label }}
                    </p>
                    <TrendBadge :value="kpi.change" suffix="vs last period" />
                </div>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular">
                    {{ formatKpi(kpi) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ kpi.caption }}
                </p>
            </article>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up p-5 xl:col-span-2">
                <div
                    class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <h2 class="text-base font-semibold">
                            Revenue by month
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Rolling 12-month view of realised revenue
                        </p>
                        <p
                            class="mt-3 text-2xl font-semibold tracking-tight tabular"
                        >
                            {{ formatCurrency(monthlyTotal) }}
                        </p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 self-start rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"
                    >
                        <TrendingUp class="size-3.5" />
                        +18.2% YoY
                    </span>
                </div>

                <div class="mt-6">
                    <AreaChart
                        :data="
                            revenueMonthly.map((month) => ({
                                label: month.label,
                                value: month.revenue,
                            }))
                        "
                        :height="280"
                        color="#8b5cf6"
                    />
                </div>
            </section>

            <section class="surface animate-fade-up delay-75 p-5">
                <div>
                    <h2 class="text-base font-semibold">Order channels</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Where your last 30 days of orders came from
                    </p>
                </div>

                <div class="mt-6 space-y-4">
                    <div
                        v-for="channel in channelBreakdown"
                        :key="channel.channel"
                    >
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <span
                                    class="size-2.5 rounded-full"
                                    :style="{ backgroundColor: channel.color }"
                                />
                                <span class="font-medium">{{
                                    channel.name
                                }}</span>
                            </div>
                            <span class="tabular text-muted-foreground">
                                {{ formatPercent(channel.percent) }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full"
                                :style="{
                                    width: `${(channel.revenue / maxChannelRevenue) * 100}%`,
                                    backgroundColor: channel.color,
                                }"
                            />
                        </div>
                        <div
                            class="mt-1 flex items-center justify-between text-[11px] text-muted-foreground"
                        >
                            <span>{{ formatNumber(channel.orders) }} orders</span>
                            <span class="tabular">{{
                                formatCurrency(channel.revenue)
                            }}</span>
                        </div>
                    </div>
                </div>

                <Link
                    href="/orders"
                    class="mt-5 inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    Explore orders
                    <ArrowRight class="size-3.5" />
                </Link>
            </section>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up p-5 xl:col-span-2">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-base font-semibold">
                            Revenue by weekday
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Last 90 days · your busiest day is
                            <span class="font-medium text-foreground">{{
                                weekdayRevenue[bestWeekday]?.label
                            }}</span>
                        </p>
                    </div>
                    <span class="chip">
                        {{ formatCurrency(weekdayRevenue[bestWeekday]?.revenue ?? 0) }}
                        peak
                    </span>
                </div>

                <div class="mt-6">
                    <BarChart
                        :data="
                            weekdayRevenue.map((day) => ({
                                label: day.label,
                                value: day.revenue,
                            }))
                        "
                        :height="200"
                        :accent-index="bestWeekday"
                        :formatter="(value) => formatCurrency(value)"
                    />
                </div>
            </section>

            <section class="surface animate-fade-up delay-75 p-5">
                <div>
                    <h2 class="text-base font-semibold">Order pipeline</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Status distribution this month
                    </p>
                </div>

                <div class="mt-6">
                    <DonutChart
                        :data="
                            statusBreakdown.map((status) => ({
                                name: status.name,
                                value: status.value,
                                color: status.color,
                            }))
                        "
                        center-label="Orders"
                        :center-value="formatNumber(statusTotal)"
                        :size="150"
                        :thickness="14"
                        :formatter="(value) => formatNumber(value)"
                    />
                </div>
            </section>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="surface animate-fade-up overflow-hidden xl:col-span-2">
                <div class="border-b border-border/60 px-5 py-4">
                    <h2 class="text-base font-semibold">Top performing products</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Ranked by revenue in the last 30 days
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table min-w-[520px]">
                        <thead>
                            <tr>
                                <th class="w-10">#</th>
                                <th>Product</th>
                                <th>Units</th>
                                <th class="text-right">Revenue</th>
                                <th class="w-32">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(product, index) in topProducts"
                                :key="product.id"
                            >
                                <td class="text-xs font-semibold text-muted-foreground">
                                    {{ index + 1 }}
                                </td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="flex size-8 shrink-0 items-center justify-center rounded-lg text-[11px] font-semibold text-white"
                                            :style="{
                                                backgroundColor: product.color,
                                            }"
                                        >
                                            {{ product.name.charAt(0) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium">
                                                {{ product.name }}
                                            </p>
                                            <p
                                                class="text-[11px] text-muted-foreground"
                                            >
                                                {{ product.category }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="tabular text-muted-foreground">
                                    {{ formatNumber(product.units) }}
                                </td>
                                <td class="text-right font-semibold tabular">
                                    {{ formatCurrency(product.revenue) }}
                                </td>
                                <td>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                                        <div
                                            class="h-full rounded-full"
                                            :style="{
                                                width: `${(product.revenue / maxProductRevenue) * 100}%`,
                                                backgroundColor: product.color,
                                            }"
                                        />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="surface animate-fade-up delay-75 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-base font-semibold">Audience</h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Customers by country
                        </p>
                    </div>
                    <span
                        class="flex size-9 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-300"
                    >
                        <Globe class="size-4" />
                    </span>
                </div>

                <div class="mt-5 flex items-baseline gap-2">
                    <p class="text-2xl font-semibold tabular">
                        {{ formatNumber(audience.total) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        total ·
                        <span class="font-medium text-emerald-600 dark:text-emerald-400">
                            +{{ audience.new_this_month }} this month
                        </span>
                    </p>
                </div>

                <ul class="mt-5 space-y-3">
                    <li
                        v-for="country in audience.by_country"
                        :key="country.name"
                        class="flex items-center gap-3 text-sm"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-muted text-[10px] font-bold"
                        >
                            {{ country.name }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-muted-foreground">
                                    {{ country.value }} customers
                                </span>
                                <span class="font-medium tabular">
                                    {{ formatPercent(country.percent, 0) }}
                                </span>
                            </div>
                            <div class="mt-1 h-1 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-primary to-chart-2"
                                    :style="{ width: `${country.percent}%` }"
                                />
                            </div>
                        </div>
                    </li>
                </ul>

                <p
                    class="mt-5 rounded-xl border border-border/60 bg-muted/40 p-3 text-[11px] leading-relaxed text-muted-foreground"
                >
                    <span class="font-semibold text-foreground">Tip:</span>
                    Customers from your top three regions spend
                    {{ formatCompact(monthlyTotal / Math.max(audience.total, 1)) }}
                    on average.
                </p>
            </section>
        </div>
    </div>
</template>
