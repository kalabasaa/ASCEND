<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberSubscription;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Trainer;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $today = today();
        $salesByDay = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$today->copy()->subDays(6), $today->copy()->endOfDay()])
            ->selectRaw('DATE(sale_date) as sale_day, SUM(total_amount) as total')
            ->groupByRaw('DATE(sale_date)')
            ->pluck('total', 'sale_day');

        $salesChart = collect(range(6, 0))
            ->mapWithKeys(function (int $daysAgo) use ($today, $salesByDay) {
                $date = $today->copy()->subDays($daysAgo);

                return [$date->format('D') => (float) $salesByDay->get($date->toDateString(), 0)];
            })
            ->all();

        return view('admin.dashboard', [
            'stats' => [
                'total_users' => User::count(),
                'total_members' => Member::count(),
                'active_subscriptions' => MemberSubscription::where('status', 'active')->count(),
                'total_trainers' => Trainer::count(),
                'total_products' => Product::count(),
                'todays_sales' => Sale::where('status', 'completed')
                    ->whereDate('sale_date', $today)
                    ->sum('total_amount'),
            ],
            'salesChart' => $salesChart,
            'recentTransactions' => Sale::with(['member', 'user'])->latest('sale_date')->take(5)->get(),
            'recentRegistrations' => Member::latest()->take(5)->get(),
        ]);
    }
}
