<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Boxes,
    Download,
    Ellipsis,
    Copy,
    Package,
    Plus,
    Search,
    Sparkles,
    TrendingUp,
    TriangleExclamationPoint,
} from '@lucide/vue';
import { onUnmounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency, formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Products', href: '/products' },
        ],
    },
});

type Product = {
    id: number;
    name: string;
    sku: string;
    category: string;
    description: string | null;
    price: number;
    stock: number;
    status: string;
    color: string;
    created_at: string;
};

const props = defineProps<{
    products: Paginated<Product>;
    categories: string[];
    filters: {
        search: string;
        category: string;
        status: string;
        sort: string;
        dir: string;
    };
    summary: {
        total: number;
        active: number;
        low_stock: number;
        inventory_value: number;
    };
}>();

const search = ref(props.filters.search);
const category = ref(props.filters.category);
const status = ref(props.filters.status);
const sort = ref(props.filters.sort);
const createOpen = ref(false);

const sortOptions = [
    { value: 'created_at', label: 'Newest first' },
    { value: 'name', label: 'Name A–Z' },
    { value: 'price', label: 'Highest price' },
    { value: 'stock', label: 'Lowest stock' },
];

const form = useForm({
    name: '',
    category: props.categories[0] ?? 'General',
    price: '',
    stock: '0',
    status: 'active',
    description: '',
});

let searchTimer: ReturnType<typeof setTimeout> | undefined;

function applyFilters() {
    router.get(
        '/products',
        {
            search: search.value || undefined,
            category: category.value,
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
    category.value = 'all';
    status.value = 'all';
    sort.value = 'created_at';
    applyFilters();
}

function submitProduct() {
    form.post('/products', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

function copySku(sku: string) {
    void navigator.clipboard.writeText(sku);
    toast.success(`Copied ${sku}`);
}

function stockTone(stock: number): string {
    if (stock === 0) {
        return 'bg-rose-500';
    }

    if (stock < 10) {
        return 'bg-amber-500';
    }

    return 'bg-emerald-500';
}

function exportProducts() {
    const rows = props.products.data.map(
        (product) =>
            `${product.name},${product.sku},${product.category},${product.price},${product.stock}`,
    );
    const csv = ['Name,SKU,Category,Price,Stock', ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'products.csv';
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
    <Head title="Products" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <PageHeader
            title="Products"
            description="Manage your catalog, pricing and inventory in a single view."
        >
            <template #actions>
                <button type="button" class="chip" @click="exportProducts">
                    <Download class="size-3.5" />
                    Export
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90"
                    @click="createOpen = true"
                >
                    <Plus class="size-4" />
                    Add product
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="surface animate-fade-up p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-300"
                    >
                        <Package class="size-4" />
                    </span>
                    Total products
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
                        <Sparkles class="size-4" />
                    </span>
                    Active listings
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.active) }}
                </p>
            </article>

            <article class="surface animate-fade-up delay-150 p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-300"
                    >
                        <TriangleExclamationPoint class="size-4" />
                    </span>
                    Low stock
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatNumber(summary.low_stock) }}
                </p>
            </article>

            <article class="surface animate-fade-up delay-225 p-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span
                        class="flex size-8 items-center justify-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-300"
                    >
                        <TrendingUp class="size-4" />
                    </span>
                    Inventory value
                </div>
                <p class="mt-3 text-xl font-semibold tabular">
                    {{ formatCurrency(summary.inventory_value) }}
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
                        placeholder="Search by name, SKU or category…"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="category"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">All categories</option>
                        <option
                            v-for="option in categories"
                            :key="option"
                            :value="option"
                        >
                            {{ option }}
                        </option>
                    </select>

                    <select
                        v-model="status"
                        class="field w-auto"
                        @change="applyFilters"
                    >
                        <option value="all">All statuses</option>
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="archived">Archived</option>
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

            <div v-if="products.data.length > 0" class="overflow-x-auto">
                <table class="data-table min-w-[760px]">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Added</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="product in products.data" :key="product.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-semibold text-white"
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
                                            class="font-mono text-[11px] text-muted-foreground"
                                        >
                                            {{ product.sku }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="chip">{{ product.category }}</span>
                            </td>
                            <td class="font-medium tabular">
                                {{ formatCurrency(product.price, true) }}
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="h-1.5 w-16 overflow-hidden rounded-full bg-muted"
                                    >
                                        <div
                                            class="h-full rounded-full"
                                            :class="stockTone(product.stock)"
                                            :style="{
                                                width: `${Math.min(100, (product.stock / 100) * 100)}%`,
                                            }"
                                        />
                                    </div>
                                    <span
                                        class="text-xs tabular"
                                        :class="
                                            product.stock === 0
                                                ? 'text-rose-600 dark:text-rose-400'
                                                : product.stock < 10
                                                  ? 'text-amber-600 dark:text-amber-400'
                                                  : 'text-muted-foreground'
                                        "
                                    >
                                        {{ product.stock }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <StatusBadge :status="product.status" />
                            </td>
                            <td class="text-xs text-muted-foreground">
                                {{ product.created_at }}
                            </td>
                            <td>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                                            aria-label="Product actions"
                                        >
                                            <Ellipsis class="size-4" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end" class="w-44">
                                        <DropdownMenuLabel class="text-xs">
                                            {{ product.name }}
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="copySku(product.sku)"
                                        >
                                            <Copy class="mr-2 size-4" />
                                            Copy SKU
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
                    <Boxes class="size-5" />
                </span>
                <p class="text-sm font-semibold">No products found</p>
                <p class="max-w-xs text-xs text-muted-foreground">
                    Adjust your filters or add a new product to get started.
                </p>
                <button
                    type="button"
                    class="chip mt-2"
                    @click="resetFilters"
                >
                    Clear filters
                </button>
            </div>

            <Pagination :paginator="products" />
        </section>
    </div>

    <Dialog v-model:open="createOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Add a new product</DialogTitle>
                <DialogDescription>
                    Fill in the details below. A SKU and color swatch are
                    generated automatically.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submitProduct">
                <div class="grid gap-2">
                    <Label for="product-name">Product name</Label>
                    <Input
                        id="product-name"
                        v-model="form.name"
                        placeholder="e.g. Nova Wireless Charger"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="product-category">Category</Label>
                        <input
                            id="product-category"
                            v-model="form.category"
                            list="product-categories"
                            class="field"
                            required
                        />
                        <datalist id="product-categories">
                            <option
                                v-for="option in categories"
                                :key="option"
                                :value="option"
                            />
                        </datalist>
                        <InputError :message="form.errors.category" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="product-status">Status</Label>
                        <select
                            id="product-status"
                            v-model="form.status"
                            class="field"
                        >
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Archived</option>
                        </select>
                        <InputError :message="form.errors.status" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="product-price">Price (USD)</Label>
                        <Input
                            id="product-price"
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            required
                        />
                        <InputError :message="form.errors.price" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="product-stock">Stock</Label>
                        <Input
                            id="product-stock"
                            v-model="form.stock"
                            type="number"
                            min="0"
                            step="1"
                            required
                        />
                        <InputError :message="form.errors.stock" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="product-description">
                        Description
                        <span class="text-xs font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <textarea
                        id="product-description"
                        v-model="form.description"
                        rows="3"
                        class="field h-auto py-2"
                        placeholder="Short summary shown in the catalog…"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <DialogFooter class="mt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="createOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        <Plus v-else class="size-4" />
                        Create product
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
