<?php

namespace App\Http\Controllers;

use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\SalesOrderItem;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Models\Store;
use App\Services\AnalyticsPeriod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnalyticsReportController extends Controller
{
    private const REPORTS = [
        'sales' => ['title' => 'Rapport des ventes', 'description' => 'Commandes, chiffre d’affaires net et règlements enregistrés.'],
        'trade' => ['title' => 'Rapport du troc', 'description' => 'Échanges enregistrés, valeur des articles reçus et solde restant à régler.'],
        'stock' => ['title' => 'Rapport du stock', 'description' => 'Disponibilités, valeur estimée, alertes et mouvements de stock.'],
        'customers' => ['title' => 'Rapport des clients', 'description' => 'Activité d’achat, fréquence et chiffre d’affaires par client.'],
        'expenses' => ['title' => 'Rapport des dépenses', 'description' => 'Détail des dépenses et répartition par catégorie.'],
        'profit' => ['title' => 'Rapport de rentabilité', 'description' => 'Chiffre d’affaires, coûts, dépenses et marge estimée.'],
        'payments' => ['title' => 'Rapport des paiements', 'description' => 'Ventes par mode de paiement, remboursements et règlements de crédit.'],
        'returns' => ['title' => 'Rapport des retours', 'description' => 'Retours produits, remboursements, réductions de dette et avoirs émis.'],
        'products' => ['title' => 'Rapport des produits', 'description' => 'Classement des références par unités vendues et contribution à la marge.'],
    ];

    public function show(Request $request, string $report, AnalyticsPeriod $analyticsPeriod): View
    {
        abort_unless(isset(self::REPORTS[$report]), 404);

        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['day', 'week', 'month', 'year', 'custom'])],
            'from' => ['nullable', 'required_if:period,custom', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'from.required_if' => 'La date de début est obligatoire pour une période personnalisée.',
            'to.required_if' => 'La date de fin est obligatoire pour une période personnalisée.',
        ]);
        $store = $request->user()->currentStore();
        $period = $validated['period'] ?? 'month';
        $isCustom = isset($validated['from'], $validated['to']);
        [$from, $to] = $analyticsPeriod->resolve(
            $store,
            $period === 'custom' ? 'month' : $period,
            $validated['from'] ?? null,
            $validated['to'] ?? null,
        );
        $data = match ($report) {
            'sales' => $this->sales($store, $from, $to),
            'trade' => $this->trades($store, $from, $to),
            'stock' => $this->stock($store, $from, $to),
            'customers' => $this->customers($store->id, $from, $to),
            'expenses' => $this->expenses($store, $from, $to),
            'profit' => $this->profit($store, $from, $to),
            'payments' => $this->payments($store, $from, $to),
            'returns' => $this->returns($store, $from, $to),
            'products' => $this->products($store->id, $from, $to),
        };

        return view("analytics.reports.{$report}", [
            'store' => $store,
            'currencyLabel' => $store->currency === 'XOF' ? 'F CFA' : $store->currency,
            'report' => $report,
            'reportTitle' => self::REPORTS[$report]['title'],
            'reportDescription' => self::REPORTS[$report]['description'],
            'period' => $isCustom ? 'custom' : $period,
            'from' => $from,
            'to' => $to,
            'customFrom' => $isCustom ? $from->toDateString() : '',
            'customTo' => $isCustom ? $to->toDateString() : '',
        ] + $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function sales(Store $store, Carbon $from, Carbon $to): array
    {
        $orderQuery = $store->salesOrders()
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()]);
        $orders = (clone $orderQuery)
            ->with(['customer', 'tradeInProduct'])
            ->withCount('items');
        $paidOrders = (clone $orderQuery)->where('status', 'paid');
        $summary = (clone $paidOrders)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as gross, COALESCE(SUM(returned_amount), 0) as returned, COALESCE(SUM(total_amount - returned_amount), 0) as net, COALESCE(SUM(paid_amount - trade_in_value), 0) as collected')
            ->first();
        $tradeSummary = (clone $paidOrders)
            ->where('transaction_type', 'trade')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(trade_in_value), 0) as received_value')
            ->first();

        return [
            'orders' => $orders->latest('ordered_at')->paginate(25)->withQueryString(),
            'salesSummary' => $summary,
            'tradeSummary' => $tradeSummary,
            'pendingCount' => (clone $orderQuery)->where('status', 'pending')->count(),
            'cancelledCount' => (clone $orderQuery)->where('status', 'cancelled')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function trades(Store $store, Carbon $from, Carbon $to): array
    {
        $orders = $store->salesOrders()
            ->where('transaction_type', 'trade')
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()]);
        $summary = (clone $orders)
            ->selectRaw(
                'COUNT(*) as count, '.
                'COALESCE(SUM(trade_in_value), 0) as received_value, '.
                'COALESCE(SUM(total_amount - returned_amount), 0) as net_order_value, '.
                'COALESCE(SUM(CASE WHEN paid_amount > trade_in_value THEN paid_amount - trade_in_value ELSE 0 END), 0) as cash_collected, '.
                'COALESCE(SUM(CASE WHEN total_amount > paid_amount + returned_amount THEN total_amount - paid_amount - returned_amount ELSE 0 END), 0) as balance_due',
            )
            ->first();

        return [
            'tradeOrders' => $orders
                ->with(['customer', 'tradeInProduct', 'items.product'])
                ->latest('ordered_at')
                ->paginate(25)
                ->withQueryString(),
            'tradeSummary' => $summary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stock(Store $store, Carbon $from, Carbon $to): array
    {
        $products = $store->products()->with(['variants', 'components', 'suppliers'])->orderBy('name')->paginate(25, ['*'], 'productsPage')->withQueryString();
        $products->getCollection()->each(function ($product): void {
            $stock = $product->variants->isNotEmpty()
                ? (int) $product->variants->sum('stock_quantity')
                : $product->availableStock();
            $isLowStock = $product->variants->isNotEmpty()
                ? $stock <= $product->minimum_stock
                : $product->isLowStock();

            $product->setAttribute('report_stock', $stock);
            $product->setAttribute('report_value', $stock * $product->purchase_price);
            $product->setAttribute('report_low_stock', $isLowStock);
        });

        $physicalProducts = $store->products()->whereDoesntHave('variants')->whereDoesntHave('components');
        $variantStock = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.store_id', $store->id)
            ->whereNull('products.deleted_at');
        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->whereHas('product', fn (Builder $query) => $query->where('store_id', $store->id))
            ->whereBetween('stock_movements.created_at', [$from->copy()->utc(), $to->copy()->utc()]);

        $lowStock = $store->products()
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

        return [
            'products' => $products,
            'stockSummary' => [
                'products' => $store->products()->count(),
                'trade_items' => $store->products()->where('is_trade_item', true)->count(),
                'units' => (int) (clone $physicalProducts)->sum('stock_quantity') + (int) (clone $variantStock)->sum('product_variants.stock_quantity'),
                'value' => (int) (clone $physicalProducts)->selectRaw('COALESCE(SUM(stock_quantity * purchase_price), 0) as value')->value('value')
                    + (int) (clone $variantStock)->selectRaw('COALESCE(SUM(product_variants.stock_quantity * products.purchase_price), 0) as value')->value('value'),
                'low_stock' => $lowStock->count(),
                'incoming' => (int) (clone $movements)->where(function (Builder $query): void {
                    $query->where('type', 'entry')->orWhere(function (Builder $query): void {
                        $query->where('type', 'adjustment')->where('quantity', '>', 0);
                    });
                })->sum('quantity'),
                'outgoing' => (int) (clone $movements)->where(function (Builder $query): void {
                    $query->where('type', 'exit')->orWhere(function (Builder $query): void {
                        $query->where('type', 'adjustment')->where('quantity', '<', 0);
                    });
                })->sum(DB::raw('ABS(quantity)')),
            ],
            'movements' => $movements->latest('created_at')->paginate(20, ['*'], 'movementsPage')->withQueryString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customers(int $storeId, Carbon $from, Carbon $to): array
    {
        $sales = DB::table('sales_orders')
            ->select('customer_id')
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(total_amount - returned_amount), 0) as net_revenue, MAX(ordered_at) as last_sale_at')
            ->where('store_id', $storeId)
            ->where('status', 'paid')
            ->whereNotNull('customer_id')
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->groupBy('customer_id');
        $customers = Customer::query()
            ->where('customers.store_id', $storeId)
            ->leftJoinSub($sales, 'period_sales', fn ($join) => $join->on('period_sales.customer_id', '=', 'customers.id'))
            ->select('customers.*')
            ->selectRaw('COALESCE(period_sales.sales_count, 0) as period_sales_count, COALESCE(period_sales.net_revenue, 0) as period_net_revenue, period_sales.last_sale_at')
            ->orderByDesc('period_net_revenue');

        return [
            'customers' => $customers->paginate(25)->withQueryString(),
            'customerSummary' => [
                'all' => Customer::query()->where('store_id', $storeId)->count(),
                'active' => DB::table('sales_orders')->where('store_id', $storeId)->where('status', 'paid')
                    ->whereNotNull('customer_id')->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
                    ->distinct()->count('customer_id'),
                'new' => Customer::query()->where('store_id', $storeId)
                    ->whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])
                    ->count(),
                'revenue' => (int) DB::table('sales_orders')->where('store_id', $storeId)->where('status', 'paid')
                    ->whereNotNull('customer_id')->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
                    ->sum(DB::raw('total_amount - returned_amount')),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function expenses(Store $store, Carbon $from, Carbon $to): array
    {
        $expenses = $store->expenses()
            ->whereDate('spent_at', '>=', $from->toDateString())
            ->whereDate('spent_at', '<=', $to->toDateString());
        $categories = (clone $expenses)
            ->selectRaw("COALESCE(NULLIF(category, ''), 'Autre') as label, COUNT(*) as count, SUM(amount) as amount")
            ->groupBy('category')
            ->orderByDesc('amount')
            ->get();

        return [
            'expenses' => $expenses->latest('spent_at')->paginate(25)->withQueryString(),
            'expenseSummary' => [
                'total' => (int) (clone $expenses)->sum('amount'),
                'count' => (int) (clone $expenses)->count(),
                'average' => (int) round((clone $expenses)->avg('amount') ?? 0),
            ],
            'expenseCategories' => $categories,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function profit(Store $store, Carbon $from, Carbon $to): array
    {
        $orders = $store->salesOrders()->where('status', 'paid')
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()]);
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
        $returns = SalesReturnItem::query()
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity, SUM(line_total) as returned_amount')
            ->whereHas('salesReturn', fn ($query) => $query->where('store_id', $store->id))
            ->groupBy('sales_order_item_id');
        $products = SalesOrderItem::query()
            ->selectRaw('products.name, products.sku, SUM(sales_order_items.line_total - COALESCE(returned_items.returned_amount, 0)) as revenue, SUM(sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0)) as units, SUM(sales_order_items.line_total - COALESCE(returned_items.returned_amount, 0) - ((sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0)) * sales_order_items.unit_cost)) as margin')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->leftJoinSub($returns, 'returned_items', fn ($join) => $join->on('returned_items.sales_order_item_id', '=', 'sales_order_items.id'))
            ->where('sales_orders.store_id', $store->id)
            ->where('sales_orders.status', 'paid')
            ->whereBetween('sales_orders.ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('margin')
            ->paginate(25)
            ->withQueryString();

        return [
            'profitSummary' => [
                'revenue' => $revenue,
                'cost' => $cost,
                'gross' => $revenue - $cost,
                'expenses' => $expenses,
                'net' => $revenue - $cost - $expenses,
                'margin_rate' => $revenue > 0 ? round((($revenue - $cost) / $revenue) * 100, 1) : 0,
                'break_even' => $revenue > 0 && $revenue > $cost ? (int) ceil($expenses / (($revenue - $cost) / $revenue)) : null,
            ],
            'productMargins' => $products,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payments(Store $store, Carbon $from, Carbon $to): array
    {
        $collections = $store->salesOrders()
            ->where('status', 'paid')
            ->whereNotIn('payment_method', ['credit', 'store_credit'])
            ->whereBetween('paid_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->selectRaw('payment_method, SUM(paid_amount - trade_in_value) as collected_amount')
            ->groupBy('payment_method')
            ->pluck('collected_amount', 'payment_method');
        $salesByMethod = $store->salesOrders()
            ->where('status', 'paid')
            ->whereBetween('ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->selectRaw('payment_method, COUNT(*) as sales_count, SUM(total_amount - returned_amount) as sales_amount, SUM(trade_in_value) as trade_in_amount, 0 as collected_amount')
            ->groupBy('payment_method')
            ->orderByDesc('sales_amount')
            ->get();
        $salesByMethod->each(function ($method) use ($collections): void {
            $method->collected_amount = (int) ($collections[$method->payment_method] ?? 0);
        });
        $creditPayments = CreditPayment::query()
            ->with(['order', 'customer'])
            ->whereHas('order', fn (Builder $query) => $query->where('store_id', $store->id))
            ->whereDate('paid_at', '>=', $from->toDateString())
            ->whereDate('paid_at', '<=', $to->toDateString())
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();
        $creditRepayments = CreditPayment::query()
            ->whereHas('order', fn (Builder $query) => $query->where('store_id', $store->id))
            ->whereDate('paid_at', '>=', $from->toDateString())
            ->whereDate('paid_at', '<=', $to->toDateString())
            ->sum('amount');

        return [
            'paymentSummary' => [
                'sales' => $salesByMethod->sum('sales_amount'),
                'trade_in' => (int) $salesByMethod->sum('trade_in_amount'),
                'collected' => $collections->sum() + $creditRepayments,
                'credit_repayments' => (int) $creditRepayments,
                'outstanding' => (int) $store->salesOrders()->whereIn('status', ['pending', 'paid'])
                    ->sum(DB::raw('CASE WHEN paid_amount < total_amount THEN CASE WHEN returned_amount < total_amount - paid_amount THEN total_amount - paid_amount - returned_amount ELSE 0 END ELSE 0 END')),
            ],
            'salesByMethod' => $salesByMethod,
            'creditPayments' => $creditPayments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function returns(Store $store, Carbon $from, Carbon $to): array
    {
        $returns = $store->salesReturns()
            ->with(['order.customer', 'processor', 'items'])
            ->whereBetween('processed_at', [$from->copy()->utc(), $to->copy()->utc()]);
        $summary = (clone $returns)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total, COALESCE(SUM(cash_refund_amount), 0) as cash, COALESCE(SUM(debt_reduction_amount), 0) as debt, COALESCE(SUM(credit_issued_amount), 0) as credit')
            ->first();

        return [
            'returns' => $returns->latest('processed_at')->paginate(25)->withQueryString(),
            'returnSummary' => $summary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function products(int $storeId, Carbon $from, Carbon $to): array
    {
        $returns = SalesReturnItem::query()
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity, SUM(line_total) as returned_amount')
            ->whereHas('salesReturn', fn ($query) => $query->where('store_id', $storeId))
            ->groupBy('sales_order_item_id');
        $products = SalesOrderItem::query()
            ->select('sales_order_items.product_id')
            ->with('product.suppliers')
            ->selectRaw('products.name, products.sku, products.category, products.is_trade_item, products.provenance, SUM(sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0)) as units, SUM(sales_order_items.line_total - COALESCE(returned_items.returned_amount, 0)) as revenue, SUM(sales_order_items.line_total - COALESCE(returned_items.returned_amount, 0) - ((sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0)) * sales_order_items.unit_cost)) as margin')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->leftJoinSub($returns, 'returned_items', fn ($join) => $join->on('returned_items.sales_order_item_id', '=', 'sales_order_items.id'))
            ->where('sales_orders.store_id', $storeId)
            ->where('sales_orders.status', 'paid')
            ->whereBetween('sales_orders.ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.category', 'products.is_trade_item', 'products.provenance')
            ->orderByDesc('revenue')
            ->paginate(25)
            ->withQueryString();
        $unitReturns = SalesReturnItem::query()
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity')
            ->whereHas('salesReturn', fn ($query) => $query->where('store_id', $storeId))
            ->groupBy('sales_order_item_id');
        $unitsSold = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->leftJoinSub($unitReturns, 'returned_items', fn ($join) => $join->on('returned_items.sales_order_item_id', '=', 'sales_order_items.id'))
            ->where('sales_orders.store_id', $storeId)
            ->where('sales_orders.status', 'paid')
            ->whereBetween('sales_orders.ordered_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->sum(DB::raw('CASE WHEN sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0) > 0 THEN sales_order_items.quantity - COALESCE(returned_items.returned_quantity, 0) ELSE 0 END'));

        return [
            'productPerformance' => $products,
            'productSummary' => [
                'units' => (int) $unitsSold,
                'references' => (int) $products->total(),
            ],
        ];
    }
}
