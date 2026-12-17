<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductStockService
{
    /**
     * Lock all sale products and their kit components in a stable order.
     *
     * @param  array<int, int>  $productIds
     */
    public function lockForSale(Store $store, array $productIds): void
    {
        $products = $store->products()
            ->whereIn('id', $productIds)
            ->get(['id', 'product_type']);
        $bundleIds = $products->where('product_type', 'bundle')->modelKeys();

        if ($bundleIds === []) {
            Product::query()
                ->where('store_id', $store->id)
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            return;
        }

        $componentIds = DB::table('product_components')
            ->whereIn('bundle_product_id', $bundleIds)
            ->orderBy('component_product_id')
            ->pluck('component_product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $idsToLock = collect($productIds)->merge($componentIds)->unique()->sort()->values()->all();

        Product::query()
            ->where('store_id', $store->id)
            ->whereIn('id', $idsToLock)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        $currentComponentIds = DB::table('product_components')
            ->whereIn('bundle_product_id', $bundleIds)
            ->orderBy('bundle_product_id')
            ->orderBy('component_product_id')
            ->lockForUpdate()
            ->pluck('component_product_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $newComponentIds = array_values(array_diff($currentComponentIds, $idsToLock));

        if ($newComponentIds !== []) {
            Product::query()
                ->where('store_id', $store->id)
                ->whereIn('id', $newComponentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
        }
    }

    /**
     * Consume a sellable product or the components of a configured kit.
     *
     * @return array{product: Product, unit_cost: int, components: array<int, array{product_id: int, quantity_per_bundle: int, unit_cost: int}>}
     */
    public function consumeForSale(Store $store, int $productId, int $quantity, int $userId, string $reason): array
    {
        $product = $store->products()
            ->with('components')
            ->lockForUpdate()
            ->findOrFail($productId);

        if (! $product->hasComponentStock()) {
            if ($product->stock_quantity < $quantity) {
                abort(422, "Stock insuffisant pour {$product->name}.");
            }

            $newStock = $product->stock_quantity - $quantity;
            $product->update(['stock_quantity' => $newStock]);
            $product->movements()->create([
                'user_id' => $userId,
                'type' => 'exit',
                'quantity' => $quantity,
                'stock_after' => $newStock,
                'reason' => $reason,
            ]);

            return [
                'product' => $product,
                'unit_cost' => (int) $product->purchase_price,
                'components' => [],
            ];
        }

        $componentIds = $product->components->modelKeys();
        $lockedComponents = Product::query()
            ->where('store_id', $store->id)
            ->whereIn('id', $componentIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $unitCost = 0;
        $snapshot = [];

        foreach ($product->components->sortBy('id') as $component) {
            $lockedComponent = $lockedComponents->get($component->id);

            if (! $lockedComponent instanceof Product) {
                throw ValidationException::withMessages([
                    'items' => "Le pack {$product->name} contient un produit indisponible.",
                ]);
            }

            $quantityPerBundle = (int) $component->pivot->quantity;
            $componentQuantity = $quantityPerBundle * $quantity;

            if ($lockedComponent->stock_quantity < $componentQuantity) {
                abort(422, "Stock insuffisant pour le produit {$lockedComponent->name} qui compose le pack {$product->name}.");
            }

            $newStock = $lockedComponent->stock_quantity - $componentQuantity;
            $lockedComponent->update(['stock_quantity' => $newStock]);
            $lockedComponent->movements()->create([
                'user_id' => $userId,
                'type' => 'exit',
                'quantity' => $componentQuantity,
                'stock_after' => $newStock,
                'reason' => $reason.' - '.$product->name,
            ]);

            $componentUnitCost = (int) $lockedComponent->purchase_price;
            $unitCost += $componentUnitCost * $quantityPerBundle;
            $snapshot[] = [
                'product_id' => (int) $lockedComponent->id,
                'quantity_per_bundle' => $quantityPerBundle,
                'unit_cost' => $componentUnitCost,
            ];
        }

        return [
            'product' => $product,
            'unit_cost' => $unitCost,
            'components' => $snapshot,
        ];
    }

    /**
     * Restore the exact stock used by a sale, even if a kit recipe changed later.
     *
     * @param  array<int, array{product_id: int, quantity_per_bundle: int}>  $componentSnapshot
     */
    public function restoreFromSale(
        Store $store,
        int $productId,
        int $quantity,
        int $userId,
        string $reason,
        array $componentSnapshot = [],
    ): void {
        if ($componentSnapshot !== []) {
            $componentIds = collect($componentSnapshot)->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->all();
            $components = $store->products()
                ->whereIn('id', $componentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($componentSnapshot as $snapshot) {
                $component = $components->get((int) $snapshot['product_id']);
                if (! $component instanceof Product) {
                    throw ValidationException::withMessages([
                        'items' => 'Un produit qui compose ce pack vendu n’est plus disponible dans cette boutique.',
                    ]);
                }

                $restoredQuantity = (int) $snapshot['quantity_per_bundle'] * $quantity;
                $newStock = $component->stock_quantity + $restoredQuantity;
                $component->update(['stock_quantity' => $newStock]);
                $component->movements()->create([
                    'user_id' => $userId,
                    'type' => 'entry',
                    'quantity' => $restoredQuantity,
                    'stock_after' => $newStock,
                    'reason' => $reason,
                ]);
            }

            return;
        }

        $product = $store->products()->lockForUpdate()->findOrFail($productId);
        $newStock = $product->stock_quantity + $quantity;
        $product->update(['stock_quantity' => $newStock]);
        $product->movements()->create([
            'user_id' => $userId,
            'type' => 'entry',
            'quantity' => $quantity,
            'stock_after' => $newStock,
            'reason' => $reason,
        ]);
    }
}
