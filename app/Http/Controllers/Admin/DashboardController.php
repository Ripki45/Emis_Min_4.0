<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Statuses that count towards realised revenue.
     */
    private const REVENUE_STATUSES = ['paid', 'processing', 'shipped', 'completed'];

    private const CATEGORY_COLORS = [
        'Audio' => '#6366f1',
        'Wearables' => '#14b8a6',
        'Lighting' => '#f59e0b',
        'Home' => '#f97316',
        'Accessories' => '#ec4899',
        'Office' => '#0ea5e9',
    ];

    public function index(): Response
    {
        $periodStart = now()->subDays(29)->startOfDay();
        $previousStart = now()->subDays(59)->startOfDay();
        $previousEnd = now()->subDays(30)->endOfDay();

        $revenue = $this->revenueBetween($periodStart, now());
        $previousRevenue = $this->revenueBetween($previousStart, $previousEnd);
        $orders = $this->ordersBetween($periodStart, now());
        $previousOrders = $this->ordersBetween($previousStart, $previousEnd);

        $newCustomers = Customer::query()->where('created_at', '>=', $periodStart)->count();
        $previousCustomers = Customer::query()
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->count();

        $averageOrder = $orders > 0 ? $revenue / $orders : 0;
        $previousAverage = $previousOrders > 0 ? $previousRevenue / $previousOrders : 0;

        $revenueSpark = $this->dailyMetric(
            fn (CarbonInterface $start) => $this->revenueBetween($start, $start->copy()->endOfDay()),
            7,
        );

        $ordersSpark = $this->dailyMetric(
            fn (CarbonInterface $start) => $this->ordersBetween($start, $start->copy()->endOfDay()),
            7,
        );

        $customersSpark = $this->dailyMetric(
            fn (CarbonInterface $start) => Customer::query()
                ->whereBetween('created_at', [$start, $start->copy()->endOfDay()])
                ->count(),
            7,
        );

        $averageSpark = $this->dailyMetric(function (CarbonInterface $start) {
            $dayRevenue = $this->revenueBetween($start, $start->copy()->endOfDay());
            $dayOrders = $this->ordersBetween($start, $start->copy()->endOfDay());

            return $dayOrders > 0 ? round($dayRevenue / $dayOrders, 2) : 0;
        }, 7);

        $stats = [
            [
                'key' => 'revenue',
                'label' => 'Total revenue',
                'value' => round($revenue, 2),
                'format' => 'currency',
                'change' => $this->percentChange($revenue, $previousRevenue),
                'icon' => 'wallet',
                'tone' => 'indigo',
                'spark' => $revenueSpark,
            ],
            [
                'key' => 'orders',
                'label' => 'Orders',
                'value' => $orders,
                'format' => 'number',
                'change' => $this->percentChange($orders, $previousOrders),
                'icon' => 'shopping-bag',
                'tone' => 'teal',
                'spark' => $ordersSpark,
            ],
            [
                'key' => 'customers',
                'label' => 'New customers',
                'value' => $newCustomers,
                'format' => 'number',
                'change' => $this->percentChange($newCustomers, $previousCustomers),
                'icon' => 'users',
                'tone' => 'amber',
                'spark' => $customersSpark,
            ],
            [
                'key' => 'average',
                'label' => 'Avg. order value',
                'value' => round($averageOrder, 2),
                'format' => 'currency',
                'change' => $this->percentChange($averageOrder, $previousAverage),
                'icon' => 'trending-up',
                'tone' => 'violet',
                'spark' => $averageSpark,
            ],
        ];

        $revenueSeries = $this->revenueSeries(90);
        $categoryBreakdown = $this->categoryBreakdown();
        $topProducts = $this->topProducts();

        $recentOrders = Order::query()
            ->with('customer:id,name,email,avatar_color')
            ->latest('placed_at')
            ->limit(7)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'channel' => $order->channel,
                'total' => (float) $order->total,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'placed_human' => $order->placed_at?->diffForHumans(),
                'customer' => [
                    'name' => $order->customer->name,
                    'email' => $order->customer->email,
                    'avatar_color' => $order->customer->avatar_color,
                ],
            ]);

        $activity = $this->activityFeed();

        $monthlyRevenue = $this->revenueBetween(now()->startOfMonth(), now());
        $goalTarget = 35000;
        $goal = [
            'label' => 'Monthly revenue goal',
            'current' => round($monthlyRevenue, 2),
            'target' => $goalTarget,
            'percent' => min(100, (int) round(($monthlyRevenue / $goalTarget) * 100)),
        ];

        $inventory = [
            'low_stock' => Product::query()
                ->where('status', 'active')
                ->where('stock', '<', 10)
                ->count(),
            'out_of_stock' => Product::query()
                ->where('status', 'active')
                ->where('stock', 0)
                ->count(),
            'total_units' => (int) Product::query()->sum('stock'),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'revenueSeries' => $revenueSeries,
            'categoryBreakdown' => $categoryBreakdown,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
            'activity' => $activity,
            'goal' => $goal,
            'inventory' => $inventory,
            'range' => [
                'from' => $periodStart->toDateString(),
                'to' => now()->toDateString(),
            ],
        ]);
    }

    private function revenueBetween(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->whereIn('status', self::REVENUE_STATUSES)
            ->sum('total');
    }

    private function ordersBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->whereIn('status', self::REVENUE_STATUSES)
            ->count();
    }

    private function percentChange(float $current, float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @param  callable(CarbonInterface): (float|int)  $resolver
     * @return array<int, float>
     */
    private function dailyMetric(callable $resolver, int $days): array
    {
        return collect(range($days - 1, 0))
            ->map(function (int $daysAgo) use ($resolver) {
                $day = now()->subDays($daysAgo)->startOfDay();

                return round((float) $resolver($day), 2);
            })
            ->all();
    }

    /**
     * @return Collection<int, array{date: string, label: string, revenue: float}>
     */
    private function revenueSeries(int $days): Collection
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
     * @return Collection<int, array{name: string, value: float, color: string}>
     */
    private function categoryBreakdown(): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.placed_at', '>=', now()->subDays(29)->startOfDay())
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->selectRaw('products.category as name, sum(order_items.quantity * order_items.unit_price) as value')
            ->groupBy('products.category')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'value' => round((float) $row->value, 2),
                'color' => self::CATEGORY_COLORS[$row->name] ?? '#94a3b8',
            ]);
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
            ->select('products.id', 'products.name', 'products.category', 'products.price', 'products.stock', 'products.color')
            ->selectRaw('sum(order_items.quantity) as units')
            ->selectRaw('sum(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('products.id', 'products.name', 'products.category', 'products.price', 'products.stock', 'products.color')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price' => (float) $product->price,
                'stock' => (int) $product->stock,
                'color' => $product->color,
                'units' => (int) $product->units,
                'revenue' => round((float) $product->revenue, 2),
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function activityFeed(): Collection
    {
        $orders = Order::query()
            ->with('customer:id,name,avatar_color')
            ->latest('placed_at')
            ->limit(4)
            ->get()
            ->map(fn (Order $order) => [
                'id' => 'order-'.$order->id,
                'type' => 'order',
                'title' => "Order {$order->number} placed",
                'description' => $order->customer->name,
                'status' => $order->status,
                'amount' => (float) $order->total,
                'time' => $order->placed_at?->diffForHumans(),
                'timestamp' => $order->placed_at?->timestamp ?? 0,
                'color' => $order->customer->avatar_color,
            ]);

        $customers = Customer::query()
            ->latest('created_at')
            ->limit(3)
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => 'customer-'.$customer->id,
                'type' => 'customer',
                'title' => 'New customer joined',
                'description' => $customer->name,
                'status' => $customer->status,
                'amount' => null,
                'time' => $customer->created_at?->diffForHumans(),
                'timestamp' => $customer->created_at?->timestamp ?? 0,
                'color' => $customer->avatar_color,
            ]);

        return $orders
            ->merge($customers)
            ->sortByDesc('timestamp')
            ->values()
            ->take(6);
    }
}
