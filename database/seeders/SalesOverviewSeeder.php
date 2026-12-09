<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesOverviewSeeder extends Seeder
{
    public function run(): void
    {
        $staffId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
        $products = DB::table('products')->where('status', 'active')->orderBy('id')->get();

        if (! $staffId || $products->isEmpty()) {
            throw new RuntimeException('SalesOverviewSeeder requires an admin user and at least one active product.');
        }

        $today = today();
        $daysWithSales = DB::table('sales')
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$today->copy()->subDays(6), $today->copy()->endOfDay()])
            ->selectRaw('DATE(sale_date) as sale_day')
            ->groupByRaw('DATE(sale_date)')
            ->pluck('sale_day')
            ->flip();

        foreach (range(6, 0) as $daysAgo) {
            $saleDate = $today->copy()->subDays($daysAgo)->setTime(12, 0);
            $day = $saleDate->toDateString();

            if ($daysWithSales->has($day)) {
                continue;
            }

            $product = $products->get($daysAgo % $products->count());
            $quantity = 1 + ($daysAgo % 3);
            $unitPrice = (float) $product->price;
            $total = round($unitPrice * $quantity, 2);

            DB::transaction(function () use ($day, $product, $quantity, $saleDate, $staffId, $total, $unitPrice) {
                $saleId = DB::table('sales')->insertGetId([
                    'member_id' => null,
                    'user_id' => $staffId,
                    'sale_date' => $saleDate,
                    'total_amount' => $total,
                    'status' => 'completed',
                    'created_at' => $saleDate,
                    'updated_at' => $saleDate,
                ]);

                DB::table('sold_products')->insert([
                    'sale_id' => $saleId,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $total,
                    'created_at' => $saleDate,
                    'updated_at' => $saleDate,
                ]);

                DB::table('payments')->insert([
                    'payment_type' => 'product',
                    'subscription_id' => null,
                    'sale_id' => $saleId,
                    'amount' => $total,
                    'payment_method' => 'cash',
                    'payment_date' => $day,
                    'reference_number' => null,
                    'created_at' => $saleDate,
                    'updated_at' => $saleDate,
                ]);
            });

            $daysWithSales->put($day, true);
        }
    }
}
