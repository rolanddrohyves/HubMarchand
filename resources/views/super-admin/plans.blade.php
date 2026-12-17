<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Forfaits · Super Admin</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">@include('super-admin.partials.nav')
@php($availableModules = ['stock' => 'Stock', 'pos' => 'Caisse', 'analytics' => 'Ventes et résultats', 'shop' => 'Boutique en ligne', 'crm' => 'Clients et fidélité', 'delivery' => 'Livraisons', 'invoice' => 'Devis et factures', 'copilot' => 'Assistant du commerçant'])
<main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
<header class="flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Offres d’abonnement</p><h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Forfaits et abonnements</h1><p class="mt-2 text-sm text-slate-600">Configurez les offres et consultez les boutiques qui les utilisent.</p></div>
    @include('partials.export-actions', ['resource' => 'plans'])
</header>
@if(session('status'))<div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>@endif
@if(session('error'))<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
<div class="grid gap-6 lg:grid-cols-[minmax(19rem,0.8fr)_minmax(0,1.4fr)]">
    <form method="POST" action="{{ route('super-admin.plans.store') }}" class="h-fit rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        <h2 class="text-xl font-bold">Créer un forfait</h2>
        <p class="mt-1 text-sm text-slate-500">Configurez les tarifs et les moyens de paiement acceptés.</p>
        <p class="mt-1 text-xs text-slate-500">La limite concerne les produits actifs. Les produits inactifs et leurs données sont conservés.</p>
        <div class="mt-5 space-y-3">
            <label class="block text-xs font-semibold text-slate-600">Nom du forfait<input name="name" required value="{{ old('name', 'Essentiel') }}" placeholder="Ex. Essentiel" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900"></label>
            <label class="block text-xs font-semibold text-slate-600">Prix mensuel (FCFA)<input name="monthly_price" required type="number" min="0" value="{{ old('monthly_price', 5000) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"></label>
            <label class="block text-xs font-semibold text-slate-600">Prix annuel (FCFA)<input name="annual_price" required type="number" min="0" value="{{ old('annual_price', 50000) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"></label>
            <label class="block text-xs font-semibold text-slate-600">Produits actifs maximum <span class="font-normal text-slate-400">(vide = illimité)</span><input name="product_limit" type="number" min="1" value="{{ old('product_limit', 100) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"></label>
            <fieldset class="space-y-2"><legend class="text-xs font-semibold text-slate-600">Paiement manuel</legend><label class="flex items-center gap-2 text-sm"><input name="payment_methods[]" type="checkbox" value="mobile_money" @checked(in_array('mobile_money', old('payment_methods', ['mobile_money', 'card']), true)) class="rounded border-slate-300"> Mobile Money</label><label class="flex items-center gap-2 text-sm"><input name="payment_methods[]" type="checkbox" value="card" @checked(in_array('card', old('payment_methods', ['mobile_money', 'card']), true)) class="rounded border-slate-300"> Carte bancaire</label></fieldset>
            <label class="flex items-center gap-2 text-sm"><input name="ai_included" type="checkbox" value="1" class="rounded border-slate-300"> Assistant du commerçant inclus</label>
            <input type="hidden" name="included_modules_configured" value="1"><fieldset class="space-y-2"><legend class="text-xs font-semibold text-slate-600">Fonctionnalités comprises dans ce forfait</legend><div class="grid gap-2 sm:grid-cols-2">@foreach($availableModules as $key => $label)<label class="flex items-center gap-2 text-sm"><input name="included_modules[]" type="checkbox" value="{{ $key }}" checked class="rounded border-slate-300"> {{ $label }}</label>@endforeach</div></fieldset>
            <label class="flex items-center gap-2 text-sm"><input name="is_renewable" type="checkbox" value="1" checked class="rounded border-slate-300"> Forfait renouvelable</label>
            <button class="w-full rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white">Créer le forfait</button>
        </div>
    </form>
    <section class="space-y-4" aria-label="Forfaits disponibles">
    <div class="flex flex-wrap items-end justify-between gap-2"><div><h2 class="text-lg font-bold text-slate-950">Forfaits existants</h2><p class="mt-1 text-sm text-slate-500">Tarifs, options et attribution aux boutiques.</p></div><span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">{{ $plans->count() }} forfait(s)</span></div>
    <div class="grid gap-4 sm:grid-cols-2">
        @forelse($plans as $plan)
            <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3"><div><h2 class="text-xl font-bold">{{ $plan->name }}</h2><p class="mt-1 text-xs text-slate-500">{{ $plan->stores_count }} boutique(s) rattachée(s)</p></div><span class="rounded-full bg-cyan-50 px-2 py-1 text-xs font-semibold text-cyan-700">{{ $plan->is_active ? 'Actif' : 'Inactif' }}</span></div>
                <p class="mt-3 text-2xl font-bold text-cyan-700">{{ number_format($plan->monthly_price, 0, ',', ' ') }} <span class="text-sm font-normal text-slate-500">FCFA / mois</span></p>
                <p class="mt-1 text-lg font-bold text-slate-800">{{ number_format($plan->annual_price ?? 0, 0, ',', ' ') }} <span class="text-sm font-normal text-slate-500">FCFA / an</span></p>
                <p class="mt-3 text-sm text-slate-600">{{ $plan->product_limit ? $plan->product_limit.' produits maximum' : 'Produits illimités' }}</p>
                <p class="mt-1 text-sm text-slate-600">Paiement : {{ collect($plan->payment_methods ?? [])->map(fn (string $method): string => $method === 'mobile_money' ? 'Mobile Money' : 'Carte bancaire')->join(' ou ') ?: 'Non configuré' }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $plan->ai_included ? 'Assistant du commerçant inclus' : 'Assistant du commerçant non inclus' }}</p><p class="mt-1 text-sm text-slate-600">Fonctionnalités : {{ collect($plan->included_modules ?? array_keys($availableModules))->map(fn (string $module): string => $availableModules[$module] ?? $module)->join(', ') }}</p><p class="mt-1 text-sm font-semibold {{ $plan->is_renewable ? 'text-green-700' : 'text-amber-700' }}">{{ $plan->is_renewable ? 'Renouvelable' : 'Utilisable une seule fois' }}</p>
                <details class="mt-5 rounded-xl bg-slate-50 p-3"><summary class="cursor-pointer text-sm font-semibold text-cyan-700">Modifier ce forfait</summary><form method="POST" action="{{ route('super-admin.plans.update', $plan) }}" class="mt-4 space-y-3">@csrf @method('PUT')<input name="name" required value="{{ $plan->name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><div class="grid grid-cols-2 gap-2"><input name="monthly_price" required type="number" min="0" value="{{ $plan->monthly_price }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="annual_price" required type="number" min="0" value="{{ $plan->annual_price }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div><label class="block text-xs font-semibold text-slate-600">Produits maximum <span class="font-normal text-slate-400">(vide = illimité)<input name="product_limit" type="number" min="1" value="{{ $plan->product_limit }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></span></label><div class="flex gap-3 text-xs"><label><input name="payment_methods[]" type="checkbox" value="mobile_money" @checked(in_array('mobile_money', $plan->payment_methods ?? [], true))> Mobile Money</label><label><input name="payment_methods[]" type="checkbox" value="card" @checked(in_array('card', $plan->payment_methods ?? [], true))> Carte bancaire</label></div><label class="flex items-center gap-2 text-sm"><input name="ai_included" type="checkbox" value="1" @checked($plan->ai_included)> Assistant du commerçant inclus</label><input type="hidden" name="included_modules_configured" value="1"><fieldset class="space-y-2"><legend class="text-xs font-semibold text-slate-600">Fonctionnalités comprises</legend><div class="grid gap-2 sm:grid-cols-2">@foreach($availableModules as $key => $label)<label class="flex items-center gap-2 text-xs"><input name="included_modules[]" type="checkbox" value="{{ $key }}" @checked($plan->included_modules === null || in_array($key, $plan->included_modules, true)) class="rounded border-slate-300"> {{ $label }}</label>@endforeach</div></fieldset><label class="flex items-center gap-2 text-sm"><input name="is_renewable" type="checkbox" value="1" @checked($plan->is_renewable)> Forfait renouvelable</label><button class="w-full rounded-lg bg-cyan-600 px-3 py-2 text-sm font-semibold text-white">Enregistrer les modifications</button></form></details>
                <form method="POST" action="{{ route('super-admin.plans.destroy', $plan) }}" class="mt-3" onsubmit="return confirm('Supprimer ce forfait ?')">@csrf @method('DELETE')<button @disabled($plan->stores_count > 0) class="text-sm font-semibold {{ $plan->stores_count > 0 ? 'cursor-not-allowed text-slate-400' : 'text-red-700 hover:text-red-900' }}" title="{{ $plan->stores_count > 0 ? 'Ce forfait est encore attribué.' : 'Supprimer le forfait' }}">Supprimer</button></form>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center sm:col-span-2"><p class="font-semibold text-slate-800">Aucun forfait configuré</p><p class="mt-1 text-sm text-slate-500">Créez votre première offre avec le formulaire.</p></div>
        @endforelse
    </div>
    </section>
</div>
</main>
</body>
</html>
