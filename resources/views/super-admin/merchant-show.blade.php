<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $store->name }} · Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <header class="flex flex-wrap items-center justify-between gap-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-cyan-100 text-xl font-bold text-cyan-800">{{ strtoupper(substr($store->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Fiche marchand</p>
                    <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $store->name }}</h1>
                    <p class="mt-1 truncate text-sm text-slate-600">{{ $store->user?->name ?? 'Responsable non renseigné' }} · {{ $store->user?->email ?? 'Aucune adresse e-mail' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('super-admin.merchants.edit', $store) }}" class="rounded-xl bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700">Modifier la fiche</a>
                <a href="{{ route('super-admin.merchants') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Retour aux marchands</a>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2" aria-label="Résumé du marchand">
            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg>
                    </div>
                    <span class="rounded-full {{ $store->subscriptionPlan ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }} px-3 py-1 text-xs font-semibold">{{ $store->subscriptionPlan ? 'Forfait attribué' : 'Sans forfait' }}</span>
                </div>
                <p class="mt-5 text-sm font-medium text-slate-500">Forfait et échéance</p>
                <p class="mt-1 text-xl font-bold text-slate-950">{{ $store->subscriptionPlan?->name ?? 'Aucun forfait configuré' }}</p>
                <p class="mt-1 text-sm text-slate-600">Fin de l’abonnement : {{ $store->subscription_ends_at?->format('d/m/Y') ?? 'Aucune échéance' }}</p>
            </article>

            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $store->hasActiveSubscription() ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-50 text-amber-800' => $store->status === 'pending',
                        'bg-rose-50 text-rose-700' => $store->status === 'suspended' || ! $store->hasActiveSubscription(),
                        'bg-emerald-50 text-emerald-700' => $store->status === 'active' && $store->hasActiveSubscription(),
                    ])>{{ $store->status === 'pending' ? 'En attente' : ($store->status === 'suspended' ? 'Suspendu' : ($store->hasActiveSubscription() ? 'Actif' : 'Bloqué')) }}</span>
                </div>
                <p class="mt-5 text-sm font-medium text-slate-500">État du compte</p>
                <p class="mt-1 text-xl font-bold {{ $store->hasActiveSubscription() ? 'text-emerald-700' : 'text-rose-700' }}">{{ $store->hasActiveSubscription() ? 'Accès autorisé' : 'Accès bloqué' }}</p>
                <p class="mt-1 text-sm text-slate-600">Boutique créée le {{ $store->created_at->format('d/m/Y') }}</p>
            </article>
        </section>

    </main>
</body>
</html>
