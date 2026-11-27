<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    private const REVENUE_STATUSES = ['paid', 'processing', 'shipped', 'completed'];

    private const STATUS_COLORS = [
        'completed' => '#22c55e',
        'paid' => '#14b8a6',
        'processing' => '#6366f1',
        'shipped' => '#0ea5e9',
        'pending' => '#f59e0b',
        'refunded' => '#f97316',
        'cancelled' => '#ef4444',
    ];

    private const CHANNEL_COLORS = [
        'organic' => '#6366f1',
        'direct' => '#14b8a6',
        'social' => '#ec4899',
        'referral' => '#f59e0b',
        'email' => '#8b5cf6',
    ];

    public function index(): Response
    {
        $periodStart = now()->subDays(29)->startOfDay();

        $revenue = (float) Order::query()
            ->where('placed_at', '>=', $periodStart)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->sum('total');

        $orders = Order::query()
            ->where('placed_at', '>=', $periodStart)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->count();

        $refunded = Order::query()
            ->where('placed_at', '>=', $periodStart)
            ->where('status', 'refunded')
            ->count();

        $totalOrders = Order::query()->where('placed_at', '>=', $periodStart)->count();

        $customersWithOrders = Order::query()->distinct()->count('customer_id');
        $repeatCustomers = Order::query()
            ->select('customer_id')
            ->groupBy('customer_id')
            ->havingRaw('count(*) > 1')
            ->get()
            ->count();

        $kpis = [
            [
                'label' => 'Revenue (30 days)',
                'value' => round($revenue, 2),
                'format' => 'currency',
                'change' => 12.8,
                'caption' => 'vs previous 30 days',
            ],
            [
                'label' => 'Avg. order value',
                'value' => $orders > 0 ? round($revenue / $orders, 2) : 0,
                'format' => 'currency',
                'change' => 4.2,
                'caption' => 'across all paid orders',
            ],
            [
                'label' => 'Repeat purchase rate',
                'value' => $customersWithOrders > 0 ? round(($repeatCustomers / $customersWithOrders) * 100, 1) : 0,
                'format' => 'percent',
                'change' => 2.1,
                'caption' => 'customers with 2+ orders',
            ],
            [
                'label' => 'Refund rate',
                'value' => $totalOrders > 0 ? round(($refunded / $totalOrders) * 100, 1) : 0,
                'format' => 'percent',
                'change' => -0.8,
                'caption' => 'of all orders placed',
            ],
        ];

        return Inertia::render('Analytics', [
            'kpis' => $kpis,
            'revenueMonthly' => $this->revenueMonthly(),
            'revenueDaily' => $this->revenueDaily(30),
            'channelBreakdown' => $this->channelBreakdown($totalOrders),
            'statusBreakdown' => $this->statusBreakdown(),
            'weekdayRevenue' => $this->weekdayRevenue(),
            'topProducts' => $this->topProducts(),
            'audience' => $this->audience(),
        ]);
    }

    /**
     * @return Collection<int, array{label: string, revenue: float, orders: int}>
     */
    private function revenueMonthly(): Collection
    {
        $start = now()->subMonthsNoOverflow(11)->startOfMonth();

        $rows = Order::query()
            ->where('placed_at', '>=', $start)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->get(['placed_at', 'total'])
            ->groupBy(fn (Order $order) => $order->placed_at->format('Y-m'));

        return collect(range(11, 0))->map(function (int $monthsAgo) use ($rows) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($monthsAgo);
            $key = $month->format('Y-m');
            $orders = $rows->get($key, collect());

            return [
                'label' => $month->format('M'),
                'revenue' => round((float) $orders->sum('total'), 2),
                'orders' => $orders->count(),
            ];
        });
    }

    /**
     * @return Collection<int, array{date: string, label: string, revenue: float}>
     */
    private function revenueDaily(int $days): Collection
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = Order::query()
            ->where('placed_at', '>=', $start)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->get(['placed_at', 'total'])
            ->groupBy(fn (Order $order) => $order->placed_at->toDateString())
            ->map(fn (Collection $orders) => (float) $orders->sum('total'));

        return collect(range($days - 1, 0))->map(function (int $daysAgo) use ($rows) {
            $date = now()->subDays($daysAgo)->startOfDay();

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('M j'),
                'revenue' => round($rows[$date->toDateString()] ?? 0, 2),
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function channelBreakdown(int $totalOrders): Collection
    {
        return Order::query()
            ->where('placed_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('channel, count(*) as orders, sum(total) as revenue')
            ->groupBy('channel')
            ->orderByDesc('orders')
            ->get()
            ->map(fn ($row) => [
                'name' => ucfirst($row->channel),
                'channel' => $row->channel,
                'orders' => (int) $row->orders,
                'revenue' => round((float) $row->revenue, 2),
                'percent' => $totalOrders > 0 ? round(((int) $row->orders / $totalOrders) * 100, 1) : 0,
                'color' => self::CHANNEL_COLORS[$row->channel] ?? '#94a3b8',
            ]);
    }

    /**
     * @return Collection<int, array{name: string, value: int, color: string}>
     */
    private function statusBreakdown(): Collection
    {
        return Order::query()
            ->where('placed_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('status, count(*) as value')
            ->groupBy('status')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row) => [
                'name' => ucfirst($row->status),
                'status' => $row->status,
                'value' => (int) $row->value,
                'color' => self::STATUS_COLORS[$row->status] ?? '#94a3b8',
            ]);
    }

    /**
     * @return Collection<int, array{label: string, revenue: float}>
     */
    private function weekdayRevenue(): Collection
    {
        $labels = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

        $rows = Order::query()
            ->where('placed_at', '>=', now()->subDays(89)->startOfDay())
            ->whereIn('status', self::REVENUE_STATUSES)
            ->get(['placed_at', 'total'])
            ->groupBy(fn (Order $order) => $order->placed_at->dayOfWeekIso)
            ->map(fn (Collection $orders) => (float) $orders->sum('total'));

        return collect($labels)->map(fn (string $label, int $day) => [
            'label' => $label,
            'revenue' => round($rows[$day] ?? 0, 2),
        ])->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function topProducts(): Collection
    {
        return Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.placed_at', '>=', now()->subDays(29)->startOfDay())
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->select('products.id', 'products.name', 'products.category', 'products.price', 'products.color')
            ->selectRaw('sum(order_items.quantity) as units')
            ->selectRaw('sum(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('products.id', 'products.name', 'products.category', 'products.price', 'products.color')
            ->orderByDesc('revenue')
            ->limit(6)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price' => (float) $product->price,
                'color' => $product->color,
                'units' => (int) $product->units,
                'revenue' => round((float) $product->revenue, 2),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function audience(): array
    {
        $total = Customer::query()->count();

        $byCountry = Customer::query()
            ->selectRaw('country, count(*) as value')
            ->groupBy('country')
            ->orderByDesc('value')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->country,
                'value' => (int) $row->value,
                'percent' => $total > 0 ? round(((int) $row->value / $total) * 100, 1) : 0,
            ]);

        $newThisMonth = Customer::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        return [
            'total' => $total,
            'new_this_month' => $newThisMonth,
            'by_country' => $byCountry,
        ];
    }
}
