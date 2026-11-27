<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class AdminTemplateSeeder extends Seeder
{
    /**
     * Seed a realistic dataset for the admin dashboard template.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Alex Morgan',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        if (Customer::query()->exists()) {
            return;
        }

        fake()->seed(20261127);

        $customers = $this->seedCustomers();
        $products = $this->seedProducts();
        $this->seedOrders($customers, $products);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Customer>
     */
    private function seedCustomers(): \Illuminate\Support\Collection
    {
        $companies = [
            'Northwind Studio', 'Acme Labs', 'Blue Harbor', 'Cedar & Co',
            'Lumen Works', 'Orbit Digital', 'Pinecrest', 'Riverstone',
            'Sable Interactive', 'Tidewater', 'Umbra Design', 'Vertex Group',
            'Willow & Sage', 'Zephyr Media', 'Atlas Foundry', 'Beacon Supply',
        ];

        $countries = ['US', 'GB', 'DE', 'NL', 'CA', 'AU', 'SE', 'FR', 'JP', 'SG'];

        $colors = [
            '#6366f1', '#14b8a6', '#f59e0b', '#ec4899', '#8b5cf6',
            '#0ea5e9', '#22c55e', '#f97316', '#ef4444', '#64748b',
        ];

        $statuses = ['active', 'active', 'active', 'vip', 'vip', 'inactive', 'new'];

        $customers = collect();

        for ($i = 0; $i < 28; $i++) {
            $name = fake()->name();

            $customers->push(Customer::create([
                'name' => $name,
                'email' => fake()->unique()->safeEmail(),
                'company' => fake()->boolean(70) ? $companies[array_rand($companies)] : null,
                'country' => $countries[array_rand($countries)],
                'status' => $statuses[array_rand($statuses)],
                'avatar_color' => $colors[$i % count($colors)],
                'last_active_at' => Carbon::now()->subMinutes(mt_rand(5, 60 * 24 * 20)),
                'created_at' => Carbon::now()->subDays(mt_rand(2, 300)),
            ]));
        }

        return $customers;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function seedProducts(): \Illuminate\Support\Collection
    {
        $catalog = [
            ['Aurora Wireless Headphones', 'AUD-101', 'Audio', 249.00, 64, '#6366f1', 'Immersive over-ear headphones with adaptive noise cancelling and 40-hour battery life.'],
            ['Pulse Smart Watch', 'WRB-204', 'Wearables', 199.00, 42, '#14b8a6', 'Health tracking, sleep insights and a bright always-on AMOLED display.'],
            ['Nimbus Desk Lamp', 'LGT-310', 'Lighting', 89.00, 12, '#f59e0b', 'Warm-to-cool tunable LED lamp with a minimalist aluminium arm.'],
            ['Terra Ceramic Mug', 'HOM-412', 'Home', 24.00, 180, '#f97316', 'Hand-glazed stoneware mug that keeps drinks warm for longer.'],
            ['Flux Mechanical Keyboard', 'ACC-518', 'Accessories', 149.00, 28, '#8b5cf6', 'Low-profile mechanical keyboard with hot-swappable tactile switches.'],
            ['Halo Portable Speaker', 'AUD-119', 'Audio', 119.00, 7, '#0ea5e9', 'Pocket-sized 360° speaker with rich bass and IP67 water resistance.'],
            ['Drift Ergonomic Mouse', 'ACC-522', 'Accessories', 79.00, 95, '#22c55e', 'Sculpted vertical mouse designed to keep your wrist relaxed all day.'],
            ['Lumen LED Strip', 'LGT-315', 'Lighting', 39.00, 0, '#ec4899', 'App-controlled ambient light strip with 16 million colours.'],
            ['Atlas Laptop Stand', 'OFF-607', 'Office', 59.00, 53, '#64748b', 'Adjustable aluminium stand that lifts your screen to eye level.'],
            ['Wave Noise-Cancelling Earbuds', 'AUD-126', 'Audio', 179.00, 36, '#ef4444', 'Compact earbuds with hybrid ANC and wireless charging case.'],
            ['Echo Smart Hub', 'HOM-420', 'Home', 129.00, 18, '#a855f7', 'Central hub that connects your lighting, climate and security devices.'],
            ['Vertex Standing Mat', 'OFF-611', 'Office', 69.00, 3, '#0f766e', 'Cushioned anti-fatigue mat for standing desks and long work sessions.'],
        ];

        $products = collect();

        foreach ($catalog as [$name, $sku, $category, $price, $stock, $color, $description]) {
            $products->push(Product::create([
                'name' => $name,
                'sku' => $sku,
                'category' => $category,
                'description' => $description,
                'price' => $price,
                'stock' => $stock,
                'status' => $stock === 0 ? 'draft' : 'active',
                'color' => $color,
            ]));
        }

        return $products;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Customer>  $customers
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function seedOrders($customers, $products): void
    {
        $statuses = [
            'completed', 'completed', 'completed', 'completed',
            'paid', 'paid', 'paid',
            'processing', 'processing',
            'shipped', 'shipped',
            'pending',
            'refunded',
            'cancelled',
        ];

        $channels = [
            'organic', 'organic', 'organic', 'organic', 'organic',
            'direct', 'direct', 'direct', 'direct',
            'social', 'social', 'social',
            'referral', 'referral',
            'email', 'email',
        ];

        $orderCount = 620;

        for ($i = 1; $i <= $orderCount; $i++) {
            $isRecent = $i > $orderCount - 21;

            if ($isRecent) {
                $placedAt = Carbon::now()
                    ->subDays(($i - ($orderCount - 21) - 1) % 7)
                    ->subMinutes(mt_rand(30, 720));
            } else {
                $placedAt = Carbon::now()
                    ->subDays(mt_rand(0, 364))
                    ->subMinutes(mt_rand(0, 1439));
            }

            $order = Order::create([
                'customer_id' => $customers->random()->id,
                'number' => 'ORD-'.(10400 + $i),
                'status' => $isRecent
                    ? (mt_rand(0, 1) === 1 ? 'completed' : 'paid')
                    : $statuses[array_rand($statuses)],
                'channel' => $channels[array_rand($channels)],
                'placed_at' => $placedAt,
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);

            $subtotal = 0.0;

            foreach ($products->shuffle()->take(mt_rand(1, 3)) as $product) {
                $quantity = mt_rand(1, 3);
                $unitPrice = (float) $product->price;
                $subtotal += $quantity * $unitPrice;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ]);
            }

            $shipping = mt_rand(0, 1) === 1 ? 9.0 : 0.0;

            $order->update([
                'subtotal' => round($subtotal, 2),
                'shipping' => $shipping,
                'total' => round($subtotal + $shipping, 2),
            ]);
        }
    }
}
