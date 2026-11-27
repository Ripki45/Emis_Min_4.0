<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const COLORS = ['#6366f1', '#14b8a6', '#f59e0b', '#ec4899', '#8b5cf6', '#0ea5e9'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $category = (string) $request->string('category', 'all');
        $status = (string) $request->string('status', 'all');
        $sort = (string) $request->string('sort', 'created_at');
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, ['name', 'price', 'stock', 'created_at'], true)) {
            $sort = 'created_at';
        }

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderBy($sort, $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category,
                'description' => $product->description,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'status' => $product->status,
                'color' => $product->color,
                'created_at' => $product->created_at?->format('M j, Y'),
            ]);

        return Inertia::render('Products', [
            'products' => $products,
            'categories' => Product::query()->distinct()->orderBy('category')->pluck('category'),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $status,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'summary' => [
                'total' => Product::query()->count(),
                'active' => Product::query()->where('status', 'active')->count(),
                'low_stock' => Product::query()->where('status', 'active')->where('stock', '<', 10)->count(),
                'inventory_value' => round((float) Product::query()->sum(DB::raw('price * stock')), 2),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', 'in:active,draft,archived'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['sku'] = 'SKU-'.Str::upper(Str::random(6));
        $data['color'] = self::COLORS[array_rand(self::COLORS)];

        Product::create($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Product created successfully.',
        ]);

        return back();
    }
}
