<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abonnement et forfaits · {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Abonnement et forfaits</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">L’équipe HubMarchand vérifie les demandes, les paiements et les renouvellements. Vos produits et vos données restent conservés si vous changez de forfait.</p>
            <p class="mt-2 text-sm text-slate-600">Un rappel vous sera envoyé 7 jours et 1 jour avant la date de renouvellement.</p>
            <a href="{{ route('merchant-messages.index') }}" class="mt-3 inline-flex rounded-xl border border-cyan-200 bg-white px-4 py-2.5 text-sm font-semibold text-cyan-800 transition hover:bg-cyan-50">Écrire à l’équipe HubMarchand</a>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-4 lg:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Forfait actuel</p>
                <h2 class="mt-2 text-2xl font-bold">{{ $store->subscriptionPlan?->name ?? 'Aucun forfait actif' }}</h2>
                @if ($store->trial_ends_at?->isFuture())
                    <p class="mt-2 text-sm font-semibold text-cyan-800">Essai Pro jusqu’au {{ $store->trial_ends_at->format('d/m/Y à H:i') }}</p>
                @elseif ($store->subscription_ends_at)
                    <p class="mt-2 text-sm text-slate-600">Échéance : {{ $store->subscription_ends_at->format('d/m/Y') }}{{ $store->subscription_billing_cycle ? ' · '.($store->subscription_billing_cycle === 'annual' ? 'annuel' : 'mensuel') : '' }}</p>
                @else
                    <p class="mt-2 text-sm text-slate-600">Aucune échéance enregistrée.</p>
                @endif
                <p class="mt-3 text-sm {{ $store->hasActiveSubscription() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $store->hasActiveSubscription() ? 'Accès actif' : 'Abonnement en attente ou expiré' }}</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Produits actifs</p>
                <p class="mt-2 text-2xl font-bold">{{ $store->activeProductCount() }}{{ $store->subscriptionPlan?->product_limit !== null ? ' / '.$store->subscriptionPlan->product_limit : ' · illimité' }}</p>
                <p class="mt-2 text-sm text-slate-600">Un produit avec ses variantes compte comme un seul produit. Les produits inactifs restent conservés et ne comptent pas dans la limite.</p>
            </article>
        </section>

        @if ($pendingRequest)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5" role="status">
                <h2 class="font-bold text-amber-950">Demande en cours de validation</h2>
                <p class="mt-1 text-sm text-amber-900">{{ $pendingRequest->request_type === 'trial' ? 'Essai gratuit de 14 jours sur Pro' : $pendingRequest->plan_name_snapshot.' · '.number_format($pendingRequest->amount_snapshot, 0, ',', ' ').' FCFA' }} — envoyée le {{ $pendingRequest->requested_at->format('d/m/Y à H:i') }}.</p>
            </section>
        @else
            @if ($trialPlan && $store->trial_used_at === null && $store->subscription_plan_id === null)
                <section class="rounded-2xl border border-cyan-200 bg-cyan-50 p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-950">Essayer Pro gratuitement pendant 14 jours</h2>
                            <p class="mt-1 text-sm text-slate-700">L’essai commence après vérification par l’équipe HubMarchand. Aucune carte ni aucun renouvellement automatique.</p>
                        </div>
                        <form method="POST" action="{{ route('subscription.requests.store') }}">
                            @csrf
                            <input type="hidden" name="request_type" value="trial">
                            <button class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Demander l’essai Pro</button>
                        </form>
                    </div>
                </section>
            @endif

            <section>
                <div class="mb-4">
                    <h2 class="text-2xl font-bold">Choisir ou renouveler un forfait</h2>
                    <p class="mt-1 text-sm text-slate-600">Après le paiement, saisissez la référence de la transaction. Votre forfait sera activé après vérification par l’équipe HubMarchand.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($plans as $plan)
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div>
                                <h3 class="text-xl font-bold">{{ $plan->name }}</h3>
                                <p class="mt-2 text-2xl font-bold text-cyan-800">{{ number_format($plan->monthly_price, 0, ',', ' ') }} <span class="text-sm font-normal text-slate-500">FCFA/mois</span></p>
                                <p class="mt-1 text-sm font-semibold text-slate-700">{{ number_format($plan->annual_price, 0, ',', ' ') }} FCFA/an</p>
                                <p class="mt-3 text-sm text-slate-600">{{ $plan->product_limit === null ? 'Produits illimités' : $plan->product_limit.' produits actifs maximum' }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $plan->ai_included ? 'Assistant du commerçant inclus' : 'Assistant du commerçant non inclus' }}</p>
                            </div>
                            <form method="POST" action="{{ route('subscription.requests.store') }}" class="mt-5 grid gap-3">
                                @csrf
                                <input type="hidden" name="request_type" value="paid">
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <label class="grid gap-1 text-sm font-medium text-slate-700">Périodicité
                                    <select name="billing_cycle" required class="rounded-lg border border-slate-300 bg-white px-3 py-2.5">
                                        <option value="monthly">Mensuel · {{ number_format($plan->monthly_price, 0, ',', ' ') }} FCFA</option>
                                        <option value="annual">Annuel · {{ number_format($plan->annual_price, 0, ',', ' ') }} FCFA</option>
                                    </select>
                                </label>
                                <label class="grid gap-1 text-sm font-medium text-slate-700">Moyen de paiement
                                    <select name="payment_method" required class="rounded-lg border border-slate-300 bg-white px-3 py-2.5">
                                        @foreach ($plan->payment_methods ?? [] as $method)
                                            <option value="{{ $method }}">{{ $method === 'mobile_money' ? 'Mobile Money' : 'Carte bancaire' }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="grid gap-1 text-sm font-medium text-slate-700">Référence du paiement
                                    <input name="payment_reference" required maxlength="150" class="rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Référence de transaction">
                                </label>
                                <button class="mt-auto rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">Envoyer la demande de validation</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold">Historique des demandes</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($requests as $subscriptionRequest)
                    <article class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-semibold">{{ $subscriptionRequest->plan_name_snapshot }} · {{ $subscriptionRequest->request_type === 'trial' ? 'Essai gratuit 14 jours' : ($subscriptionRequest->billing_cycle === 'annual' ? 'Annuel' : 'Mensuel') }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $subscriptionRequest->requested_at->format('d/m/Y H:i') }}{{ $subscriptionRequest->amount_snapshot > 0 ? ' · '.number_format($subscriptionRequest->amount_snapshot, 0, ',', ' ').' FCFA' : '' }}</p>
                            @if ($subscriptionRequest->review_note)
                                <p class="mt-1 text-sm text-red-700">Note : {{ $subscriptionRequest->review_note }}</p>
                            @endif
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-amber-100 text-amber-800' => $subscriptionRequest->status === 'pending',
                            'bg-emerald-100 text-emerald-800' => $subscriptionRequest->status === 'approved',
                            'bg-red-100 text-red-800' => $subscriptionRequest->status === 'rejected',
                        ])>{{ ['pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Refusée'][$subscriptionRequest->status] }}</span>
                    </article>
                @empty
                    <p class="py-3 text-sm text-slate-500">Aucune demande d’abonnement.</p>
                @endforelse
            </div>
        </section>
    </main>
</body>
</html>
