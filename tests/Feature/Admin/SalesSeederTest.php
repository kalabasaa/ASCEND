<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

test('database seeder creates sales for every day shown on the admin graph', function () {
    app(DatabaseSeeder::class)->run();

    $dailySales = DB::table('sales')
        ->selectRaw('DATE(sale_date) as sale_day, COUNT(*) as total')
        ->groupByRaw('DATE(sale_date)')
        ->pluck('total', 'sale_day');

    foreach (range(0, 6) as $daysAgo) {
        expect((int) $dailySales->get(today()->subDays($daysAgo)->toDateString(), 0))->toBe(2);
    }
});
