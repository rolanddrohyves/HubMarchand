<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')

    @php($currencyLabel = $store->currency === 'XOF' ? 'F CFA' : $store->currency)
    @php($periodLabels = ['day' => 'Aujourd’hui', 'week' => 'Cette semaine', 'month' => 'Ce mois', 'year' => 'Cette année'])
    @php($periodLabel = $periodLabels[$period])

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }} <span class="px-1 text-slate-300">/</span> Activité</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Vue d’ensemble</h1>
                <p class="mt-2 text-sm text-slate-600">Suivez la performance de votre boutique et repérez rapidement les priorités.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('accounting.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-cyan-200 hover:text-cyan-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-3 3 2 5-6"/></svg>
                    Comptabilité
                </a>
                @include('partials.export-actions', ['resource' => 'orders'])
                <form method="GET" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm">
                    <label for="period" class="sr-only">Période d’analyse</label>
                    <select id="period" name="period" onchange="this.form.submit()" class="rounded-lg border-0 bg-transparent py-2 pl-3 pr-8 text-sm font-semibold text-slate-700 focus:ring-2 focus:ring-cyan-500">
                        @foreach (['day' => 'Jour', 'week' => 'Semaine', 'month' => 'Mois', 'year' => 'Année'] as $value => $label)
                            <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </header>

        <div class="mb-7 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 via-white to-white px-5 py-4 shadow-sm">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-blue-700 shadow-sm ring-1 ring-blue-100">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
                </span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Période analysée</p>
                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</p>
                </div>
            </div>
            <p class="text-xs font-medium text-slate-600">
                {{ $periodLabel }} <span class="px-1 text-slate-300">·</span>
                Comparaison : {{ $previousFrom->format('d/m/Y') }} – {{ $previousTo->format('d/m/Y') }}
            </p>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <section aria-labelledby="key-metrics-heading" class="mb-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="key-metrics-heading" class="text-lg font-bold text-slate-950">Indicateurs clés</h2>
                    <p class="mt-1 text-sm text-slate-500">Synthèse de votre activité pour la période sélectionnée.</p>
                </div>
                <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-500">Comparaison incluse</span>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-cyan-500 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Chiffre d’affaires net</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 2v20m5-16H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($revenue, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                <p @class(['mt-2 text-xs font-semibold', 'text-emerald-700' => ($revenueChange ?? 0) >= 0, 'text-red-600' => $revenueChange !== null && $revenueChange < 0, 'text-slate-500' => $revenueChange === null])>
                    @if ($revenueChange === null)
                        Nouveau · pas de ventes sur la période précédente
                    @else
                        {{ $revenueChange > 0 ? '+' : '' }}{{ number_format($revenueChange, 1, ',', ' ') }} % vs période précédente
                    @endif
                </p>
            </article>

            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-violet-500 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Ventes enregistrées</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($volume, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">ventes</span></p>
                <p @class(['mt-2 text-xs font-semibold', 'text-emerald-700' => ($salesChange ?? 0) >= 0, 'text-red-600' => $salesChange !== null && $salesChange < 0, 'text-slate-500' => $salesChange === null])>
                    @if ($salesChange === null)
                        Première activité sur la période
                    @else
                        {{ $salesChange > 0 ? '+' : '' }}{{ number_format($salesChange, 1, ',', ' ') }} % vs période précédente
                    @endif
                </p>
            </article>

            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-blue-500 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Panier moyen</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($averageBasket, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-xs text-slate-500">Montant net moyen par vente</p>
            </article>

            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Marge nette estimée</p>
                    <span @class(['flex h-9 w-9 items-center justify-center rounded-xl', 'bg-emerald-50 text-emerald-700' => $netMargin >= 0, 'bg-red-50 text-red-700' => $netMargin < 0])>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 17 6-6 4 4 8-9"/><path d="M15 6h6v6"/></svg>
                    </span>
                </div>
                <p @class(['mt-4 text-2xl font-bold tracking-tight', 'text-emerald-700' => $netMargin >= 0, 'text-red-700' => $netMargin < 0])>{{ number_format($netMargin, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                <p class="mt-2 text-xs text-slate-500">Marge brute moins dépenses déclarées</p>
            </article>

            <article class="rounded-2xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">À réapprovisionner</p>
                    <span @class(['flex h-9 w-9 items-center justify-center rounded-xl', 'bg-amber-50 text-amber-700' => $lowStockCount > 0, 'bg-slate-100 text-slate-500' => $lowStockCount === 0])>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4m0 4h.01"/><path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($lowStockCount, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">références</span></p>
                <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="mt-2 inline-flex text-xs font-semibold text-cyan-700 hover:text-cyan-900">Voir le stock à réapprovisionner <span aria-hidden="true">→</span></a>
            </article>
            </div>
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.8fr)_minmax(18rem,1fr)]">
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Évolution du chiffre d’affaires</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · {{ number_format($chart['total'], 0, ',', ' ') }} {{ $currencyLabel }} net</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        @if ($period === 'day') Par heure @elseif ($period === 'year') Par mois @else Par jour @endif
                    </span>
                </div>
                <div class="mt-7 flex h-56 items-end gap-1.5 border-b border-slate-100 px-1 sm:gap-2">
                    @foreach ($chart['points'] as $point)
                        <div class="group relative flex h-full min-w-0 flex-1 flex-col items-center justify-end">
                            <div class="pointer-events-none absolute bottom-full z-10 mb-2 hidden whitespace-nowrap rounded-lg bg-slate-950 px-2.5 py-1.5 text-xs font-semibold text-white shadow-lg group-hover:block group-focus-within:block">
                                {{ $point['title'] }} · {{ number_format($point['amount'], 0, ',', ' ') }} {{ $currencyLabel }} · {{ $point['sales'] }} vente(s)
                            </div>
                            <div class="flex h-[calc(100%-1.5rem)] w-full items-end">
                                <div class="w-full rounded-t-md {{ $point['amount'] > 0 ? 'bg-cyan-500 group-hover:bg-cyan-700' : 'bg-slate-100' }} transition-colors" style="height: {{ max(2, $point['height']) }}%" title="{{ $point['title'] }} : {{ number_format($point['amount'], 0, ',', ' ') }} {{ $currencyLabel }}, {{ $point['sales'] }} vente(s)"></div>
                            </div>
                            <span class="mt-2 h-4 whitespace-nowrap text-[10px] text-slate-400 sm:text-xs">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                    <span>0 {{ $currencyLabel }}</span>
                    <span>Pic : {{ number_format($chart['max'], 0, ',', ' ') }} {{ $currencyLabel }}</span>
                </div>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-slate-950 p-6 text-white shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-cyan-300">Rentabilité</p>
                        <h2 class="mt-1 text-lg font-bold">Vos marges en un coup d’œil</h2>
                    </div>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-cyan-300">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5m0 14h16"/><path d="m7 15 4-4 3 2 5-6"/></svg>
                    </span>
                </div>
                <div class="mt-7">
                    <p class="text-xs font-medium text-slate-400">Marge brute</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($grossMargin, 0, ',', ' ') }} <span class="text-sm text-slate-400">{{ $currencyLabel }}</span></p>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-white/10 pt-5">
                    <div>
                        <p class="text-xs text-slate-400">Dépenses suivies</p>
                        <p class="mt-1 font-bold text-red-300">{{ number_format($expenses, 0, ',', ' ') }} {{ $currencyLabel }}</p>
                        <p class="mt-1 text-xs text-slate-400">
                            @if ($expensesChange === null)
                                Nouvelle dépense
                            @else
                                {{ $expensesChange > 0 ? '+' : '' }}{{ number_format($expensesChange, 1, ',', ' ') }} % vs période précédente
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Marge sur les ventes</p>
                        <p class="mt-1 font-bold">{{ number_format($marginRate * 100, 1, ',', ' ') }} %</p>
                    </div>
                </div>
                <div class="mt-5 rounded-xl bg-white/5 p-4">
                    <p class="text-xs text-slate-400">Ventes nécessaires pour couvrir les dépenses</p>
                    <p class="mt-1 text-lg font-bold text-cyan-300">{{ $breakEven === null ? 'À déterminer' : number_format($breakEven, 0, ',', ' ').' '.$currencyLabel }}</p>
                    <p class="mt-1 text-xs leading-5 text-slate-400">Ventes nécessaires pour couvrir les dépenses déclarées au taux de marge actuel.</p>
                </div>
            </article>
        </section>

        <section class="mt-6">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-xl font-bold text-slate-950">État du stock</h2>
                    <p class="mt-1 text-sm text-slate-500">Quantités physiques et valeur estimée au prix d’achat.</p>
                </div>
                <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900">Ouvrir les stocks <span aria-hidden="true">→</span></a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Produits suivis</p>
                    <p class="mt-3 text-2xl font-bold">{{ number_format($productCount, 0, ',', ' ') }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($activeProductCount, 0, ',', ' ') }} actives</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Unités en stock</p>
                    <p class="mt-3 text-2xl font-bold">{{ number_format($stockUnits, 0, ',', ' ') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Variantes comprises · packs comptés une seule fois</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Valeur du stock</p>
                    <p class="mt-3 text-2xl font-bold">{{ number_format($stockValue, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">Estimée au coût d’achat enregistré</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Mouvements sur la période</p>
                    <div class="mt-3 flex items-baseline gap-4">
                        <p class="text-xl font-bold text-emerald-700">+{{ number_format((int) $movementTotals->incoming, 0, ',', ' ') }}</p>
                        <p class="text-xl font-bold text-amber-700">−{{ number_format((int) $movementTotals->outgoing, 0, ',', ' ') }}</p>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Entrées · sorties / ajustements</p>
                </article>
            </div>
        </section>

        <section class="mt-6 grid gap-6 lg:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Produits à surveiller</h2>
                        <p class="mt-1 text-sm text-slate-500">Produits au stock minimum ou en dessous : {{ $lowStockCount }}.</p>
                    </div>
                    <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="shrink-0 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">Voir les produits à réapprovisionner</a>
                </div>
                <div class="mt-4 divide-y divide-slate-100">
                    @forelse ($lowStockProducts as $product)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Référence : {{ $product->sku }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">À réapprovisionner</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-500">Aucun produit actif n’est sous le stock minimum.</p>
                    @endforelse
                </div>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Vos clients</h2>
                        <p class="mt-1 text-sm text-slate-500">Clients enregistrés dans la boutique</p>
                    </div>
                    <svg class="h-6 w-6 text-cyan-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <p class="mt-6 text-3xl font-bold text-slate-950">{{ number_format($customerCount, 0, ',', ' ') }}</p>
                <p class="mt-1 text-sm text-slate-500">clients enregistrés</p>
                <div class="mt-5 rounded-xl bg-cyan-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-cyan-800">Nouveaux sur la période</p>
                    <p class="mt-1 text-xl font-bold text-cyan-900">+{{ number_format($newCustomers, 0, ',', ' ') }}</p>
                </div>
                <a href="{{ route('customers.index') }}" class="mt-4 inline-flex text-sm font-semibold text-cyan-700 hover:text-cyan-900">Consulter les clients <span class="ml-1" aria-hidden="true">→</span></a>
            </article>
        </section>

        <section class="mt-6 grid gap-6 lg:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-950">Canaux de vente</h2>
                <p class="mt-1 text-sm text-slate-500">Où vos ventes sont-elles réalisées ?</p>
                <div class="mt-5 space-y-4">
                    @forelse ($channels as $channel)
                        @php($channelName = ['pos' => 'Boutique physique', 'ecommerce' => 'Site e-commerce', 'social' => 'Réseaux sociaux'][$channel->source] ?? ucfirst($channel->source))
                        @php($channelShare = $revenue > 0 ? min(100, (int) round(($channel->amount / $revenue) * 100)) : 0)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-semibold text-slate-700">{{ $channelName }} <span class="font-normal text-slate-400">· {{ $channel->volume }} vente(s)</span></span>
                                <strong>{{ number_format($channel->amount, 0, ',', ' ') }} {{ $currencyLabel }}</strong>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-cyan-500" style="width: {{ $channelShare }}%"></div></div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">Aucune vente sur cette période.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-950">Modes de paiement</h2>
                <p class="mt-1 text-sm text-slate-500">Répartition du chiffre d’affaires net</p>
                <div class="mt-5 divide-y divide-slate-100">
                    @forelse ($payments as $payment)
                        <div class="flex items-center justify-between gap-3 py-3 text-sm">
                            <span class="font-medium text-slate-700">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire', 'credit' => 'Crédit'][$payment->payment_method] ?? ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</span>
                            <span class="text-right"><strong class="text-slate-900">{{ number_format($payment->amount, 0, ',', ' ') }} {{ $currencyLabel }}</strong><span class="block text-xs text-slate-500">{{ $payment->volume }} vente(s)</span></span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">Aucune donnée de paiement pour cette période.</p>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="mt-6 grid gap-6 lg:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Performance des produits</h2>
                        <p class="mt-1 text-sm text-slate-500">Classement des ventes nettes des retours.</p>
                    </div>
                    <p class="text-xs text-slate-500">{{ number_format($soldUnits, 0, ',', ' ') }} unité(s) nettes vendues</p>
                </div>
                <div class="mt-5 grid gap-6 md:grid-cols-2">
                    <div>
                        <h3 class="flex items-center gap-2 text-sm font-bold text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Meilleures ventes</h3>
                        <div class="mt-2 divide-y divide-slate-100">
                            @forelse ($topProducts as $product)
                                <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                    <span class="min-w-0 truncate font-medium text-slate-700">{{ $product->name }}<small class="mt-0.5 block text-xs font-normal text-slate-500">{{ number_format($product->units, 0, ',', ' ') }} unité(s) · marge {{ number_format($product->margin, 0, ',', ' ') }} {{ $currencyLabel }}</small></span>
                                    <strong class="shrink-0 text-slate-900">{{ number_format($product->revenue, 0, ',', ' ') }}</strong>
                                </div>
                            @empty
                                <p class="py-5 text-sm text-slate-500">Les ventes de produits apparaîtront ici.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <h3 class="flex items-center gap-2 text-sm font-bold text-amber-700"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Ventes à stimuler</h3>
                        <div class="mt-2 divide-y divide-slate-100">
                            @forelse ($flopProducts as $product)
                                <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                    <span class="min-w-0 truncate font-medium text-slate-700">{{ $product->name }}<small class="mt-0.5 block text-xs font-normal text-slate-500">{{ number_format($product->units, 0, ',', ' ') }} unité(s) vendue(s)</small></span>
                                    <strong class="shrink-0 text-slate-900">{{ number_format($product->revenue, 0, ',', ' ') }}</strong>
                                </div>
                            @empty
                                <p class="py-5 text-sm text-slate-500">Aucun produit vendu sur la période.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </article>

            <div class="grid gap-4">
                <article class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-amber-900">Créances à suivre</p>
                    <p class="mt-3 text-2xl font-bold text-amber-950">{{ number_format($pendingBalance, 0, ',', ' ') }} <span class="text-sm">{{ $currencyLabel }}</span></p>
                    <p class="mt-1 text-xs text-amber-800">Solde des ventes en attente de règlement.</p>
                </article>
                <article class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm">
                    <p class="text-sm font-semibold text-red-900">Retours clients</p>
                    <p class="mt-3 text-2xl font-bold text-red-950">{{ number_format((int) $returns->count, 0, ',', ' ') }} <span class="text-sm">retour(s)</span></p>
                    <p class="mt-1 text-xs text-red-800">{{ number_format((int) $returns->amount, 0, ',', ' ') }} {{ $currencyLabel }} remboursés / crédités</p>
                </article>
                <article class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-slate-800">Pertes de stock déclarées</p>
                    <p class="mt-3 text-2xl font-bold text-red-700">{{ number_format($lossValue, 0, ',', ' ') }} <span class="text-sm">{{ $currencyLabel }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">Ajustements négatifs valorisés au coût d’achat.</p>
                </article>
            </div>
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.8fr)]">
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Registre des dépenses</h2>
                    <p class="mt-1 text-sm text-slate-500">Dépenses prises en compte dans le calcul de la marge nette.</p>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[35rem] text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-2 py-3">Libellé</th><th class="px-2 py-3">Catégorie</th><th class="px-2 py-3">Date</th><th class="px-2 py-3 text-right">Montant</th><th></th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($expensesList as $expense)
                                <tr>
                                    <td class="px-2 py-3 font-medium text-slate-800">{{ $expense->label }}</td>
                                    <td class="px-2 py-3 text-slate-600">{{ $expense->category ?: 'Autre' }}</td>
                                    <td class="px-2 py-3 text-slate-600">{{ $expense->spent_at->format('d/m/Y') }}</td>
                                    <td class="px-2 py-3 text-right font-semibold text-slate-800">{{ number_format($expense->amount, 0, ',', ' ') }}</td>
                                    <td class="px-2 py-3 text-right">
                                        <form method="POST" action="{{ route('analytics.expenses.destroy', $expense) }}">@csrf @method('DELETE')
                                            <button class="font-semibold text-red-600 hover:text-red-800">{{ $canDeleteImmediately ? 'Supprimer' : 'Demander la suppression' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-2 py-8 text-center text-slate-500">Aucune dépense enregistrée sur cette période.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <form method="POST" action="{{ route('analytics.expenses.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" data-modal-title="Ajouter une dépense" data-modal-trigger="Nouvelle dépense" data-modal-key="expense-create" data-modal-reopen="{{ old('_modal_form') === 'expense-create' ? 'true' : 'false' }}">
                @csrf
                <input type="hidden" name="_modal_form" value="expense-create">
                <h2 class="text-lg font-bold text-slate-950">Ajouter une dépense</h2>
                <p class="mt-1 text-sm text-slate-500">Enregistrez les frais pour affiner votre marge nette.</p>
                <div class="mt-5 grid gap-3">
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Libellé
                        <input name="label" required value="{{ old('label') }}" placeholder="Ex. Loyer, transport" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Catégorie (facultatif)
                        <input name="category" value="{{ old('category') }}" placeholder="Ex. Fonctionnement" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Montant · {{ $currencyLabel }}
                        <input name="amount" type="number" min="1" required value="{{ old('amount') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Date
                        <input name="spent_at" type="date" required value="{{ old('spent_at', $to->toDateString()) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <button class="mt-1 rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Enregistrer la dépense</button>
                </div>
            </form>
        </section>

        <section class="mt-8">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-950">Explorer les rapports</h2>
                <p class="mt-1 text-sm text-slate-500">Accédez aux analyses détaillées par activité.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['sales', 'Ventes', 'Commandes, chiffre d’affaires et encaissements.', 'text-cyan-700'],
                    ['trade', 'Troc', 'Échanges, valeur reçue et solde restant à régler.', 'text-amber-700'],
                    ['stock', 'Stock', 'Disponibilités, valeur, alertes et mouvements.', 'text-amber-700'],
                    ['customers', 'Clients', 'Activité d’achat, fidélité et nouveaux clients.', 'text-indigo-700'],
                    ['expenses', 'Dépenses', 'Détail des frais et répartition par catégorie.', 'text-rose-700'],
                    ['profit', 'Bénéfices et dépenses', 'Marge brute, bénéfice estimé et ventes nécessaires pour couvrir les dépenses.', 'text-emerald-700'],
                    ['payments', 'Paiements', 'Modes de règlement, crédits et soldes à recevoir.', 'text-violet-700'],
                    ['returns', 'Retours', 'Remboursements, dettes réduites et avoirs émis.', 'text-orange-700'],
                    ['products', 'Produits', 'Classement des références par ventes et marge.', 'text-sky-700'],
                ] as [$reportKey, $reportName, $reportDescription, $reportColor])
                    <a href="{{ route('analytics.reports.show', ['report' => $reportKey, 'period' => $period]) }}" class="group flex items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-md">
                        <span>
                            <span class="text-sm font-bold {{ $reportColor }}">{{ $reportName }}</span>
                            <span class="mt-1.5 block text-xs leading-5 text-slate-500">{{ $reportDescription }}</span>
                        </span>
                        <span class="mt-0.5 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-cyan-700" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        </section>

    </main>
</body>
</html>
