<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Models\Order;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $totalRevenueIdr = (int) Order::query()->paid()->sum('amount_idr');
        $paidOrdersCount = Order::query()->paid()->count();
        $monthlyRevenueIdr = (int) Order::query()
            ->paid()
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount_idr');
        $monthlyPaidOrdersCount = Order::query()
            ->paid()
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->count();

        $activeLicensesCount = License::query()->active()->count();
        $boundDevicesCount = License::query()->bound()->count();
        $latestRelease = AppRelease::latestRelease();
        $appConfig = AppConfig::current();

        $recentOrders = Order::query()
            ->with(['package', 'license'])
            ->latest()
            ->limit(5)
            ->get();

        $recentActivations = License::query()
            ->whereNotNull('activated_at')
            ->latest('activated_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'totalRevenueIdr' => $totalRevenueIdr,
            'paidOrdersCount' => $paidOrdersCount,
            'monthlyRevenueIdr' => $monthlyRevenueIdr,
            'monthlyPaidOrdersCount' => $monthlyPaidOrdersCount,
            'activeLicensesCount' => $activeLicensesCount,
            'boundDevicesCount' => $boundDevicesCount,
            'latestRelease' => $latestRelease,
            'appConfig' => $appConfig,
            'recentOrders' => $recentOrders,
            'recentActivations' => $recentActivations,
        ]);
    }
}
