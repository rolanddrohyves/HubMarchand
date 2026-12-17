@php
    $store = auth()->user()->currentStore();
    $roleAccess = app(\App\Services\StoreRoleAccess::class);
    $isStoreOwner = $roleAccess->isOwner(auth()->user(), $store);
    $pendingActionCount = $isStoreOwner
        ? $store->actionRequests()->where('status', 'pending')->count()
        : 0;
    $navigationItems = [
        ['label' => 'Accueil', 'route' => 'accueil', 'pattern' => 'accueil', 'module' => null, 'icon' => 'home'],
        ['label' => 'Stock', 'route' => 'inventory.index', 'pattern' => 'inventory.*', 'module' => 'stock', 'icon' => 'stock'],
        ['label' => 'Caisse', 'route' => 'pos.index', 'pattern' => 'pos.*', 'module' => 'pos', 'icon' => 'pos'],
        ['label' => 'Clients', 'route' => 'customers.index', 'pattern' => 'customers.*', 'module' => 'crm', 'icon' => 'users'],
        ['label' => 'Rapports', 'route' => 'analytics.index', 'pattern' => 'analytics.*', 'module' => 'analytics', 'icon' => 'chart'],
        ['label' => 'Livraisons', 'route' => 'delivery.index', 'pattern' => 'delivery.*', 'module' => 'delivery', 'icon' => 'delivery'],
        ['label' => 'Facturation', 'route' => 'billing.index', 'pattern' => 'billing.*', 'module' => 'invoice', 'icon' => 'invoice'],
        ['label' => 'Boutique en ligne', 'route' => 'ecommerce.index', 'pattern' => 'ecommerce.*', 'module' => 'shop', 'icon' => 'shop'],
        ['label' => 'Assistant', 'route' => 'copilot.index', 'pattern' => 'copilot.*', 'module' => 'copilot', 'icon' => 'sparkles', 'ai' => true],
        ['label' => 'Abonnement', 'route' => 'subscription.index', 'pattern' => 'subscription.*', 'module' => null, 'icon' => 'invoice', 'owner_only' => true],
        ['label' => 'Messages', 'route' => 'merchant-messages.index', 'pattern' => 'merchant-messages.*', 'module' => null, 'icon' => 'messages', 'owner_only' => true],
        ['label' => 'Paramètres', 'route' => 'settings', 'pattern' => 'settings*', 'module' => null, 'icon' => 'settings', 'owner_only' => true],
    ];
@endphp

<aside class="desktop-sidebar fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex" aria-label="Navigation principale" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    <div class="flex h-20 items-center border-b border-slate-100 px-5">
        <a href="{{ route('accueil') }}" class="flex min-w-0 items-center gap-3">
            @if ($store->logo_path)
                <img src="{{ asset('storage/'.$store->logo_path) }}" class="h-10 w-10 rounded-xl border border-slate-200 object-contain" alt="{{ $store->name }}">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-white">
                    {{ strtoupper(substr($store->name, 0, 1)) }}
                </span>
            @endif
            <span class="truncate text-sm font-bold text-slate-950">{{ $store->name }}</span>
        </a>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
        <div class="grid gap-1">
            @foreach ($navigationItems as $item)
                @php($active = request()->routeIs($item['pattern']))
                @php($moduleEnabled = $item['module'] === null || $store->hasModuleAccess($item['module']))
                @php($roleEnabled = $item['module'] === null || $roleAccess->canAccessModule(auth()->user(), $store, $item['module']))
                @php($ownerEnabled = ! ($item['owner_only'] ?? false) || $isStoreOwner)
                @php($aiEnabled = ! (($item['ai'] ?? false) && ! $store->subscriptionPlan?->ai_included))
                @if (! $moduleEnabled || ! $roleEnabled || ! $ownerEnabled || ! $aiEnabled)
                    <span class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-400" title="{{ $item['label'] }}">
                        @include('partials.nav-icon', ['icon' => $item['icon']])
                        <span>{{ $item['label'] }}</span>
                        <svg class="ml-auto h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    </span>
                @else
                    <a href="{{ route($item['route']) }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                        'bg-slate-950 text-white shadow-sm' => $active,
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>
                        @include('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                        <span>{{ $item['label'] }}</span>
                        @if ($item['route'] === 'settings' && $pendingActionCount > 0)
                            <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $pendingActionCount }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </div>
    </nav>
    <div class="border-t border-slate-100 p-3">
        <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
            Notifications
            @if (auth()->user()->unreadNotifications()->exists())
                <span class="ml-auto h-2 w-2 rounded-full bg-cyan-500"></span>
            @endif
        </a>
        @if ($isStoreOwner)
        <a href="{{ route('settings') }}" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                <span class="block text-xs text-slate-500">Mon compte</span>
            </span>
        </a>
        @else
        <div class="mt-1 flex items-center gap-3 px-3 py-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                <span class="block text-xs text-slate-500">{{ $roleAccess->roleLabel(auth()->user()->role) }}</span>
            </span>
        </div>
        @endif
        @if (auth()->user()->isSuperAdmin())
            <a href="{{ route('super-admin.index') }}" class="mt-1 block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">Super administration</a>
        @endif
        <a href="{{ route('logout') }}" class="mt-1 block rounded-xl px-3 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">Déconnexion</a>
    </div>
