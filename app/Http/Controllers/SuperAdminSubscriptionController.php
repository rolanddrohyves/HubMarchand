<?php

namespace App\Http\Controllers;

use App\Models\PlatformAuditLog;
use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuperAdminSubscriptionController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->isSuperAdmin(), 403);

        return view('super-admin.subscriptions', [
            'requests' => SubscriptionRequest::query()
                ->with(['store.user', 'plan', 'requester', 'reviewer'])
                ->latest('requested_at')
                ->paginate(20),
        ]);
    }

    public function approve(Request $request, SubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $approved = DB::transaction(function () use ($request, $subscriptionRequest): bool {
            $lockedRequest = SubscriptionRequest::query()->lockForUpdate()->findOrFail($subscriptionRequest->id);

            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $store = Store::query()->lockForUpdate()->findOrFail($lockedRequest->store_id);
            $plan = SubscriptionPlan::query()->whereKey($lockedRequest->subscription_plan_id)->where('is_active', true)->first();

            if (
                $plan === null
                || (
                    $lockedRequest->request_type === 'trial'
                    && ($store->trial_used_at !== null || $store->subscription_plan_id !== null)
                )
            ) {
                return false;
            }

            $startedAt = now();
            $trialEndsAt = null;
            $billingCycle = $lockedRequest->billing_cycle;

            if ($lockedRequest->request_type === 'trial') {
                $trialEndsAt = $startedAt->copy()->addDays(14);
                $endsAt = $trialEndsAt;
                $billingCycle = null;
            } else {
                if (
                    $lockedRequest->request_type === 'renewal'
                    && $store->subscription_plan_id === $plan->id
                    && $store->subscription_ends_at?->isFuture()
                ) {
                    $startedAt = $store->subscription_ends_at->copy();
                }

                $endsAt = $billingCycle === 'annual'
                    ? $startedAt->copy()->addYearNoOverflow()
                    : $startedAt->copy()->addMonthNoOverflow();
            }

            $store->update([
                'subscription_plan_id' => $plan->id,
                'subscription_started_at' => $startedAt,
                'subscription_ends_at' => $endsAt,
                'subscription_billing_cycle' => $billingCycle,
                'trial_ends_at' => $trialEndsAt,
                'trial_used_at' => $lockedRequest->request_type === 'trial' ? $startedAt : $store->trial_used_at,
                'subscription_expired_notified_at' => null,
                'status' => 'active',
                'suspended_at' => null,
            ]);
            $lockedRequest->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
            PlatformAuditLog::create([
                'actor_id' => $request->user()->id,
                'store_id' => $store->id,
                'action' => 'subscription.request_approved',
                'description' => 'Demande '.$lockedRequest->request_type.' approuvée pour '.$store->name.' ('.$plan->name.').',
                'ip_address' => $request->ip(),
            ]);

            return true;
        });

        if (! $approved) {
            return back()->with('error', 'Cette demande n’est plus valide ou a déjà été traitée.');
        }

        return back()->with('status', 'Demande approuvée. Le forfait du marchand est maintenant actif.');
    }

    public function reject(Request $request, SubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $rejected = DB::transaction(function () use ($request, $subscriptionRequest, $validated): bool {
            $lockedRequest = SubscriptionRequest::query()->lockForUpdate()->findOrFail($subscriptionRequest->id);

            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
            ]);

            PlatformAuditLog::create([
                'actor_id' => $request->user()->id,
                'store_id' => $lockedRequest->store_id,
                'action' => 'subscription.request_rejected',
                'description' => 'Demande '.$lockedRequest->request_type.' refusée pour la boutique '.$lockedRequest->store_id.'.',
                'ip_address' => $request->ip(),
            ]);

            return true;
        });

        if (! $rejected) {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        return back()->with('status', 'Demande refusée.');
    }
}
