<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $channel = (string) $request->string('channel', 'all');
        $sort = (string) $request->string('sort', 'placed_at');
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, ['placed_at', 'total', 'number'], true)) {
            $sort = 'placed_at';
        }

        $orders = Order::query()
            ->with('customer:id,name,email,avatar_color,company')
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($channel !== 'all', fn ($query) => $query->where('channel', $channel))
            ->orderBy($sort, $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'channel' => $order->channel,
                'items_count' => $order->items_count,
                'total' => (float) $order->total,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'placed_human' => $order->placed_at?->diffForHumans(),
                'placed_date' => $order->placed_at?->format('M j, Y'),
                'customer' => [
                    'name' => $order->customer->name,
                    'email' => $order->customer->email,
                    'company' => $order->customer->company,
                    'avatar_color' => $order->customer->avatar_color,
                ],
            ]);

        $statusCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Orders', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'channel' => $channel,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'summary' => [
                'all' => (int) $statusCounts->sum(),
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'processing' => (int) ($statusCounts['processing'] ?? 0),
                'shipped' => (int) ($statusCounts['shipped'] ?? 0),
                'completed' => (int) ($statusCounts['completed'] ?? 0),
                'refunded' => (int) ($statusCounts['refunded'] ?? 0),
                'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
            ],
            'channels' => Order::query()->distinct()->orderBy('channel')->pluck('channel'),
        ]);
    }
}
