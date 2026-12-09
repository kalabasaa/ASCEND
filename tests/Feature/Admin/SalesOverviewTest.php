<?php

use App\Models\Sale;
use App\Models\User;

test('admin sales overview graphs completed sales for the last seven days', function () {
    $admin = User::create([
        'username' => 'sales-admin',
        'email' => 'sales-admin@example.test',
        'password' => 'password',
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
    $saleDate = today()->subDays(2)->setTime(12, 0);

    Sale::create([
        'user_id' => $admin->id,
        'sale_date' => $saleDate,
        'total_amount' => 125.50,
        'status' => 'completed',
    ]);

    Sale::create([
        'user_id' => $admin->id,
        'sale_date' => $saleDate,
        'total_amount' => 500,
        'status' => 'cancelled',
    ]);

    Sale::create([
        'user_id' => $admin->id,
        'sale_date' => today()->subDays(8)->setTime(12, 0),
        'total_amount' => 999,
        'status' => 'completed',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Sales overview')
        ->assertSee('₱125.50')
        ->assertViewHas('salesChart', function (array $chart) use ($saleDate) {
            return count($chart) === 7
                && $chart[$saleDate->format('D')] === 125.5
                && array_sum($chart) === 125.5;
        });
});
