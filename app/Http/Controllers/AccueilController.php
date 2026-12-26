<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccueilController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $authenticatedUser = $request->user();

        if ($authenticatedUser->isSuperAdmin()) {
            return redirect()->route('super-admin.index');
        }

        $store = $authenticatedUser->currentStore();
        $timezone = $store->timezone ?: config('app.timezone');
        $now = Carbon::now($timezone);
        $todayFrom = $now->copy()->startOfDay()->utc();
        $todayTo = $now->copy()->endOfDay()->utc();
        $monthFrom = $now->copy()->startOfMonth()->utc();
        $monthTo = $now->copy()->endOfDay()->utc();

        $todayOrders = $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$todayFrom, $todayTo]);
        $todayRevenue = (int) (clone $todayOrders)->sum(DB::raw('total_amount - returned_amount'));
        $todaySalesCount = (int) (clone $todayOrders)->count();
        $todayAverageBasket = $todaySalesCount > 0 ? (int) round($todayRevenue / $todaySalesCount) : 0;

        $monthRevenue = (int) $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$monthFrom, $monthTo])
            ->sum(DB::raw('total_amount - returned_amount'));
        $monthSalesCount = (int) $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$monthFrom, $monthTo])
            ->count();

        $pendingOrdersCount = (int) $store->salesOrders()
            ->whereIn('status', ['pending', 'partially_paid'])
            ->count();
        $pendingBalance = (int) $store->salesOrders()
            ->whereIn('status', ['pending', 'partially_paid'])
            ->sum(DB::raw('total_amount - paid_amount - returned_amount'));

        $lowStockCount = (int) $store->products()
            ->with('variants')
            ->get()
            ->filter(function ($product): bool {
                if ($product->variants->isNotEmpty()) {
                    return (int) $product->variants->sum('stock_quantity') <= (int) $product->minimum_stock;
                }

                return (int) $product->stock_quantity <= (int) $product->minimum_stock;
            })
            ->count();

        $recentOrders = $store->salesOrders()
            ->latest('ordered_at')
            ->limit(5)
            ->get(['id', 'reference', 'customer_name', 'status', 'total_amount', 'returned_amount', 'ordered_at']);

        $chartStart = $now->copy()->subDays(6)->startOfDay();
        $chartOrders = $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$chartStart->copy()->utc(), $todayTo])
            ->get(['total_amount', 'returned_amount', 'ordered_at']);
        $chart = [];
        for ($day = 0; $day < 7; $day++) {
            $date = $chartStart->copy()->addDays($day);
            $amount = $chartOrders
                ->filter(fn ($order): bool => $order->ordered_at->timezone($timezone)->toDateString() === $date->toDateString())
                ->sum(fn ($order): int => (int) $order->total_amount - (int) $order->returned_amount);
            $chart[] = [
                'label' => $date->format('d/m'),
                'amount' => (int) $amount,
            ];
        }
        $chartMax = max(1, ...array_column($chart, 'amount'));

        return view('home.accueil', compact(
            'authenticatedUser',
            'store',
            'todayRevenue',
            'todaySalesCount',
            'todayAverageBasket',
            'monthRevenue',
            'monthSalesCount',
            'pendingOrdersCount',
            'pendingBalance',
            'lowStockCount',
            'recentOrders',
            'chart',
            'chartMax',
        ));
    }
}
