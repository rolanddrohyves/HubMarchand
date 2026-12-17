<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SalesOrderItem;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Models\Store;
use App\Services\AnalyticsPeriod;
use App\Services\StoreRoleAccess;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsPeriod $analyticsPeriod, StoreRoleAccess $roles): View
    {
        $store = $request->user()->currentStore();
        $period = $request->validate(['period' => ['nullable', Rule::in(['day', 'week', 'month', 'year'])]])['period'] ?? 'month';
        $timezone = $store->timezone ?: config('app.timezone');
        [$from, $to, $previousFrom, $previousTo] = $analyticsPeriod->resolve($store, $period);
        $orders = $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()]);
        $previousOrders = $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$previousFrom->copy()->utc(), $previousTo->copy()->utc()]);
        $revenue = (int) (clone $orders)->sum(DB::raw('total_amount - returned_amount'));
        $returnedCost = SalesReturnItem::query()
            ->whereHas('salesReturn.order', fn ($query) => $query->where('store_id', $store->id)
                ->where('status', 'paid')
                ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()]))
            ->sum(DB::raw('quantity * unit_cost'));
        $cost = (int) (clone $orders)->sum('cost_amount') - (int) $returnedCost;
        $expenses = (int) $store->expenses()
            ->whereDate('spent_at', '>=', $from->toDateString())
            ->whereDate('spent_at', '<=', $to->toDateString())
            ->sum('amount');
        $previousRevenue = (int) (clone $previousOrders)->sum(DB::raw('total_amount - returned_amount'));
        $previousVolume = (int) (clone $previousOrders)->count();
        $previousExpenses = (int) $store->expenses()
            ->whereDate('spent_at', '>=', $previousFrom->toDateString())
            ->whereDate('spent_at', '<=', $previousTo->toDateString())
            ->sum('amount');
        $volume = (int) (clone $orders)->count();
        $grossMargin = $revenue - $cost;
        $netMargin = $grossMargin - $expenses;
        $averageBasket = $volume > 0 ? (int) round($revenue / $volume) : 0;
        $marginRate = $revenue > 0 ? $grossMargin / $revenue : 0;
        $breakEven = $marginRate > 0 ? (int) ceil($expenses / $marginRate) : null;

        $chart = $this->salesTrend(clone $orders->getQuery(), $from, $to, $period, $timezone);
        $returnedItems = SalesReturnItem::query()
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity')
            ->whereHas('salesReturn', fn ($query) => $query->where('store_id', $store->id))
            ->groupBy('sales_order_item_id');
        $soldUnits = (int) SalesOrderItem::query()
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->leftJoinSub($returnedItems, 'returned_items', fn ($join) => $join->on('returned_items.sales_order_item_id', '=', 'sales_order_items.id'))
            ->where('sales_orders.store_id', $store->id)
            ->where('sales_orders.status', 'paid')
            ->whereBetween('sales_orders.ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->sum(DB::raw('CASE WHEN sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0) > 0 THEN sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0) ELSE 0 END'));
        $channels = (clone $orders)->selectRaw('source, COUNT(*) as volume, SUM(total_amount - returned_amount) as amount')
            ->groupBy('source')->orderByDesc('amount')->get();
        $payments = (clone $orders)->selectRaw('payment_method, COUNT(*) as volume, SUM(CASE WHEN total_amount - returned_amount > trade_in_value THEN total_amount - returned_amount - trade_in_value ELSE 0 END) as amount')
            ->groupBy('payment_method')->orderByDesc('amount')->get();
        $expensesList = $store->expenses()
            ->whereDate('spent_at', '>=', $from->toDateString())
            ->whereDate('spent_at', '<=', $to->toDateString())
            ->latest('spent_at')
            ->get();
        $topProducts = $this->productPerformance($store->id, $from, $to, 'desc');
        $flopProducts = $this->productPerformance($store->id, $from, $to, 'asc');
        $lossValue = (int) StockMovement::query()
            ->whereHas('product', fn (Builder $query) => $query->where('store_id', $store->id))
            ->where('stock_movements.type', 'adjustment')
            ->where('stock_movements.quantity', '<', 0)
            ->whereBetween('stock_movements.created_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->sum(DB::raw('ABS(stock_movements.quantity) * products.purchase_price'));
        $productCount = $store->products()->count();
        $activeProductCount = $store->products()->where('is_active', true)->count();
        $physicalProducts = $store->products()->whereDoesntHave('variants')->whereDoesntHave('components');
        $physicalStockUnits = (int) (clone $physicalProducts)->sum('stock_quantity');
        $physicalStockValue = (int) (clone $physicalProducts)
            ->selectRaw('COALESCE(SUM(stock_quantity * purchase_price), 0) as value')
            ->value('value');
        $variantStock = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.store_id', $store->id)
            ->whereNull('products.deleted_at');
        $stockUnits = $physicalStockUnits + (int) (clone $variantStock)->sum('product_variants.stock_quantity');
        $stockValue = $physicalStockValue + (int) (clone $variantStock)
            ->selectRaw('COALESCE(SUM(product_variants.stock_quantity * products.purchase_price), 0) as value')
            ->value('value');
        $lowStockProductsQuery = $this->lowStockProducts($store);
        $lowStockCount = (clone $lowStockProductsQuery)->count();
        $lowStockProducts = (clone $lowStockProductsQuery)
            ->orderBy('stock_quantity')
            ->limit(6)
            ->get(['id', 'name', 'sku', 'stock_quantity', 'minimum_stock']);
        $customerCount = $store->customers()->count();
        $newCustomers = $store->customers()
            ->whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->count();
        $pendingBalance = (int) $store->salesOrders()
            ->where('status', 'pending')
            ->sum(DB::raw('total_amount - paid_amount'));
        $returns = $store->salesReturns()
            ->whereBetween('processed_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as amount')
            ->first();
        $movementTotals = StockMovement::query()
            ->whereHas('product', fn (Builder $query) => $query->where('store_id', $store->id))
            ->whereBetween('stock_movements.created_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'entry' OR (type = 'adjustment' AND quantity > 0) THEN quantity ELSE 0 END), 0) as incoming")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'exit' THEN quantity WHEN type = 'adjustment' AND quantity < 0 THEN ABS(quantity) ELSE 0 END), 0) as outgoing")
            ->first();
        $revenueChange = $this->percentageChange($revenue, $previousRevenue);
        $salesChange = $this->percentageChange($volume, $previousVolume);
        $expensesChange = $this->percentageChange($expenses, $previousExpenses);
        $canDeleteImmediately = $roles->isOwner($request->user(), $store);

        return view('analytics.index', compact(
            'store',
            'period',
            'from',
            'to',
            'previousFrom',
            'previousTo',
            'revenue',
            'grossMargin',
            'netMargin',
            'averageBasket',
            'volume',
            'expenses',
            'breakEven',
            'chart',
            'channels',
            'payments',
            'expensesList',
            'topProducts',
            'flopProducts',
            'lossValue',
            'soldUnits',
            'productCount',
            'activeProductCount',
            'stockUnits',
            'stockValue',
            'lowStockCount',
            'lowStockProducts',
            'customerCount',
            'newCustomers',
            'pendingBalance',
            'returns',
            'movementTotals',
            'revenueChange',
            'salesChange',
            'expensesChange',
            'previousExpenses',
            'marginRate',
            'canDeleteImmediately',
        ));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'max:100'],
            'spent_at' => ['required', 'date'],
        ]);
        $store->expenses()->create($validated);

        return back()->with('status', 'Dépense enregistrée.');
    }

    public function destroyExpense(Request $request, StoreRoleAccess $roles, Expense $expense): RedirectResponse
    {
        $store = $request->user()->currentStore();
        abort_unless($expense->store_id === $store->id, 404);

        if (! $roles->isOwner($request->user(), $store)) {
            $pendingRequest = $store->actionRequests()
                ->where('action', 'delete')
                ->where('subject_type', 'expense')
                ->where('subject_id', $expense->id)
                ->where('status', 'pending')
                ->exists();

            if ($pendingRequest) {
                return back()->with('status', 'Une demande de suppression de cette dépense est déjà en attente.');
            }

            $store->actionRequests()->create([
                'requested_by' => $request->user()->id,
                'action' => 'delete',
                'subject_type' => 'expense',
                'subject_id' => $expense->id,
                'subject_label' => $expense->label,
            ]);

            return back()->with('status', 'Demande de suppression envoyée au propriétaire de la boutique.');
        }

        $expense->delete();

        return back()->with('status', 'Dépense supprimée.');
    }

    /**
     * @return array{points: array<int, array{label: string, title: string, amount: int, sales: int, height: int}>, total: int, max: int}
     */
    private function salesTrend(Builder $orders, Carbon $from, Carbon $to, string $period, string $timezone): array
    {
        $bucketExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d %H:00:00', ordered_at)",
            'mysql', 'mariadb' => "DATE_FORMAT(ordered_at, '%Y-%m-%d %H:00:00')",
            'pgsql' => "to_char(date_trunc('hour', ordered_at), 'YYYY-MM-DD HH24:00:00')",
            default => throw new \RuntimeException('Le moteur de base de données ne prend pas en charge les statistiques horaires.'),
        };
        $hourlySales = $orders
            ->selectRaw("{$bucketExpression} as bucket, COUNT(*) as sales, SUM(total_amount - returned_amount) as amount")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();
        $bucketValues = [];

        foreach ($hourlySales as $hourlySale) {
            $localHour = Carbon::parse($hourlySale->bucket, 'UTC')->setTimezone($timezone);
            $key = match ($period) {
                'day' => $localHour->format('Y-m-d H'),
                'year' => $localHour->format('Y-m'),
                default => $localHour->toDateString(),
            };
            $bucketValues[$key]['amount'] = ($bucketValues[$key]['amount'] ?? 0) + (int) $hourlySale->amount;
            $bucketValues[$key]['sales'] = ($bucketValues[$key]['sales'] ?? 0) + (int) $hourlySale->sales;
        }

        $periods = [];

        if ($period === 'day') {
            for ($hour = 0; $hour < 24; $hour++) {
                $point = $from->copy()->startOfDay()->addHours($hour);
                $key = $point->format('Y-m-d H');
                $periods[] = [
                    'key' => $key,
                    'title' => $point->format('H:i'),
                    'label' => $hour % 4 === 0 ? $point->format('H\h') : '',
                ];
            }
        } elseif ($period === 'year') {
            for ($month = 1; $month <= $to->month; $month++) {
                $point = $from->copy()->startOfYear()->month($month);
                $periods[] = [
                    'key' => $point->format('Y-m'),
                    'title' => $point->format('m/Y'),
                    'label' => $point->format('m'),
                ];
            }
        } else {
            $point = $from->copy()->startOfDay();
            $lastDay = $to->copy()->startOfDay();

            while ($point <= $lastDay) {
                $key = $point->toDateString();
                $periods[] = [
                    'key' => $key,
                    'title' => $point->format('d/m'),
                    'label' => $period === 'week' || (int) $point->format('d') % 5 === 1
                        ? $point->format('d/m')
                        : '',
                ];
                $point->addDay();
            }
        }

        $max = max(0, ...array_map(fn (array $bucket): int => (int) ($bucketValues[$bucket['key']]['amount'] ?? 0), $periods));
        $points = array_map(function (array $bucket) use ($bucketValues, $max): array {
            $amount = (int) ($bucketValues[$bucket['key']]['amount'] ?? 0);

            return [
                'label' => $bucket['label'],
                'title' => $bucket['title'],
                'amount' => $amount,
                'sales' => (int) ($bucketValues[$bucket['key']]['sales'] ?? 0),
                'height' => $max > 0 && $amount > 0 ? max(4, (int) round(($amount / $max) * 100)) : 0,
            ];
        }, $periods);

        return [
            'points' => $points,
            'total' => array_sum(array_column($points, 'amount')),
            'max' => $max,
        ];
    }

    private function lowStockProducts(Store $store): HasMany
    {
        return $store->products()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($store): void {
                $query->where(function (Builder $query): void {
                    $query->whereDoesntHave('components')
                        ->whereDoesntHave('variants')
                        ->whereColumn('stock_quantity', '<=', 'minimum_stock');
                })->orWhere(function (Builder $query): void {
                    $query->whereDoesntHave('components')
                        ->whereHas('variants')
                        ->whereRaw('(SELECT COALESCE(SUM(product_variants.stock_quantity), 0) FROM product_variants WHERE product_variants.product_id = products.id) <= products.minimum_stock');
                })->orWhereExists(function ($query) use ($store): void {
                    $query->selectRaw('1')
                        ->from('product_components')
                        ->join('products as component_products', 'component_products.id', '=', 'product_components.component_product_id')
                        ->whereColumn('product_components.bundle_product_id', 'products.id')
                        ->where('products.product_type', 'bundle')
                        ->where('component_products.store_id', $store->id)
                        ->whereRaw('component_products.stock_quantity < (products.minimum_stock + 1) * product_components.quantity');
                });
            });
    }

    private function percentageChange(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function productPerformance(int $storeId, Carbon $from, Carbon $to, string $direction)
    {
        $returnedItems = SalesReturnItem::query()
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity')
            ->selectRaw('SUM(line_total) as returned_amount')
            ->whereHas('salesReturn', fn ($query) => $query->where('store_id', $storeId))
            ->groupBy('sales_order_item_id');
        $remainingUnits = '(sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0))';
        $remainingRevenue = '(sales_order_items.line_total - COALESCE(returned_items.returned_amount, 0))';

        return SalesOrderItem::query()
            ->selectRaw("products.name, products.sku, SUM({$remainingUnits}) as units, SUM({$remainingRevenue}) as revenue, SUM({$remainingRevenue} - ({$remainingUnits} * sales_order_items.unit_cost)) as margin")
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->leftJoinSub($returnedItems, 'returned_items', fn ($join) => $join->on('returned_items.sales_order_item_id', '=', 'sales_order_items.id'))
            ->where('sales_orders.store_id', $storeId)->where('sales_orders.status', 'paid')
            ->whereBetween('sales_orders.ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('units', $direction)->limit(5)->get();
    }
}
