<?php

use App\Models\Sale;
use App\Models\User;
use Database\Seeders\SalesOverviewSeeder;
use Illuminate\Support\Facades\DB;

test('sales overview seeder fills missing days without duplicating sales', function () {
    $admin = User::create([
        'username' => 'sales-seeder-admin',
        'email' => 'sales-seeder-admin@example.test',
        'password' => 'password',
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $productId = DB::table('products')->insertGetId([
        'name' => 'Demo supplement',
        'category' => 'Supplements',
        'price' => 200,
        'stock_quantity' => 100,
        'low_stock_threshold' => 5,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $existingSale = Sale::create([
        'user_id' => $admin->id,
        'sale_date' => today()->setTime(12, 0),
        'total_amount' => 321,
        'status' => 'completed',
    ]);

    $seeder = app(SalesOverviewSeeder::class);
    $seeder->run();
    $seeder->run();

    $dailySales = DB::table('sales')
        ->where('status', 'completed')
        ->whereBetween('sale_date', [today()->subDays(6), today()->endOfDay()])
        ->selectRaw('DATE(sale_date) as sale_day, COUNT(*) as total')
        ->groupByRaw('DATE(sale_date)')
        ->pluck('total', 'sale_day');

    expect($dailySales)->toHaveCount(7);

    foreach (range(0, 6) as $daysAgo) {
        expect((int) $dailySales->get(today()->subDays($daysAgo)->toDateString(), 0))->toBe(1);
    }

    expect((float) DB::table('sales')->where('id', $existingSale->id)->value('total_amount'))->toBe(321.0)
        ->and(DB::table('sold_products')->where('product_id', $productId)->count())->toBe(6)
        ->and(DB::table('payments')->where('payment_type', 'product')->count())->toBe(6);
});
