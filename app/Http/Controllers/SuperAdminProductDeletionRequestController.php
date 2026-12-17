<?php

namespace App\Http\Controllers;

use App\Models\StoreActionRequest;
use App\Services\StoreRecordDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuperAdminProductDeletionRequestController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $productDeletionRequests = $this->ownerProductDeletionRequests()
            ->where('status', 'pending')
            ->with(['store.user', 'requester'])
            ->latest()
            ->paginate(15);

        return view('super-admin.product-deletion-requests', compact('productDeletionRequests'));
    }

    public function approve(
        Request $request,
        StoreActionRequest $actionRequest,
        StoreRecordDeletion $deletion,
    ): RedirectResponse {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $validated = [];

        if (blank($actionRequest->reason)) {
            $validated = $request->validate([
                'reason' => ['required', 'string', 'max:500'],
            ], [
                'reason.required' => 'Veuillez indiquer le motif de cette suppression.',
            ]);
        }

        DB::transaction(function () use ($request, $actionRequest, $deletion, $validated): void {
            $lockedRequest = $this->ownerProductDeletionRequests()
                ->lockForUpdate()
                ->findOrFail($actionRequest->id);
            abort_unless($lockedRequest->status === 'pending', 409);

            if (isset($validated['reason'])) {
                $lockedRequest->reason = $validated['reason'];
            }

            $store = $lockedRequest->store;
            $product = $store->products()->findOrFail($lockedRequest->subject_id);
            abort_unless($product->hasRecordedOperations(), 409);

            $deletion->deleteProductAsSuperAdmin(
                $product,
                (string) $lockedRequest->reason,
                $request->user(),
                $request->ip(),
            );

            $lockedRequest->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('super-admin.product-deletion-requests')
            ->with('status', 'Demande approuvée. L’article a été retiré du catalogue et son historique est conservé.');
    }

    public function reject(Request $request, StoreActionRequest $actionRequest): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $updated = $this->ownerProductDeletionRequests()
            ->whereKey($actionRequest->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        abort_unless($updated === 1, 409);

        return redirect()
            ->route('super-admin.product-deletion-requests')
            ->with('status', 'Demande refusée. L’article reste dans le catalogue du marchand.');
    }

    /**
     * @return Builder<StoreActionRequest>
     */
    private function ownerProductDeletionRequests(): Builder
    {
        return StoreActionRequest::query()
            ->where('action', 'delete')
            ->where('subject_type', 'product')
            ->whereHas('store', function (Builder $query): void {
                $query->whereColumn('stores.user_id', 'store_action_requests.requested_by');
            });
    }
}
