<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outils de gestion - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    @php
        $modules = [
            ['name' => 'Gestion du stock', 'description' => 'Suivez les quantités disponibles et les produits à recommander.', 'icon' => 'stock', 'route' => 'inventory.index'],
            ['name' => 'Caisse', 'description' => 'Enregistrez vos ventes et les paiements reçus en boutique.', 'icon' => 'pos', 'route' => 'pos.index'],
            ['name' => 'Ventes et résultats', 'description' => 'Consultez vos ventes, vos dépenses et les produits à réapprovisionner.', 'icon' => 'analytics', 'route' => 'analytics.index'],
            ['name' => 'Boutique en ligne', 'description' => 'Choisissez les produits à vendre en ligne et suivez les commandes.', 'icon' => 'shop', 'route' => 'ecommerce.index'],
            ['name' => 'Clients et fidélité', 'description' => 'Retrouvez les coordonnées, les achats et les paiements de vos clients.', 'icon' => 'crm', 'route' => 'customers.index'],
            ['name' => 'Livraisons', 'description' => 'Préparez les commandes, choisissez un livreur et suivez les versements.', 'icon' => 'delivery', 'route' => 'delivery.index'],
            ['name' => 'Devis et factures', 'description' => 'Créez des devis et factures, puis suivez les paiements de vos clients professionnels.', 'icon' => 'invoice', 'route' => 'billing.index'],
            ['name' => 'Assistant du commerçant', 'description' => 'Rédigez des textes pour vos produits et repérez les actions utiles à votre activité.', 'icon' => 'copilot', 'route' => 'copilot.index'],
            ['name' => 'Paramètres', 'description' => 'Configurez votre boutique et gérez votre équipe.', 'icon' => 'settings', 'route' => 'settings'],
        ];
    @endphp
    @php($hasAiAccess = $store->subscriptionPlan?->ai_included === true)
    @php($isModuleLocked = fn (array $module): bool => $module['icon'] !== 'settings' && (! $store->hasModuleAccess($module['icon']) || ($module['icon'] === 'copilot' && ! $hasAiAccess)))

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-cyan-700">{{ $store->name }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Vos outils de gestion</h1>
            <p class="mt-2 text-base text-slate-600">Tous vos outils de gestion, réunis au même endroit.</p>
        </header>

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('error') }}</div>
        @endif

        <section aria-label="Outils disponibles" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($modules as $module)
                @php($isLocked = $isModuleLocked($module))
                <article @class([
                    'group flex min-h-56 flex-col rounded-2xl border p-5 shadow-sm transition',
                    'border-slate-200 bg-white hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-md' => ! $isLocked,
                    'border-slate-200 bg-slate-100/70' => $isLocked,
                ])>
                    <div class="flex items-start justify-between gap-4">
                        <div @class([
                            'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl',
                            'bg-cyan-50 text-cyan-700' => ! $isLocked,
                            'bg-slate-200 text-slate-500' => $isLocked,
                        ])>
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @switch($module['icon'])
                                    @case('stock')
                                        <path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>
                                        @break
                                    @case('pos')
                                        <rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2"/>
                                        @break
                                    @case('analytics')
                                        <path d="M4 19V5m0 14h17"/><path d="M8 16v-5m5 5V7m5 9v-8"/>
                                        @break
                                    @case('shop')
                                        <path d="M3 10h18l-1.5-6h-15L3 10Z"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/>
                                        @break
                                    @case('crm')
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                        @break
                                    @case('delivery')
                                        <path d="M3 6h11v12H3z"/><path d="M14 10h4l3 3v5h-7"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>
                                        @break
                                    @case('invoice')
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/>
                                        @break
                                    @case('copilot')
                                        <path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z"/><path d="m19 14 1 2.5 2 1-2 1L19 21l-1-2.5-2-1 2-1 1-2.5Z"/>
                                        @break
                                    @case('settings')
                                        <path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8H16l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 1.7Z"/>
                                        @break
                                @endswitch
                            </svg>
                        </div>
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => ! $isLocked,
                            'bg-slate-200 text-slate-600' => $isLocked,
                        ])>
                            @if ($isLocked)
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                Accès restreint
                            @else
                                Disponible
                            @endif
                        </span>
                    </div>

                    <div class="mt-5 flex-1">
                        <h2 class="text-lg font-bold leading-snug text-slate-900">{{ $module['name'] }}</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $module['description'] }}</p>
                    </div>

                    @if ($isLocked)
                        <p class="mt-5 text-sm font-semibold text-slate-500">Non disponible avec votre accès actuel</p>
                    @else
                        <a href="{{ route($module['route']) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 transition group-hover:text-cyan-800">
                            Ouvrir
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                    @endif
                </article>
            @endforeach
        </section>
    </main>
</body>
</html>
