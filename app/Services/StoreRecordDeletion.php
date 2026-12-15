<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreActionRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StoreRecordDeletion
{
    public function deleteApprovedRequest(StoreActionRequest $actionRequest, Store $store): void
    {
        abort_unless($actionRequest->action === 'delete', 404);

        match ($actionRequest->subject_type) {
            'product' => $this->deleteProduct($store->products()->findOrFail($actionRequest->subject_id)),
            'expense' => $store->expenses()->findOrFail($actionRequest->subject_id)->delete(),
            default => abort(404),
        };
    }

    public function deleteProduct(Product $product): void
    {
        if ($product->purchaseOrderItems()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Ce produit ne peut pas être supprimé car il est utilisé dans un bon de commande.',
            ]);
        }

        if ($product->salesOrderItems()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Ce produit ne peut pas être supprimé car il est utilisé dans une vente.',
            ]);
        }

        if ($product->bundles()->exists() || DB::table('sales_order_item_components')->where('product_id', $product->id)->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Ce produit ne peut pas être supprimé car il est utilisé dans un kit existant ou vendu.',
            ]);
        }

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();
    }
}
