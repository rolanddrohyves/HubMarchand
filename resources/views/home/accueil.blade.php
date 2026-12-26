<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    @include('partials.module-navbar')

    @php
        $modules = [
            ['name' => 'Gestion du stock', 'description' => 'Produits, mouvements et réapprovisionnements.', 'icon' => 'stock', 'route' => 'inventory.index'],
            ['name' => 'Caisse', 'description' => 'Ventes, encaissements et retours.', 'icon' => 'pos', 'route' => 'pos.index'],
            ['name' => 'Ventes et résultats', 'description' => 'Performance, dépenses et rapports.', 'icon' => 'analytics', 'route' => 'analytics.index'],
            ['name' => 'Boutique en ligne', 'description' => 'Catalogue et commandes en ligne.', 'icon' => 'shop', 'route' => 'ecommerce.index'],
            ['name' => 'Clients', 'description' => 'Comptes clients, crédits et fidélité.', 'icon' => 'crm', 'route' => 'customers.index'],
            ['name' => 'Livraisons', 'description' => 'Colis, livreurs et versements.', 'icon' => 'delivery', 'route' => 'delivery.index'],
            ['name' => 'Devis et factures', 'description' => 'Documents B2B et paiements.', 'icon' => 'invoice', 'route' => 'billing.index'],
            ['name' => 'Assistant', 'description' => 'Aide à la rédaction et aux actions.', 'icon' => 'copilot', 'route' => 'copilot.index'],
            ['name' => 'Paramètres', 'description' => 'Boutique, équipe et abonnement.', 'icon' => 'settings', 'route' => 'settings'],
        ];
        $hasAiAccess = $store->subscriptionPlan?->ai_included === true;
        $isModuleLocked = fn (array $module): bool => $module['icon'] !== 'settings'
            && (! $store->hasModuleAccess($module['icon'])
            || ($module['icon'] === 'copilot' && ! $hasAiAccess));
        $currencyLabel = $store->currency === 'XOF' ? 'F CFA' : $store->currency;
    @endphp

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Bienvenue, {{ $authenticatedUser->name }}</h1>
                <p class="mt-2 text-sm text-slate-600">Voici l’activité récente de votre boutique.</p>
            </div>
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                Aujourd’hui · {{ now($store->timezone ?: config('app.timezone'))->format('d/m/Y') }}
            </span>
        </header>

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('error') }}</div>
        @endif

        <section aria-label="Indicateurs du jour" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="dashboard-stat-card dashboard-stat-card--sales rounded-2xl border border-l-4 border-l-cyan-500 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Finances du jour</p>
                    <span class="dashboard-stat-icon flex h-10 w-10 items-center justify-center rounded-xl">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v14H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M4 8h15M8 14h3"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($todayRevenue, 0, ',', ' ') }} <span class="text-sm text-slate-500">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-xs font-semibold text-cyan-700">{{ $todaySalesCount }} vente(s) enregistrée(s)</p>
            </article>
            <article class="dashboard-stat-card dashboard-stat-card--basket rounded-2xl border border-l-4 border-l-violet-500 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Panier moyen du jour</p>
                    <span class="dashboard-stat-icon flex h-10 w-10 items-center justify-center rounded-xl">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="m9 8 3-4 3 4M9 12v4M15 12v4"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($todayAverageBasket, 0, ',', ' ') }} <span class="text-sm text-slate-500">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-xs text-slate-500">Montant moyen par vente</p>
            </article>
            <article class="dashboard-stat-card dashboard-stat-card--month rounded-2xl border border-l-4 border-l-emerald-500 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">Chiffre du mois</p>
                    <span class="dashboard-stat-icon flex h-10 w-10 items-center justify-center rounded-xl">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5M4 19h16"/><path d="m7 15 4-4 3 2 5-6"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($monthRevenue, 0, ',', ' ') }} <span class="text-sm text-slate-500">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-xs text-slate-500">{{ $monthSalesCount }} ventes ce mois-ci</p>
            </article>
            <article class="dashboard-stat-card dashboard-stat-card--stock rounded-2xl border border-l-4 border-l-amber-500 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-600">À surveiller</p>
                    <span class="dashboard-stat-icon flex h-10 w-10 items-center justify-center rounded-xl">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16.5h.01"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($lowStockCount, 0, ',', ' ') }} <span class="text-sm text-slate-500">produit(s)</span></p>
                @if ($store->hasModuleAccess('stock'))
                    <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="mt-2 inline-flex text-xs font-semibold text-cyan-700">Stock faible <span aria-hidden="true">→</span></a>
                @endif
            </article>
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(18rem,1fr)]">
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Activité des 7 derniers jours</h2>
                        <p class="mt-1 text-sm text-slate-500">Chiffre d’affaires net après retours</p>
                    </div>
                    @if ($store->hasModuleAccess('analytics'))
                        <a href="{{ route('analytics.index') }}" class="text-xs font-semibold text-cyan-700">Voir les rapports →</a>
                    @endif
                </div>
                <div class="mt-7 flex h-52 items-end gap-2 border-b border-slate-100">
                    @foreach ($chart as $point)
                        @php($height = $point['amount'] > 0 ? max(8, round(($point['amount'] / $chartMax) * 100)) : 3)
                        <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end">
                            <span class="mb-2 hidden whitespace-nowrap text-[10px] font-semibold text-slate-600 group-hover:block">{{ number_format($point['amount'], 0, ',', ' ') }}</span>
                            <div class="flex h-[calc(100%-2.5rem)] w-full items-end">
                                <div class="{{ $point['amount'] > 0 ? 'dashboard-chart-bar' : 'bg-slate-100' }} w-full rounded-t-md" style="height: {{ $height }}%"></div>
                            </div>
                            <span class="mt-2 h-4 text-[10px] text-slate-400">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="dashboard-balance-card rounded-2xl border border-slate-200 p-6 text-white shadow-sm">
                <p class="text-sm font-semibold text-cyan-300">Encours clients</p>
                <p class="mt-3 text-3xl font-bold">{{ number_format(max(0, $pendingBalance), 0, ',', ' ') }} <span class="text-sm text-slate-300">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-sm text-slate-300">{{ $pendingOrdersCount }} document(s) restant à régler</p>
                @if ($store->hasModuleAccess('crm'))
                    <a href="{{ route('customers.index') }}" class="mt-6 inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-slate-950">Voir les clients</a>
                @endif
            </article>
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(18rem,1fr)]">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Dernières ventes</h2>
                        <p class="mt-1 text-sm text-slate-500">Les 5 opérations les plus récentes</p>
                    </div>
                    @if ($store->hasModuleAccess('pos'))
                        <a href="{{ route('pos.index') }}" class="text-xs font-semibold text-cyan-700">Ouvrir la caisse →</a>
                    @endif
                </div>
                <div class="mt-4 divide-y divide-slate-100">
                    @forelse ($recentOrders as $order)
                        @if ($store->hasModuleAccess('pos'))
                            <a href="{{ route('pos.orders.show', $order) }}" class="flex items-center justify-between gap-4 py-3">
                        @else
                            <div class="flex items-center justify-between gap-4 py-3">
                        @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900">{{ $order->reference }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $order->customer_name ?: 'Client comptoir' }} · {{ $order->ordered_at?->timezone($store->timezone ?: config('app.timezone'))->format('d/m/Y H:i') }}</p>
                            </div>
                            <strong class="shrink-0 text-sm text-slate-900">{{ number_format(max(0, $order->total_amount - $order->returned_amount), 0, ',', ' ') }} {{ $currencyLabel }}</strong>
                        @if ($store->hasModuleAccess('pos'))
                            </a>
                        @else
                            </div>
                        @endif
                    @empty
                        <p class="py-8 text-center text-sm text-slate-500">Aucune vente enregistrée pour le moment.</p>
                    @endforelse
                </div>
            </div>

            <aside aria-labelledby="quick-access-heading" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 id="quick-access-heading" class="text-lg font-bold text-slate-950">Accès rapide</h2>
                <div class="mt-4 grid gap-2">
                    @foreach (array_slice($modules, 0, 5) as $module)
                        @php($isLocked = $isModuleLocked($module))
                        @if (! $isLocked)
                            <a href="{{ route($module['route']) }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-3 text-sm font-semibold text-slate-700 hover:border-cyan-200 hover:text-cyan-700">
                                {{ $module['name'] }}
                                <span aria-hidden="true">→</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </aside>
        </section>

    </main>
</body>
</html>
