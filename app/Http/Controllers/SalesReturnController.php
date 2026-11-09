<?php

namespace App\Http\Controllers;

use App\Models\CustomerCredit;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturnItem;
use App\Models\Store;
use App\Services\CashClosingSchedule;
use App\Services\ProductStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesReturnController extends Controller
{
    public function store(
        Request $request,
        SalesOrder $salesOrder,
        ProductStockService $productStockService,
        CashClosingSchedule $cashClosingSchedule,
    ): RedirectResponse {
        $store = $request->user()->currentStore();
        abort_unless($salesOrder->store_id === $store->id, 404);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sales_order_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('sales_order_items', 'id')->where('sales_order_id', $salesOrder->id),
            ],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
        ]);
        $validated['items'] = collect($validated['items'])
            ->filter(fn (array $line): bool => isset($line['quantity']))
            ->values()
            ->all();
        if ($validated['items'] === []) {
            throw ValidationException::withMessages([
                'items' => 'Sélectionnez au moins un article et une quantité à retourner.',
            ]);
        }

        DB::transaction(function () use ($request, $store, $salesOrder, $validated, $productStockService, $cashClosingSchedule): void {
            $store = Store::query()->lockForUpdate()->findOrFail($store->id);
            $cashClosingSchedule->assertCanRecord($store);
            $order = SalesOrder::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($salesOrder->id);

            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'items' => 'Une commande annulée ne peut pas faire l’objet d’un retour.',
                ]);
            }

            $order->load('items.product');
            $itemIds = collect($validated['items'])->pluck('sales_order_item_id');
            $orderItems = $order->items()->with('product')->whereIn('id', $itemIds)->lockForUpdate()->get()->keyBy('id');
            $componentSnapshots = DB::table('sales_order_item_components')
                ->whereIn('sales_order_item_id', $itemIds)
                ->get(['sales_order_item_id', 'product_id', 'quantity_per_bundle'])
                ->groupBy('sales_order_item_id')
                ->map(fn ($components): array => $components
                    ->map(fn (object $component): array => [
                        'product_id' => (int) $component->product_id,
                        'quantity_per_bundle' => (int) $component->quantity_per_bundle,
                    ])
                    ->all());
            $returnedItems = SalesReturnItem::query()
                ->whereHas('salesReturn', fn ($query) => $query->where('sales_order_id', $order->id))
                ->select('sales_order_item_id')
                ->selectRaw('SUM(quantity) as returned_quantity')
                ->selectRaw('SUM(line_total) as returned_amount')
                ->groupBy('sales_order_item_id')
                ->get()
                ->keyBy('sales_order_item_id');

            $returnLines = [];
            $returnedAmount = 0;
            $quantitiesForThisReturn = [];
            foreach ($validated['items'] as $index => $line) {
                $orderItem = $orderItems->get($line['sales_order_item_id']);
                if (! $orderItem instanceof SalesOrderItem) {
                    throw ValidationException::withMessages([
                        "items.{$index}.sales_order_item_id" => 'Cet article ne fait pas partie de cette commande.',
                    ]);
                }

                $previousReturns = $returnedItems->get($orderItem->id);
                $alreadyReturned = (int) ($previousReturns?->returned_quantity ?? 0);
                $remainingQuantity = $orderItem->quantity - $alreadyReturned;
                if ($line['quantity'] > $remainingQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "La quantité retournable pour {$orderItem->product->name} est de {$remainingQuantity}.",
                    ]);
                }

                $cumulativeReturnedQuantity = $alreadyReturned + $line['quantity'];
                $cumulativeReturnedAmount = $cumulativeReturnedQuantity === $orderItem->quantity
                    ? $orderItem->line_total
                    : (int) floor($orderItem->line_total * $cumulativeReturnedQuantity / $orderItem->quantity);
                $lineTotal = $cumulativeReturnedAmount - (int) ($previousReturns?->returned_amount ?? 0);
                $returnedAmount += $lineTotal;
                $quantitiesForThisReturn[$orderItem->id] = $line['quantity'];
                $returnLines[] = [
                    'sales_order_item_id' => $orderItem->id,
                    'product_name' => $orderItem->product->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $orderItem->unit_price,
                    'unit_cost' => $orderItem->unit_cost,
                    'line_total' => $lineTotal,
                ];
            }

            $debtReduction = min($returnedAmount, $order->outstandingAmount());
            $excess = $returnedAmount - $debtReduction;
            $isCreditPurchase = in_array($order->payment_method, ['credit', 'store_credit'], true);
            $cashRefund = $isCreditPurchase ? 0 : $excess;
            $creditIssued = $isCreditPurchase ? $excess : 0;

            if ($creditIssued > 0 && (! $order->customer_id || ! $store->customers()->whereKey($order->customer_id)->exists())) {
                throw ValidationException::withMessages([
                    'items' => 'Un avoir ne peut être émis sans client enregistré sur la commande.',
                ]);
            }

            if ($cashRefund > max(0, $order->paid_amount - $order->returns()->sum('cash_refund_amount'))) {
                throw ValidationException::withMessages([
                    'items' => 'Le remboursement dépasserait le montant encaissé sur cette commande.',
                ]);
            }

            $salesReturn = $store->salesReturns()->create([
                'sales_order_id' => $order->id,
                'processed_by' => $request->user()->id,
                'reference' => 'RET-'.now()->format('Ymd').'-'.Str::upper((string) Str::uuid()),
                'reason' => $validated['reason'],
                'total_amount' => $returnedAmount,
                'debt_reduction_amount' => $debtReduction,
                'cash_refund_amount' => $cashRefund,
                'credit_issued_amount' => $creditIssued,
                'processed_at' => now(),
            ]);
            $salesReturn->items()->createMany($returnLines);

            foreach ($orderItems as $orderItem) {
                $quantity = $quantitiesForThisReturn[$orderItem->id] ?? 0;
                if ($quantity === 0) {
                    continue;
                }

                $productStockService->restoreFromSale(
                    $store,
                    (int) $orderItem->product_id,
                    $quantity,
                    (int) $request->user()->id,
                    'Retour '.$salesReturn->reference,
                    $componentSnapshots->get($orderItem->id, []),
                );
            }

            $order->increment('returned_amount', $returnedAmount);
            if ($creditIssued > 0) {
                CustomerCredit::query()->create([
                    'store_id' => $store->id,
                    'customer_id' => $order->customer_id,
                    'sales_return_id' => $salesReturn->id,
                    'reference' => 'AV-'.$salesReturn->reference,
                    'amount' => $creditIssued,
                    'remaining_amount' => $creditIssued,
                    'issued_at' => now(),
                    'note' => 'Avoir émis après retour '.$salesReturn->reference,
                ]);
            }

            $allItemsReturned = $order->items->every(function (SalesOrderItem $orderItem) use ($returnedItems, $quantitiesForThisReturn): bool {
                $alreadyReturned = (int) ($returnedItems->get($orderItem->id)?->returned_quantity ?? 0);
                $returnedNow = $quantitiesForThisReturn[$orderItem->id] ?? 0;

                return $alreadyReturned + $returnedNow >= $orderItem->quantity;
            });
            if ($order->status === 'pending' && $order->paid_amount === 0 && $allItemsReturned) {
                $order->update(['status' => 'cancelled']);
            } elseif ($order->status === 'pending' && $order->outstandingAmount() === 0) {
                $order->update(['status' => 'paid']);
            }
        });

        return back()->with('status', 'Retour enregistré. Le stock, la dette et le remboursement ont été mis à jour.');
    }
}