</aside>

<nav class="sticky top-0 z-40 border-b border-slate-200 bg-white lg:hidden" aria-label="Navigation mobile">
    <div class="flex h-16 items-center gap-3 px-4">
        <a href="{{ route('accueil') }}" class="flex min-w-0 items-center gap-2">
            @if ($store->logo_path)
                <img src="{{ asset('storage/'.$store->logo_path) }}" class="h-9 w-9 rounded-lg border border-slate-200 object-contain" alt="{{ $store->name }}">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-sm font-bold text-white">{{ strtoupper(substr($store->name, 0, 1)) }}</span>
            @endif
            <span class="truncate text-sm font-bold text-slate-950">{{ $store->name }}</span>
        </a>
        <div class="ml-auto flex items-center gap-1">
            <a href="{{ route('notifications.index') }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Notifications">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                @if (auth()->user()->unreadNotifications()->exists())
                    <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-cyan-500 ring-2 ring-white"></span>
                @endif
            </a>
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center rounded-xl border border-slate-200 p-2.5 text-slate-700 [&::-webkit-details-marker]:hidden" aria-label="Ouvrir le menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </summary>
                <div class="absolute right-0 top-14 w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div class="grid gap-1">
                        @foreach ($navigationItems as $item)
                            @php($active = request()->routeIs($item['pattern']))
                            @php($moduleEnabled = $item['module'] === null || $store->hasModuleAccess($item['module']))
                            @php($roleEnabled = $item['module'] === null || $roleAccess->canAccessModule(auth()->user(), $store, $item['module']))
                            @php($ownerEnabled = ! ($item['owner_only'] ?? false) || $isStoreOwner)
                            @php($aiEnabled = ! (($item['ai'] ?? false) && ! $store->subscriptionPlan?->ai_included))
                            @if (! $moduleEnabled || ! $roleEnabled || ! $ownerEnabled || ! $aiEnabled)
                                <span class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-400">
                                    @include('partials.nav-icon', ['icon' => $item['icon']])
                                    {{ $item['label'] }}
                                </span>
                            @else
                                <a href="{{ route($item['route']) }}" @class([
                                    'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold',
                                    'bg-slate-950 text-white' => $active,
                                    'text-slate-700 hover:bg-slate-50' => ! $active,
                                ])>
                                    @include('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                                    {{ $item['label'] }}
                                    @if ($item['route'] === 'settings' && $pendingActionCount > 0)
                                        <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $pendingActionCount }}</span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('super-admin.index') }}" class="mt-2 block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Super administration</a>
                    @endif
                    <a href="{{ route('logout') }}" class="mt-1 block rounded-xl border-t border-slate-100 px-3 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">Déconnexion</a>
                </div>
            </details>
        </div>
    </div>
</nav>
@include('messages.widget')
