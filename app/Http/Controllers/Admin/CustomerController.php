<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $sort = (string) $request->string('sort', 'total_spent');
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, ['name', 'total_spent', 'orders_count', 'created_at'], true)) {
            $sort = 'total_spent';
        }

        $customers = Customer::query()
            ->withCount('orders')
            ->withSum('orders as total_spent', 'total')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderBy($sort, $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'company' => $customer->company,
                'country' => $customer->country,
                'status' => $customer->status,
                'avatar_color' => $customer->avatar_color,
                'orders_count' => $customer->orders_count,
                'total_spent' => round((float) ($customer->total_spent ?? 0), 2),
                'joined' => $customer->created_at?->format('M j, Y'),
                'last_active' => $customer->last_active_at?->diffForHumans(),
            ]);

        return Inertia::render('Customers', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'summary' => [
                'total' => Customer::query()->count(),
                'active' => Customer::query()->where('status', 'active')->count(),
                'vip' => Customer::query()->where('status', 'vip')->count(),
                'new' => Customer::query()->where('status', 'new')->count(),
            ],
        ]);
    }
}
