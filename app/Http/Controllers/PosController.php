<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturnItem;
use App\Models\Store;
use App\Models\SystemSetting;
use App\Services\ProductStockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $store = $this->boutique($request);
        abort_if($store->status === 'suspended', 403, 'Cette boutique est suspendue.');
        $products = $store->products()->with('components')->where('is_active', true)->orderBy('name')->get();
        $customers = $store->customers()
            ->withSum(['credits as credit_balance' => fn ($query) => $query->where('store_id', $store->id)], 'remaining_amount')
            ->orderBy('name')
            ->get();
        $orders = $store->salesOrders()->with('items.product')->latest('ordered_at')->paginate(15)->withQueryString();

        return view('pos.index', compact('store', 'products', 'customers', 'orders'));
    }

    public function store(
        Request $request,
        ProductStockService $productStockService,
    ): RedirectResponse {
        $store = $this->boutique($request);
        $request->merge([
            'payment_method' => $request->input('payment_method', 'cash'),
            'transaction_type' => $request->input('transaction_type', 'sale'),
        ]);
        $validated = $request->validate([
            'source' => ['required', Rule::in(['pos', 'ecommerce', 'social'])],
            'transaction_type' => ['required', Rule::in(['sale', 'trade'])],
            'trade_in_name' => ['required_if:transaction_type,trade', 'nullable', 'string', 'max:255'],
            'trade_in_barcode' => ['nullable', 'string', 'max:100'],
            'trade_in_value' => ['required_if:transaction_type,trade', 'nullable', 'integer', 'min:1'],
            'trade_in_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'customer_id' => ['nullable', 'integer', 'required_if:payment_method,credit,store_credit', Rule::exists('customers', 'id')->where('store_id', $store->id)],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'payment_status' => ['required', Rule::in(['pending', 'paid'])],
            'payment_method' => ['required', Rule::in(array_merge($store->payment_methods ?: ['cash', 'mobile_money', 'card'], ['credit', 'store_credit']))],
            'due_at' => ['nullable', 'date', 'required_if:payment_method,credit'],
            'delivery_person' => ['nullable', 'string', 'max:255'],
            'delivery_zone' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['nullable', Rule::in(['none', 'fixed', 'percentage'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('store_id', $store->id)],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0'],
            'items.*.discount_type' => ['nullable', Rule::in(['none', 'fixed', 'percentage'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $store, $validated, $productStockService): void {
            $store = Store::query()->with('subscriptionPlan')->lockForUpdate()->findOrFail($store->id);
            $isTradeOrder = $validated['transaction_type'] === 'trade';
            $tradeInValue = $isTradeOrder ? (int) $validated['trade_in_value'] : 0;
            $subtotal = 0;
            $cost = 0;
            $lines = [];
            $credits = collect();
            $productStockService->lockForSale(
                $store,
                collect($validated['items'])->pluck('product_id')->map(fn ($id): int => (int) $id)->all(),
            );

            foreach ($validated['items'] as $index => $line) {
                $stock = $productStockService->consumeForSale(
                    $store,
                    (int) $line['product_id'],
                    (int) $line['quantity'],
                    (int) $request->user()->id,
                    $isTradeOrder
                        ? 'Troc en caisse'
                        : 'Vente '.($validated['source'] === 'pos' ? 'en caisse' : 'en ligne'),
                );
                $product = $stock['product'];
                if ($product->is_trade_item !== $isTradeOrder) {
                    throw ValidationException::withMessages([
                        'items' => $isTradeOrder
                            ? 'Une commande de troc ne peut contenir que des articles inscrits au troc.'
                            : 'Une vente simple ne peut pas contenir un article réservé au troc.',
                    ]);
                }
                $originalUnitPrice = isset($line['unit_price'])
                    ? (int) $line['unit_price']
                    : (int) $product->unit_price;
                $lineDiscountType = $line['discount_type'] ?? 'none';
                $lineDiscountValue = $lineDiscountType === 'none'
                    ? 0
                    : (float) ($line['discount_value'] ?? 0);
                $lineDiscountAmount = $this->calculateDiscountAmount(
                    $originalUnitPrice,
                    $lineDiscountType,
                    $lineDiscountValue,
                    "items.{$index}.discount_value",
                );
                $unitPrice = $originalUnitPrice - $lineDiscountAmount;
                $lineSubtotal = $unitPrice * $line['quantity'];
                $subtotal += $lineSubtotal;
                $cost += $stock['unit_cost'] * $line['quantity'];
                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'original_unit_price' => $originalUnitPrice,
                    'unit_price' => $unitPrice,
                    'discount_type' => $lineDiscountType,
                    'discount_value' => $lineDiscountValue,
                    'discount_amount' => $lineDiscountAmount,
                    'unit_cost' => $stock['unit_cost'],
                    'line_subtotal' => $lineSubtotal,
                    'component_snapshot' => $stock['components'],
                ];
            }

            $discountType = $validated['discount_type'] ?? 'none';
            $discountValue = $discountType === 'none' ? 0 : (float) ($validated['discount_value'] ?? 0);
            $discountAmount = $this->calculateDiscountAmount($subtotal, $discountType, $discountValue, 'discount_value');
            $total = $subtotal - $discountAmount;
            if ($tradeInValue > $total) {
                throw ValidationException::withMessages([
                    'trade_in_value' => 'La valeur de l’article reçu ne peut pas dépasser le total de la commande.',
                ]);
            }
            $amountDue = $total - $tradeInValue;
            $discountAllocations = $this->allocateOrderDiscount($lines, $discountAmount, $subtotal);

            foreach ($lines as $index => &$line) {
                $line['line_total'] = $line['line_subtotal'] - $discountAllocations[$index];
                unset($line['line_subtotal']);
            }
            unset($line);

            $customer = isset($validated['customer_id'])
                ? $store->customers()->findOrFail($validated['customer_id'])
                : null;

            if ($validated['payment_method'] === 'store_credit') {
                $credits = $customer->credits()
                    ->where('store_id', $store->id)
                    ->where('remaining_amount', '>', 0)
                    ->orderBy('issued_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                if ($credits->sum('remaining_amount') < $amountDue) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Le solde des avoirs client ne couvre pas le total de cette commande.',
                    ]);
                }
            }

            $isStoreCreditPayment = $validated['payment_method'] === 'store_credit';
            $isPaid = $amountDue === 0 || $isStoreCreditPayment || (
                $validated['payment_method'] !== 'credit'
                && $validated['payment_status'] === 'paid'
            );
            if (
                $isTradeOrder
                && $store->subscriptionPlan?->product_limit !== null
                && $store->activeProductCount() >= $store->subscriptionPlan->product_limit
            ) {
                throw ValidationException::withMessages([
                    'trade_in_name' => 'La limite de produits actifs de votre forfait est atteinte. Libérez une place avant de réceptionner cet article.',
                ]);
            }
            $order = $store->salesOrders()->create([
                'reference' => 'CMD-'.now()->format('YmdHis').'-'.random_int(100, 999),
                'source' => $validated['source'],
                'transaction_type' => $validated['transaction_type'],
                'trade_in_name' => $isTradeOrder ? $validated['trade_in_name'] : null,
                'trade_in_barcode' => $isTradeOrder ? ($validated['trade_in_barcode'] ?? null) : null,
                'trade_in_value' => $tradeInValue,
                'customer_name' => $validated['customer_name'] ?? $customer?->name,
                'status' => $isPaid ? 'paid' : 'pending',
                'customer_id' => $validated['customer_id'] ?? null,
                'payment_method' => $validated['payment_method'],
                'fulfillment_status' => $isPaid ? 'preparing' : 'pending',
                'delivery_person' => $validated['delivery_person'] ?? null,
                'delivery_zone' => $validated['delivery_zone'] ?? null,
                'delivery_address' => $validated['delivery_address'] ?? null,
                'subtotal_amount' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'total_amount' => $total,
                'cost_amount' => $cost,
                'paid_amount' => $tradeInValue + ($isPaid ? $amountDue : 0),
                'paid_at' => $isPaid ? now() : null,
                'due_at' => $validated['due_at'] ?? null,
                'ordered_at' => now(),
            ]);
            foreach ($lines as $line) {
                $componentSnapshot = $line['component_snapshot'];
                unset($line['component_snapshot']);
                $orderItem = $order->items()->create($line);

                if ($componentSnapshot !== []) {
                    $timestamp = now();
                    DB::table('sales_order_item_components')->insert(array_map(
                        fn (array $component): array => [
                            'sales_order_item_id' => $orderItem->id,
                            'product_id' => $component['product_id'],
                            'quantity_per_bundle' => $component['quantity_per_bundle'],
                            'unit_cost' => $component['unit_cost'],
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        $componentSnapshot,
                    ));
                }
            }

            if ($isTradeOrder) {
                do {
                    $tradeInSku = 'TROC-'.Str::upper(Str::random(12));
                } while ($store->products()->where('sku', $tradeInSku)->exists());

                $imagePath = $request->hasFile('trade_in_image')
                    ? $request->file('trade_in_image')->store('products', 'public')
                    : null;
                $tradeInProduct = $store->products()->create([
                    'name' => $validated['trade_in_name'],
                    'sku' => $tradeInSku,
                    'barcode' => $validated['trade_in_barcode'] ?? null,
                    'image_path' => $imagePath,
                    'category' => 'Article de troc',
                    'product_type' => 'standard',
                    'unit' => 'unité',
                    'stock_quantity' => 1,
                    'minimum_stock' => 0,
                    'purchase_price' => $tradeInValue,
                    'unit_price' => $tradeInValue,
                    'is_trade_item' => true,
                    'is_active' => true,
                ]);
                $tradeInProduct->movements()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'entry',
                    'quantity' => 1,
                    'stock_after' => 1,
                    'reason' => 'Article reçu en troc pour '.$order->reference,
                ]);
                $order->update(['trade_in_product_id' => $tradeInProduct->id]);
            }

            if ($isStoreCreditPayment) {
                $remainingAmount = $amountDue;
                foreach ($credits as $credit) {
                    if ($remainingAmount === 0) {
                        break;
                    }

                    $amount = min($remainingAmount, $credit->remaining_amount);
                    $credit->decrement('remaining_amount', $amount);
                    $order->creditRedemptions()->create([
                        'customer_credit_id' => $credit->id,
                        'amount' => $amount,
                    ]);
                    $remainingAmount -= $amount;
                }
            }
        });

        return redirect()->route('pos.index')->with(
            'status',
            $validated['transaction_type'] === 'trade'
                ? 'Troc enregistré, solde à payer calculé et article reçu ajouté au stock.'
                : 'Commande enregistrée et stock mis à jour.',
        );
    }

    public function show(Request $request, SalesOrder $salesOrder): View
    {
        abort_unless($salesOrder->store_id === $this->boutique($request)->id, 404);
        $salesOrder->load(['store', 'items.product', 'returns.items', 'returns.customerCredit', 'returns.processor', 'creditRedemptions.customerCredit']);
        $returnedItems = SalesReturnItem::query()
            ->whereHas('salesReturn', fn ($query) => $query->where('sales_order_id', $salesOrder->id))
            ->select('sales_order_item_id')
            ->selectRaw('SUM(quantity) as returned_quantity')
            ->selectRaw('SUM(line_total) as returned_amount')
            ->groupBy('sales_order_item_id')
            ->get()
            ->keyBy('sales_order_item_id');
        $returnableItems = $salesOrder->items
            ->map(fn (SalesOrderItem $item): array => [
                'item' => $item,
                'remaining_quantity' => max(0, $item->quantity - (int) ($returnedItems->get($item->id)?->returned_quantity ?? 0)),
                'remaining_amount' => max(0, $item->line_total - (int) ($returnedItems->get($item->id)?->returned_amount ?? 0)),
            ])
            ->filter(fn (array $line): bool => $line['remaining_quantity'] > 0)
            ->values();
        $balanceDue = $salesOrder->outstandingAmount();
        $netTotal = max(0, $salesOrder->total_amount - $salesOrder->returned_amount);
        $paymentProgress = $netTotal > 0
            ? min(100, (int) round(($netTotal - $balanceDue) / $netTotal * 100))
            : ($salesOrder->status === 'paid' ? 100 : 0);
        $paymentSummary = [
            'label' => match (true) {
                $salesOrder->status === 'cancelled' => 'Commande annulée',
                $salesOrder->status === 'paid' => 'Paiement complet',
                $salesOrder->paid_amount > 0 => 'Partiellement payée',
                default => 'En attente de paiement',
            },
            'paid_amount' => min($salesOrder->paid_amount, $netTotal),
            'trade_in_value' => min($salesOrder->trade_in_value, $netTotal),
            'cash_paid_amount' => max(0, min($salesOrder->paid_amount, $netTotal) - min($salesOrder->trade_in_value, $netTotal)),
            'balance_due' => $balanceDue,
            'progress' => $paymentProgress,
        ];
        $canManageCustomerCredit = $salesOrder->payment_method === 'credit'
            && $salesOrder->customer_id !== null
            && $salesOrder->store->hasModuleAccess('crm');

        return view('pos.show', compact(
            'salesOrder',
            'returnableItems',
            'paymentSummary',
            'canManageCustomerCredit',
        ) + ['order' => $salesOrder]);
    }

    public function downloadPdf(Request $request, SalesOrder $salesOrder): Response
    {
        abort_unless($salesOrder->store_id === $this->boutique($request)->id, 404);
        $salesOrder->load(['store', 'items.product']);

        $logoPath = $salesOrder->store->logo_path;
        if (! $logoPath || ! Storage::disk('public')->exists($logoPath)) {
            $logoPath = SystemSetting::query()->value('logo_path');
        }

        $logoPath = $logoPath && Storage::disk('public')->exists($logoPath)
            ? Storage::disk('public')->path($logoPath)
            : null;

        return Pdf::loadView('pos.pdf', [
            'order' => $salesOrder,
            'logoPath' => $logoPath,
        ])
            ->setPaper('a4')
            ->download(Str::slug($salesOrder->reference).'-bordereau.pdf');
    }

    public function updateStatus(
        Request $request,
        SalesOrder $salesOrder,
        ProductStockService $productStockService,
    ): RedirectResponse {
        $store = $this->boutique($request);
        abort_unless($salesOrder->store_id === $store->id, 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'paid', 'cancelled'])],
            'fulfillment_status' => ['required', Rule::in(['pending', 'preparing', 'ready', 'picked_up', 'in_transit', 'delivered', 'failed', 'returned'])],
            'delivery_person' => ['nullable', 'string', 'max:255'],
            'delivery_zone' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
        ]);
        DB::transaction(function () use ($request, $salesOrder, $validated, $productStockService): void {
            $store = Store::query()->lockForUpdate()->findOrFail($salesOrder->store_id);
            $order = SalesOrder::query()->where('store_id', $store->id)->lockForUpdate()->findOrFail($salesOrder->id);

            if ($order->status === 'paid' && $validated['status'] !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Une commande encaissée ne peut pas être remise en attente ou annulée depuis ce suivi.',
                ]);
            }

            if ($validated['status'] === 'cancelled' && $order->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'status' => 'Une commande ayant déjà reçu un règlement ne peut pas être annulée depuis ce suivi.',
                ]);
            }

            if ($order->status === 'cancelled' && $validated['status'] !== 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Une commande annulée ne peut pas être réactivée.',
                ]);
            }

            if ($validated['status'] === 'paid' && $order->payment_method === 'credit' && $order->status !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Les règlements d’une vente à crédit doivent être enregistrés depuis la fiche client.',
                ]);
            }

            if ($validated['status'] === 'cancelled' && $order->status !== 'cancelled') {
                $order->load('items');
                $returnedQuantities = SalesReturnItem::query()
                    ->whereHas('salesReturn', fn ($query) => $query->where('sales_order_id', $order->id))
                    ->select('sales_order_item_id')
                    ->selectRaw('SUM(quantity) as returned_quantity')
                    ->groupBy('sales_order_item_id')
                    ->pluck('returned_quantity', 'sales_order_item_id');
                $componentSnapshots = DB::table('sales_order_item_components')
                    ->whereIn('sales_order_item_id', $order->items->pluck('id'))
                    ->get(['sales_order_item_id', 'product_id', 'quantity_per_bundle'])
                    ->groupBy('sales_order_item_id')
                    ->map(fn ($components): array => $components
                        ->map(fn (object $component): array => [
                            'product_id' => (int) $component->product_id,
                            'quantity_per_bundle' => (int) $component->quantity_per_bundle,
                        ])
                        ->all());
                $store = Store::query()->findOrFail($order->store_id);

                foreach ($order->items as $item) {
                    $quantity = max(0, $item->quantity - (int) ($returnedQuantities[$item->id] ?? 0));
                    if ($quantity === 0) {
                        continue;
                    }

                    $productStockService->restoreFromSale(
                        $store,
                        (int) $item->product_id,
                        $quantity,
                        (int) $request->user()->id,
                        'Annulation commande '.$order->reference,
                        $componentSnapshots->get($item->id, []),
                    );
                }
            }

            $order->update($validated + [
                'paid_amount' => $validated['status'] === 'paid' && $order->status !== 'paid'
                    ? max(0, $order->total_amount - $order->returned_amount)
                    : $order->paid_amount,
                'paid_at' => $validated['status'] === 'paid' ? ($order->paid_at ?? now()) : null,
            ]);
        });

        return back()->with('status', 'Commande et livraison mises à jour.');
    }

    private function boutique(Request $request)
    {
        return $request->user()->currentStore();
    }

    private function calculateDiscountAmount(int $baseAmount, string $discountType, float|int $discountValue, string $errorKey): int
    {
        if ($discountType === 'none') {
            return 0;
        }

        if ($discountType === 'percentage') {
            if ($discountValue > 100) {
                throw ValidationException::withMessages([
                    $errorKey => 'Une réduction en pourcentage ne peut pas dépasser 100 %.',
                ]);
            }

            return (int) round($baseAmount * $discountValue / 100, 0, PHP_ROUND_HALF_UP);
        }

        if ($discountValue !== floor($discountValue)) {
            throw ValidationException::withMessages([
                $errorKey => 'Une réduction en montant doit être un nombre entier de F CFA.',
            ]);
        }

        if ($discountValue > $baseAmount) {
            throw ValidationException::withMessages([
                $errorKey => 'La réduction ne peut pas dépasser le montant concerné.',
            ]);
        }

        return (int) $discountValue;
    }

    /**
     * @param  array<int, array{line_subtotal: int}>  $lines
     * @return array<int, int>
     */
    private function allocateOrderDiscount(array $lines, int $discountAmount, int $subtotal): array
    {
        $allocations = array_fill(0, count($lines), 0);
        if ($discountAmount === 0 || $subtotal === 0) {
            return $allocations;
        }

        $remainders = [];
        $allocatedAmount = 0;
        foreach ($lines as $index => $line) {
            $share = $discountAmount * ($line['line_subtotal'] / $subtotal);
            $allocations[$index] = (int) floor($share);
            $remainders[$index] = $share - $allocations[$index];
            $allocatedAmount += $allocations[$index];
        }

        arsort($remainders, SORT_NUMERIC);
        foreach (array_keys($remainders) as $index) {
            if ($allocatedAmount >= $discountAmount) {
                break;
            }

            $allocations[$index]++;
            $allocatedAmount++;
        }

        return $allocations;
    }
}
