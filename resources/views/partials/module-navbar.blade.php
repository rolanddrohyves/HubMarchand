@php
    $store = auth()->user()->currentStore();
    $user = auth()->user();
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
    <div class="sidebar-brand flex h-24 shrink-0 items-center border-b border-slate-100 px-5">
        <a href="{{ route('accueil') }}" class="flex min-w-0 items-center gap-3">
            @if ($store->logo_path)
                <img src="{{ asset('storage/'.$store->logo_path) }}" class="sidebar-logo h-11 w-11 shrink-0 rounded-2xl border border-slate-200 object-contain" alt="{{ $store->name }}">
            @else
                <span class="sidebar-logo flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-950 text-sm font-bold text-white">
                    {{ strtoupper(substr($store->name, 0, 1)) }}
                </span>
            @endif
            <span class="min-w-0">
                <span class="sidebar-brand-name block truncate text-sm font-bold text-slate-950">{{ $store->name }}</span>
                <span class="sidebar-brand-caption mt-0.5 block text-[10px] font-bold uppercase tracking-[0.18em]">Espace marchand</span>
            </span>
        </a>
    </div>

    <nav class="sidebar-navigation flex-1 overflow-y-auto px-3 py-5">
        <p class="sidebar-section-label mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em]">Navigation</p>
        <div class="grid gap-1.5">
            @foreach ($navigationItems as $item)
                @php($active = request()->routeIs($item['pattern']))
                @php($moduleEnabled = $item['module'] === null || $store->hasModuleAccess($item['module']))
                @php($roleEnabled = $item['module'] === null || $roleAccess->canAccessModule(auth()->user(), $store, $item['module']))
                @php($ownerEnabled = ! ($item['owner_only'] ?? false) || $isStoreOwner)
                @php($aiEnabled = ! (($item['ai'] ?? false) && ! $store->subscriptionPlan?->ai_included))
                @if (! $moduleEnabled || ! $roleEnabled || ! $ownerEnabled || ! $aiEnabled)
                    <span class="sidebar-nav-item sidebar-nav-disabled flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-400" title="{{ $item['label'] }}">
                        @include('partials.nav-icon', ['icon' => $item['icon']])
                        <span>{{ $item['label'] }}</span>
                        <svg class="sidebar-lock ml-auto h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    </span>
                @else
                    <a href="{{ route($item['route']) }}" @class([
                        'sidebar-nav-item flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                        'sidebar-nav-active bg-slate-950 text-white shadow-sm' => $active,
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>
                        @include('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                        <span>{{ $item['label'] }}</span>
                        @if ($item['route'] === 'settings' && $pendingActionCount > 0)
                            <span class="sidebar-count ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $pendingActionCount }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </div>
    </nav>
    @if (auth()->user()->isSuperAdmin())
    <div class="sidebar-footer shrink-0 border-t border-slate-100 p-3">
        <a href="{{ route('super-admin.index') }}" class="sidebar-footer-link mt-2 block rounded-xl px-3 py-2.5 text-xs font-semibold">Super administration</a>
    </div>
    @endif
</aside>

<header class="desktop-topbar sticky top-0 z-30 hidden h-20 items-center justify-between gap-6 border-b border-slate-200 bg-white/90 px-6 backdrop-blur xl:px-8 lg:flex" aria-label="Actions du compte">
    <div class="topbar-workspace flex min-w-0 flex-1 items-center gap-4 xl:gap-6">
        <div class="topbar-store-context min-w-0 max-w-40">
            <p class="topbar-store-label text-[10px] font-bold uppercase tracking-[0.16em]">Boutique</p>
            <p class="topbar-store-name mt-1 truncate text-sm font-bold">{{ $store->name }}</p>
        </div>
        <form method="GET" action="{{ route('search.index') }}" role="search" class="topbar-search-form relative min-w-0 w-full max-w-2xl">
            <label for="desktop-global-search" class="sr-only">Rechercher produits, clients, ventes et factures</label>
            <svg class="topbar-search-icon pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="desktop-global-search" name="q" type="search" value="{{ request()->routeIs('search.index') ? request('q') : '' }}" required maxlength="100" placeholder="Produit, client, vente ou facture…" class="topbar-search-field h-11 w-full rounded-xl border py-2.5 pl-10 pr-12 text-sm">
            <button type="submit" class="topbar-search-submit absolute right-1.5 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg" aria-label="Lancer la recherche">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            </button>
        </form>
    </div>
    <div class="topbar-actions flex shrink-0 items-center justify-end gap-3">
    <details class="notification-dropdown relative">
        <summary class="notification-dropdown-trigger topbar-notifications relative inline-flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="Afficher les notifications{{ $unreadNotificationsCount > 0 ? ', '.$unreadNotificationsCount.' non lue(s)' : '' }}" title="Notifications">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
            @if ($unreadNotificationsCount > 0)
                <span class="topbar-notification-count absolute right-1 top-1 rounded-full px-1.5 py-0.5 text-[10px] font-bold">{{ $unreadNotificationsCount }}</span>
            @endif
        </summary>
        @include('partials.notification-panel')
    </details>
    <span class="topbar-divider h-8 w-px bg-slate-200" aria-hidden="true"></span>
    <details class="topbar-account relative" @if ($errors->profile->any()) open @endif>
        <summary class="topbar-profile flex cursor-pointer list-none items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-slate-50 [&::-webkit-details-marker]:hidden" aria-label="Profil de {{ $user->name }}">
            @if ($user->profile_photo_path)
                <img src="{{ asset('storage/'.$user->profile_photo_path) }}" class="topbar-avatar h-9 w-9 shrink-0 rounded-full object-cover" alt="{{ $user->name }}">
            @else
                <span class="topbar-avatar flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-950 text-xs font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
            @endif
            <span class="max-w-36 min-w-0 text-left">
                <span class="topbar-user-name block truncate text-xs font-bold text-slate-800">{{ $user->name }}</span>
                <span class="topbar-user-role mt-0.5 block truncate text-[11px] text-slate-500">{{ $isStoreOwner ? 'Propriétaire' : $roleAccess->roleLabel($user->role) }}</span>
            </span>
            <svg class="topbar-chevron h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
        </summary>
        <div class="topbar-account-panel absolute right-0 top-14 z-50 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl">
            <div class="flex items-center gap-3">
                @if ($user->profile_photo_path)
                    <img src="{{ asset('storage/'.$user->profile_photo_path) }}" class="h-12 w-12 shrink-0 rounded-full object-cover" alt="{{ $user->name }}">
                @else
                    <span class="topbar-avatar flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-slate-950 text-sm font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-slate-900">{{ $user->name }}</p>
                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $user->email }}</p>
                </div>
            </div>
            <dl class="mt-4 grid gap-2 border-t border-slate-100 pt-3 text-xs">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Rôle</dt><dd class="text-right font-semibold text-slate-800">{{ $isStoreOwner ? 'Propriétaire' : $roleAccess->roleLabel($user->role) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Boutique</dt><dd class="truncate text-right font-semibold text-slate-800">{{ $store->name }}</dd></div>
            </dl>
            @if (session('profile-status'))
                <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700" role="status">{{ session('profile-status') }}</p>
            @endif
            <details class="topbar-profile-edit mt-4 border-t border-slate-100 pt-3" @if ($errors->profile->any()) open @endif>
                <summary class="cursor-pointer list-none text-xs font-bold text-cyan-700 [&::-webkit-details-marker]:hidden">Modifier mes informations</summary>
                @if ($errors->profile->any())
                    <ul class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700" role="alert">
                        @foreach ($errors->profile->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-3 grid gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="desktop-profile-name" class="mb-1 block text-xs font-semibold text-slate-600">Nom</label>
                        <input id="desktop-profile-name" name="name" type="text" required maxlength="255" value="{{ old('name', $user->name) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="desktop-profile-email" class="mb-1 block text-xs font-semibold text-slate-600">E-mail</label>
                        <input id="desktop-profile-email" name="email" type="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="desktop-profile-photo" class="mb-1 block text-xs font-semibold text-slate-600">Photo de profil</label>
                        <input id="desktop-profile-photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700">
                        <p class="mt-1 text-[10px] text-slate-500">JPG, PNG ou WEBP · 2 Mo · 1 200 px maximum</p>
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white hover:bg-slate-800">Enregistrer les modifications</button>
                </form>
            </details>
            @if ($isStoreOwner)
                <a href="{{ route('settings') }}" class="mt-2 block rounded-lg px-2 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Paramètres de la boutique</a>
            @endif
        </div>
    </details>
    <a href="{{ route('logout') }}" class="topbar-logout inline-flex h-10 w-10 items-center justify-center rounded-xl text-red-600 hover:bg-red-50" aria-label="Déconnexion" title="Déconnexion">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
    </a>
    </div>
</header>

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
            <details class="notification-dropdown relative">
                <summary class="notification-dropdown-trigger topbar-notifications relative inline-flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="Afficher les notifications{{ $unreadNotificationsCount > 0 ? ', '.$unreadNotificationsCount.' non lue(s)' : '' }}" title="Notifications">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                    @if ($unreadNotificationsCount > 0)
                        <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-cyan-500 ring-2 ring-white"></span>
                    @endif
                </summary>
                @include('partials.notification-panel')
            </details>
            <details class="relative" @if ($errors->profile->any()) open @endif>
                <summary class="flex cursor-pointer list-none items-center rounded-xl border border-slate-200 p-2.5 text-slate-700 [&::-webkit-details-marker]:hidden" aria-label="Ouvrir le menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </summary>
                <div class="mobile-nav-panel absolute right-0 top-14 max-h-[calc(100dvh-5rem)] w-[min(20rem,calc(100vw-2rem))] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div class="grid gap-1">
                        @foreach ($navigationItems as $item)
                            @php($active = request()->routeIs($item['pattern']))
                            @php($moduleEnabled = $item['module'] === null || $store->hasModuleAccess($item['module']))
                            @php($roleEnabled = $item['module'] === null || $roleAccess->canAccessModule(auth()->user(), $store, $item['module']))
                            @php($ownerEnabled = ! ($item['owner_only'] ?? false) || $isStoreOwner)
                            @php($aiEnabled = ! (($item['ai'] ?? false) && ! $store->subscriptionPlan?->ai_included))
                            @if (! $moduleEnabled || ! $roleEnabled || ! $ownerEnabled || ! $aiEnabled)
                                <span class="mobile-nav-item flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-400">
                                    @include('partials.nav-icon', ['icon' => $item['icon']])
                                    {{ $item['label'] }}
                                </span>
                            @else
                                <a href="{{ route($item['route']) }}" @class([
                                    'mobile-nav-item flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold',
                                    'mobile-nav-active bg-slate-950 text-white' => $active,
                                    'text-slate-700 hover:bg-slate-50' => ! $active,
                                ]) @if ($active) aria-current="page" @endif>
                                    @include('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                                    {{ $item['label'] }}
                                    @if ($item['route'] === 'settings' && $pendingActionCount > 0)
                                        <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $pendingActionCount }}</span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                    <div class="mobile-account mt-2 border-t border-slate-100 px-2 pt-3">
                        <div class="flex items-center gap-3 px-2">
                            @if ($user->profile_photo_path)
                                <img src="{{ asset('storage/'.$user->profile_photo_path) }}" class="mobile-account-avatar h-9 w-9 shrink-0 rounded-xl object-cover" alt="{{ $user->name }}">
                            @else
                                <span class="mobile-account-avatar flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-xs font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="mobile-account-name block truncate text-sm font-bold">{{ $user->name }}</span>
                                <span class="mobile-account-role mt-0.5 block text-xs">{{ $isStoreOwner ? 'Propriétaire' : $roleAccess->roleLabel($user->role) }}</span>
                            </span>
                        </div>
                        <dl class="mt-3 grid gap-1 px-2 text-xs">
                            <div class="flex justify-between gap-3"><dt class="mobile-account-role">E-mail</dt><dd class="mobile-account-name truncate">{{ $user->email }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="mobile-account-role">Boutique</dt><dd class="mobile-account-name truncate">{{ $store->name }}</dd></div>
                        </dl>
                        @if (session('profile-status'))
                            <p class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700" role="status">{{ session('profile-status') }}</p>
                        @endif
                        <details class="mobile-profile-edit mt-3 border-t border-slate-100 px-2 pt-3" @if ($errors->profile->any()) open @endif>
                            <summary class="cursor-pointer list-none text-xs font-bold text-cyan-700 [&::-webkit-details-marker]:hidden">Modifier mes informations</summary>
                            @if ($errors->profile->any())
                                <ul class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700" role="alert">
                                    @foreach ($errors->profile->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-3 grid gap-2">
                                @csrf
                                @method('PUT')
                                <label for="mobile-profile-name" class="sr-only">Nom</label>
                                <input id="mobile-profile-name" name="name" type="text" required maxlength="255" value="{{ old('name', $user->name) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <label for="mobile-profile-email" class="sr-only">E-mail</label>
                                <input id="mobile-profile-email" name="email" type="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <label for="mobile-profile-photo" class="text-xs font-semibold text-slate-600">Photo de profil · JPG, PNG ou WEBP (2 Mo max.)</label>
                                <input id="mobile-profile-photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700">
                                <button type="submit" class="rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white">Enregistrer les modifications</button>
                            </form>
                        </details>
                    </div>
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('super-admin.index') }}" class="mobile-nav-item mt-2 block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Super administration</a>
                    @endif
                    <a href="{{ route('logout') }}" class="mobile-nav-logout mt-2 flex h-10 w-full items-center justify-center rounded-xl border-t border-slate-100 text-red-600 hover:bg-red-50" aria-label="Déconnexion" title="Déconnexion">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    </a>
                </div>
            </details>
        </div>
    </div>
    <div class="mobile-global-search px-4 pb-3">
        <form method="GET" action="{{ route('search.index') }}" role="search" class="relative">
            <label for="mobile-global-search-input" class="sr-only">Rechercher produits, clients, ventes et factures</label>
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cyan-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="mobile-global-search-input" name="q" type="search" value="{{ request()->routeIs('search.index') ? request('q') : '' }}" required maxlength="100" placeholder="Rechercher dans la boutique…" class="w-full rounded-xl border border-white/15 bg-white/10 py-2.5 pl-10 pr-4 text-sm text-white placeholder:text-slate-400 focus:border-white/30 focus:outline-none focus:ring-2 focus:ring-white/15">
        </form>
    </div>
</nav>
@include('messages.widget')
