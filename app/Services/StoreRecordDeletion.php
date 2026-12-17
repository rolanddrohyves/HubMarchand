<?php

namespace App\Services;

use App\Models\PlatformAuditLog;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreActionRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StoreRecordDeletion
{
    public function deleteApprovedRequest(
        StoreActionRequest $actionRequest,
        Store $store,
        User $reviewer,
        ?string $ipAddress,
    ): string {
        abort_unless($actionRequest->action === 'delete', 404);

        if ($actionRequest->subject_type === 'product') {
            return $this->deleteOrArchiveProduct(
                $store->products()->findOrFail($actionRequest->subject_id),
                $actionRequest->reason,
                $reviewer,
                $ipAddress,
            );
        }

        if ($actionRequest->subject_type === 'expense') {
            $store->expenses()->findOrFail($actionRequest->subject_id)->delete();

            return 'deleted';
        }

        abort(404);
    }

    public function deleteOrArchiveProduct(
        Product $product,
        ?string $reason,
        User $actor,
        ?string $ipAddress,
    ): string {
        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'Veuillez indiquer le motif de cette suppression.',
            ]);
        }

        return DB::transaction(function () use ($product, $reason, $actor, $ipAddress): string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if ($lockedProduct->hasRecordedOperations()) {
                $this->archiveProduct($lockedProduct, $reason, $actor, $ipAddress);

                return 'archived';
            }

            $this->deleteProduct($lockedProduct, $reason, $actor, $ipAddress);

            return 'deleted';
        });
    }

    public function deleteProductAsSuperAdmin(
        Product $product,
        string $reason,
        User $actor,
        ?string $ipAddress,
    ): string {
        abort_unless($actor->isSuperAdmin(), 403);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'Veuillez indiquer le motif de cette suppression.',
            ]);
        }

        return DB::transaction(function () use ($product, $reason, $actor, $ipAddress): string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if (! $lockedProduct->hasRecordedOperations()) {
                $this->deleteProduct($lockedProduct, $reason, $actor, $ipAddress);

                return 'deleted';
            }

            $this->ensureProductIsNotUsedInBundle($lockedProduct);
            $lockedProduct->update([
                'is_active' => false,
                'is_published' => false,
            ]);
            $lockedProduct->delete();
            $this->recordProductAction($lockedProduct, 'product.deleted_with_history', $reason, $actor, $ipAddress);

            return 'deleted_with_history';
        });
    }

    private function deleteProduct(Product $product, string $reason, User $actor, ?string $ipAddress): void
    {
        if ($product->hasRecordedOperations()) {
            throw ValidationException::withMessages([
                'product' => 'Cet article possède des opérations enregistrées et doit être archivé pour préserver son historique.',
            ]);
        }

        $this->ensureProductIsNotUsedInBundle($product);

        $imagePath = $product->image_path;

        DB::transaction(function () use ($product, $reason, $actor, $ipAddress): void {
            $product->forceDelete();
            $this->recordProductAction($product, 'product.deleted', $reason, $actor, $ipAddress);
        });

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    private function ensureProductIsNotUsedInBundle(Product $product): void
    {
        if ($product->bundles()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Ce produit ne peut pas être supprimé car il est utilisé dans un kit existant ou vendu.',
            ]);
        }
    }

    private function archiveProduct(Product $product, string $reason, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($product, $reason, $actor, $ipAddress): void {
            $product->update([
                'is_active' => false,
                'is_published' => false,
            ]);

            $this->recordProductAction($product, 'product.archived', $reason, $actor, $ipAddress);
        });
    }

    private function recordProductAction(
        Product $product,
        string $action,
        string $reason,
        User $actor,
        ?string $ipAddress,
    ): void {
        PlatformAuditLog::create([
            'actor_id' => $actor->id,
            'store_id' => $product->store_id,
            'action' => $action,
            'description' => 'Produit '.$product->name.' — motif : '.$reason,
            'ip_address' => $ipAddress,
        ]);
    }
}
