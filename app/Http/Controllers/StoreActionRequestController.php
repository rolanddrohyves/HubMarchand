<?php

namespace App\Http\Controllers;

use App\Models\StoreActionRequest;
use App\Services\StoreRecordDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreActionRequestController extends Controller
{
    public function approve(
        Request $request,
        StoreRecordDeletion $deletion,
        StoreActionRequest $actionRequest,
    ): RedirectResponse {
        $store = $request->user()->currentStore();
        abort_unless($actionRequest->store_id === $store->id, 404);

        DB::transaction(function () use ($request, $store, $actionRequest, $deletion): void {
            $lockedRequest = $store->actionRequests()
                ->lockForUpdate()
                ->findOrFail($actionRequest->id);
            abort_unless($lockedRequest->status === 'pending', 409);

            $deletion->deleteApprovedRequest($lockedRequest, $store);
            $lockedRequest->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('status', 'Demande approuvée et suppression effectuée.');
    }

    public function reject(Request $request, StoreActionRequest $actionRequest): RedirectResponse
    {
        $store = $request->user()->currentStore();
        abort_unless($actionRequest->store_id === $store->id, 404);

        $updated = $store->actionRequests()
            ->whereKey($actionRequest->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        abort_unless($updated === 1, 409);

        return back()->with('status', 'Demande de suppression refusée.');
    }
}
