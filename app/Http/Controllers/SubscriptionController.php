<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(! $request->user()->isPlatformAdmin(), 403);
        $store = $request->user()->currentStore();

        return view('subscriptions.index', [
            'store' => $store->load('subscriptionPlan'),
            'plans' => SubscriptionPlan::query()
                ->where('is_active', true)
                ->where('monthly_price', '>', 0)
                ->orderBy('monthly_price')
                ->get(),
            'pendingRequest' => $store->subscriptionRequests()->where('status', 'pending')->latest('requested_at')->first(),
            'requests' => $store->subscriptionRequests()->with('plan')->latest('requested_at')->limit(10)->get(),
            'trialPlan' => SubscriptionPlan::query()->where('name', 'Pro')->where('is_active', true)->first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(! $request->user()->isPlatformAdmin(), 403);
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'request_type' => ['required', Rule::in(['trial', 'paid'])],
            'plan_id' => ['required_if:request_type,paid', 'nullable', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'billing_cycle' => ['required_if:request_type,paid', 'nullable', Rule::in(['monthly', 'annual'])],
            'payment_method' => ['required_if:request_type,paid', 'nullable', Rule::in(['mobile_money', 'card'])],
            'payment_reference' => ['required_if:request_type,paid', 'nullable', 'string', 'max:150'],
        ]);

        $plan = $validated['request_type'] === 'trial'
            ? SubscriptionPlan::query()->where('name', 'Pro')->where('is_active', true)->first()
            : SubscriptionPlan::query()->whereKey($validated['plan_id'])->where('is_active', true)->first();

        if ($plan === null || ($validated['request_type'] === 'paid' && $plan->monthly_price < 1)) {
            throw ValidationException::withMessages([
                'plan_id' => 'Le forfait demandé n’est pas disponible.',
            ]);
        }

        if (
            $validated['request_type'] === 'paid'
            && ! in_array($validated['payment_method'], $plan->payment_methods ?? [], true)
        ) {
            throw ValidationException::withMessages([
                'payment_method' => 'Ce moyen de paiement n’est pas accepté pour le forfait choisi.',
            ]);
        }

        $requestResult = DB::transaction(function () use ($request, $store, $plan, $validated): string {
            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);

            if ($lockedStore->subscriptionRequests()->where('status', 'pending')->exists()) {
                return 'pending';
            }

            if ($validated['request_type'] === 'trial') {
                if ($lockedStore->trial_used_at !== null || $lockedStore->subscription_plan_id !== null) {
                    return 'trial_unavailable';
                }

                $requestType = 'trial';
                $billingCycle = null;
                $paymentMethod = null;
                $paymentReference = null;
                $amount = 0;
            } else {
                $billingCycle = $validated['billing_cycle'];
                $paymentMethod = $validated['payment_method'];
                $paymentReference = $validated['payment_reference'];
                if ($billingCycle === 'annual' && $plan->annual_price === null) {
                    throw ValidationException::withMessages([
                        'billing_cycle' => 'Le tarif annuel n’est pas disponible pour ce forfait.',
                    ]);
                }
                $amount = $billingCycle === 'annual' ? $plan->annual_price : $plan->monthly_price;
                $requestType = $lockedStore->trial_ends_at?->isFuture()
                    ? 'upgrade'
                    : ($lockedStore->subscription_plan_id === $plan->id ? 'renewal' : ($lockedStore->subscription_plan_id ? 'change' : 'purchase'));
            }

            SubscriptionRequest::create([
                'store_id' => $lockedStore->id,
                'subscription_plan_id' => $plan->id,
                'requested_by' => $request->user()->id,
                'request_type' => $requestType,
                'billing_cycle' => $billingCycle,
                'payment_method' => $paymentMethod,
                'payment_reference' => $paymentReference,
                'plan_name_snapshot' => $plan->name,
                'amount_snapshot' => $amount,
                'status' => 'pending',
                'requested_at' => now(),
            ]);

            return 'created';
        });

        if ($requestResult === 'pending') {
            return back()->with('error', 'Une demande est déjà en attente de validation.');
        }

        if ($requestResult === 'trial_unavailable') {
            return back()->with('error', 'L’essai gratuit est réservé aux boutiques qui n’en ont pas encore bénéficié.');
        }

        return back()->with('status', 'Votre demande a été envoyée à l’équipe HubMarchand pour vérification.');
    }
}
