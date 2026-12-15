<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Panel Super Admin · HubMarchand</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@include('super-admin.partials.nav')
<main class="super-admin-main mx-auto max-w-7xl space-y-7 px-4 py-7 sm:px-6 lg:px-8">
    @php
        $merchantStatusLabels = ['active' => 'Actif', 'pending' => 'En attente', 'suspended' => 'Suspendu'];
        $merchantStatusStyles = [
            'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            'suspended' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        ];
    @endphp

    <header class="flex flex-wrap items-end justify-between gap-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <div>
            <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-cyan-700">
                <span class="h-2 w-2 rounded-full bg-cyan-500" aria-hidden="true"></span>
                Administration plateforme
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Vue d’ensemble</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Suivez l’activité des boutiques, les inscriptions et les opérations récentes.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-xl bg-slate-50 px-4 py-2.5 text-right ring-1 ring-slate-200">
                <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Vue actualisée</span>
                <strong class="mt-0.5 block text-sm text-slate-800">{{ now()->format('d/m/Y à H:i') }}</strong>
            </div>
            <a href="{{ route('super-admin.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-600" aria-label="Actualiser le tableau de bord">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7v5h-5M4 17v-5h5"/><path stroke-linecap="round" stroke-linejoin="round" d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>
                Actualiser
            </a>
        </div>
    </header>

    <section aria-labelledby="platform-metrics-heading">
        <div class="mb-4">
            <h2 id="platform-metrics-heading" class="text-lg font-bold text-slate-950">Indicateurs de la plateforme</h2>
            <p class="mt-1 text-sm text-slate-500">État du portefeuille marchand et des offres.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Marchands inscrits', $merchantCount, 'Tous les comptes de votre périmètre', 'super-admin.merchants', 'border-l-cyan-500', 'bg-cyan-50 text-cyan-700', 'merchants'],
            ['Marchands actifs', $activeMerchantCount, 'Comptes actuellement actifs', 'super-admin.merchants', 'border-l-emerald-500', 'bg-emerald-50 text-emerald-700', 'active'],
            ['En attente', $pendingMerchantCount, 'À vérifier ou valider', 'super-admin.merchants', 'border-l-amber-500', 'bg-amber-50 text-amber-700', 'pending'],
            ['Suspendus', $suspendedMerchantCount, 'Comptes suspendus', 'super-admin.merchants', 'border-l-rose-500', 'bg-rose-50 text-rose-700', 'suspended'],
            ['Forfaits actifs', $planCount, 'Offres disponibles', 'super-admin.plans', 'border-l-indigo-500', 'bg-indigo-50 text-indigo-700', 'plans'],
        ] as [$label, $value, $description, $route, $borderStyle, $iconStyle, $icon])
            <a href="{{ route($route) }}" class="group rounded-2xl border border-slate-200 border-l-4 {{ $borderStyle }} bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-600">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-600">{{ $label }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $iconStyle }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            @switch($icon)
                                @case('merchants')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v10h14V10M4 10V5l8-3 8 3v5M9 20v-6h6v6"/>
                                    @break
                                @case('active')
                                    <circle cx="12" cy="12" r="9" stroke-linecap="round" stroke-linejoin="round"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9"/>
                                    @break
                                @case('pending')
                                    <circle cx="12" cy="12" r="9" stroke-linecap="round" stroke-linejoin="round"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                    @break
                                @case('suspended')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 9 6 6m0-6-6 6"/>
                                    @break
                                @case('plans')
                                    <rect x="2" y="5" width="20" height="14" rx="2" stroke-linecap="round" stroke-linejoin="round"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 10h20M6 15h4"/>
                                    @break
                            @endswitch
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($value, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $description }}</p>
                <span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-cyan-700 group-hover:text-cyan-900">Ouvrir <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.65fr)]">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Croissance</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-950">Nouvelles boutiques</h2>
                    <p class="mt-1 text-sm text-slate-500">Inscriptions mensuelles · six derniers mois</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $merchantRegistrations->sum('count') }} inscription(s)</span>
            </div>
            <div class="mt-7 grid h-48 grid-cols-6 items-end gap-3 sm:gap-5" role="list" aria-label="Inscriptions de marchands sur les six derniers mois">
                @foreach ($merchantRegistrations as $month)
                    <div class="flex h-full min-w-0 flex-col items-center justify-end gap-2" role="listitem" aria-label="{{ $month['label'] }} : {{ $month['count'] }} inscription(s)">
                        <span class="text-xs font-bold text-slate-700">{{ $month['count'] }}</span>
                        <div class="flex h-32 w-full items-end rounded-t-lg bg-slate-50">
                            <span class="w-full rounded-t-lg bg-gradient-to-t from-cyan-700 to-cyan-400 transition-all duration-500" style="height: {{ $month['height'] }}%" title="{{ $month['count'] }} inscription(s) en {{ $month['label'] }}"></span>
                        </div>
                        <span class="truncate text-[11px] font-medium capitalize text-slate-500">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-slate-950 p-5 text-white shadow-sm sm:p-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-300">Actions rapides</p>
            <h2 class="mt-1 text-xl font-bold">Gérer la plateforme</h2>
            <p class="mt-1 text-sm text-slate-300">Accédez directement aux opérations courantes.</p>
            <div class="mt-5 grid gap-3">
                <a href="{{ route('super-admin.merchants') }}#creation-marchand" class="flex items-center justify-between gap-3 rounded-xl bg-cyan-500 px-4 py-3 text-sm font-bold text-white transition hover:bg-cyan-400">
                    <span>Créer un marchand</span><span class="text-lg" aria-hidden="true">+</span>
                </a>
                <a href="{{ route('super-admin.merchants') }}" class="flex items-center justify-between gap-3 rounded-xl border border-white/15 bg-white/5 px-4 py-3 text-sm font-semibold text-slate-100 transition hover:bg-white/10">
                    <span>Parcourir les boutiques</span><span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('super-admin.plans') }}" class="flex items-center justify-between gap-3 rounded-xl border border-white/15 bg-white/5 px-4 py-3 text-sm font-semibold text-slate-100 transition hover:bg-white/10">
                    <span>Gérer les forfaits</span><span aria-hidden="true">→</span>
                </a>
            </div>
            @if ($pendingMerchantCount > 0)
                <a href="{{ route('super-admin.merchants') }}" class="mt-5 flex items-start gap-3 rounded-xl border border-amber-300/20 bg-amber-400/10 p-3 text-sm text-amber-100">
                    <span class="mt-0.5 text-amber-300" aria-hidden="true">!</span>
                    <span><strong>{{ $pendingMerchantCount }} demande(s)</strong> de marchand attendent une vérification.</span>
                </a>
            @else
                <p class="mt-5 rounded-xl border border-emerald-300/20 bg-emerald-400/10 p-3 text-sm text-emerald-100">Aucune inscription en attente de validation.</p>
            @endif
        </article>
    </section>

    <section aria-labelledby="recent-activity-heading" class="grid gap-6 xl:grid-cols-2">
        <div class="xl:col-span-2">
            <h2 id="recent-activity-heading" class="text-lg font-bold text-slate-950">Activité récente</h2>
            <p class="mt-1 text-sm text-slate-500">Dernières inscriptions et opérations enregistrées.</p>
        </div>
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Marchands récents</h2>
                    <p class="mt-1 text-xs text-slate-500">Dernières boutiques de votre périmètre.</p>
                </div>
                <a href="{{ route('super-admin.merchants') }}" class="text-sm font-bold text-cyan-700 hover:text-cyan-900">Voir tout →</a>
            </div>
            <div class="divide-y divide-slate-100 px-5 sm:px-6">
                @forelse ($recentMerchants as $store)
                    <a href="{{ route('super-admin.merchants.show', $store) }}" class="flex items-center justify-between gap-4 py-4 transition hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-bold text-slate-900">{{ $store->name }}</span>
                            <span class="mt-1 block truncate text-xs text-slate-500">{{ $store->user?->email ?: 'Responsable non renseigné' }} · {{ $store->created_at->format('d/m/Y') }}</span>
                            <span class="mt-1 block truncate text-xs text-slate-500">{{ $store->subscriptionPlan?->name ?: 'Aucun forfait attribué' }}</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $merchantStatusStyles[$store->status] ?? 'bg-slate-100 text-slate-700 ring-slate-500/20' }}">{{ $merchantStatusLabels[$store->status] ?? ucfirst($store->status) }}</span>
                    </a>
                @empty
                    <p class="py-10 text-center text-sm text-slate-500">Aucun marchand dans ce périmètre pour le moment.</p>
                @endforelse
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Journal de sécurité</h2>
                    <p class="mt-1 text-xs text-slate-500">Actions sensibles récentes de votre périmètre.</p>
                </div>
                <a href="{{ route('super-admin.logs') }}" class="text-sm font-bold text-cyan-700 hover:text-cyan-900">Tout voir →</a>
            </div>
            <div class="divide-y divide-slate-100 px-5 sm:px-6">
                @forelse ($recentLogs as $log)
                    <div class="flex gap-3 py-4">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-800">{{ $log->description }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $log->actor?->name ?? 'Système' }} · {{ $log->store?->name ?? 'Plateforme' }} · {{ $log->created_at->format('d/m/Y H:i') }}</span>
                        </span>
                    </div>
                @empty
                    <p class="py-10 text-center text-sm text-slate-500">Aucune action récente à afficher.</p>
                @endforelse
            </div>
        </article>
    </section>
</main>
</body>
</html>
