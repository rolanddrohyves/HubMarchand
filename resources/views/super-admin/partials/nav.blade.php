@php
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $navigationItems = [
        ['route' => 'super-admin.index', 'pattern' => 'super-admin.index', 'label' => 'Vue d’ensemble', 'icon' => 'dashboard'],
        ['route' => 'super-admin.merchants', 'pattern' => 'super-admin.merchants*', 'label' => 'Marchands', 'icon' => 'merchants'],
        ['route' => 'super-admin.plans', 'pattern' => 'super-admin.plans*', 'label' => 'Forfaits', 'icon' => 'plans'],
        ['route' => 'super-admin.logs', 'pattern' => 'super-admin.logs', 'label' => 'Journal de sécurité', 'icon' => 'logs'],
    ];

    if ($isSuperAdmin) {
        $navigationItems[] = ['route' => 'super-admin.activity', 'pattern' => 'super-admin.activity*', 'label' => 'Activité des boutiques', 'icon' => 'logs'];
        $navigationItems[] = ['route' => 'super-admin.product-deletion-requests', 'pattern' => 'super-admin.product-deletion-requests*', 'label' => 'Demandes de suppression', 'icon' => 'requests'];
        $navigationItems[] = ['route' => 'notifications.index', 'pattern' => 'notifications.*', 'label' => 'Notifications', 'icon' => 'notifications'];
        $navigationItems[] = ['route' => 'super-admin.subscriptions', 'pattern' => 'super-admin.subscriptions*', 'label' => 'Abonnements', 'icon' => 'subscriptions'];
        $navigationItems[] = ['route' => 'super-admin.messages', 'pattern' => 'super-admin.messages*', 'label' => 'Messages', 'icon' => 'messages'];
        $navigationItems[] = ['route' => 'super-admin.settings', 'pattern' => 'super-admin.settings*', 'label' => 'Paramètres système', 'icon' => 'settings'];
        $navigationItems[] = ['route' => 'super-admin.admins', 'pattern' => 'super-admin.admins*', 'label' => 'Administrateurs', 'icon' => 'admins'];
    }
@endphp

<aside class="super-admin-sidebar fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-slate-800 bg-slate-950 text-white lg:flex" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    <a href="{{ route('super-admin.index') }}" class="flex min-h-20 items-center gap-3 border-b border-white/10 px-6">
        @if ($systemSettings->logo_path)
            <img src="{{ asset('storage/'.$systemSettings->logo_path) }}" class="h-10 w-10 rounded-xl bg-white object-contain p-1" alt="{{ $systemSettings->name }}">
        @else
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-500 text-lg font-black text-white">H</span>
        @endif
        <span class="min-w-0">
            <span class="block truncate text-sm font-black uppercase tracking-[0.12em]">{{ $systemSettings->name }}</span>
            <span class="mt-0.5 block text-xs font-medium text-slate-400">Administration plateforme</span>
        </span>
    </a>

    <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Administration">
        <p class="px-3 pb-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Espace de gestion</p>
        <div class="grid gap-1">
            @foreach ($navigationItems as $item)
                @php($active = request()->routeIs($item['pattern']))
                <a href="{{ route($item['route']) }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-400',
                    'bg-white/10 text-cyan-200 shadow-sm' => $active,
                    'text-slate-300 hover:bg-white/5 hover:text-white' => ! $active,
                ]) @if ($active) aria-current="page" @endif>
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        @switch($item['icon'])
                            @case('dashboard')
                                <rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>
                                @break
                            @case('merchants')
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                @break
                            @case('plans')
                                <rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>
                                @break
                            @case('subscriptions')
                                <path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8l-5-5H8Z"/><path d="M14 3v6h6M8 13h8M8 17h8"/>
                                @break
                            @case('messages')
                                <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
                                @break
                            @case('logs')
                                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>
                                @break
                            @case('settings')
                                <circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 1.7Z"/>
                                @break
                            @case('admins')
                                <circle cx="9" cy="7" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M19 8v6m3-3h-6"/>
                                @break
                            @case('requests')
                                <path d="M8 6h13M8 12h13M8 18h13"/><path d="m3 6 1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2"/>
                                @break
                            @case('notifications')
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>
                                @break
                        @endswitch
                    </svg>
                    <span>{{ $item['label'] }}</span>
                    @if ($item['route'] === 'notifications.index' && $unreadNotificationsCount > 0)
                        <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white">{{ $unreadNotificationsCount }}</span>
                    @elseif ($active)
                        <span class="ml-auto h-1.5 w-1.5 rounded-full bg-cyan-300" aria-hidden="true"></span>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>
    <div class="border-t border-white/10 p-3">
        <a href="{{ route('logout') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white" aria-label="Déconnexion">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
            <span>Déconnexion</span>
        </a>
    </div>
</aside>

<header class="super-admin-main sticky top-0 z-30 mx-auto hidden min-h-16 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6 lg:flex lg:px-8">
    <div class="flex items-center gap-2 text-sm">
        <span class="font-semibold text-slate-900">Console Super Admin</span>
        <span class="hidden text-slate-300 sm:inline" aria-hidden="true">/</span>
        <span class="hidden text-slate-500 sm:inline">{{ $systemSettings->name }}</span>
    </div>
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-cyan-100 text-sm font-bold text-cyan-800 ring-2 ring-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="min-w-0">
            <span class="block max-w-48 truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</span>
            <span class="block text-xs text-slate-500">{{ $isSuperAdmin ? 'Super administrateur' : 'Administrateur délégué' }}</span>
        </span>
    </div>
</header>

<nav class="sticky top-0 z-40 border-b border-slate-800 bg-slate-950 text-white lg:hidden" aria-label="Administration mobile">
    <div class="flex min-h-16 items-center justify-between gap-3 px-4 py-2">
        <a href="{{ route('super-admin.index') }}" class="flex min-w-0 items-center gap-2">
            @if ($systemSettings->logo_path)
                <img src="{{ asset('storage/'.$systemSettings->logo_path) }}" class="h-9 w-9 rounded-lg bg-white object-contain p-1" alt="{{ $systemSettings->name }}">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-500 text-sm font-black text-white" aria-hidden="true">H</span>
            @endif
            <span class="truncate text-sm font-black uppercase tracking-[0.1em]">{{ $systemSettings->name }} <span class="text-slate-400">Admin</span></span>
        </a>
        <details class="relative">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-700 px-3 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-400 [&::-webkit-details-marker]:hidden">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                Menu
            </summary>
            <div class="absolute right-0 top-full z-50 mt-2 w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-slate-700 bg-slate-950 p-2 shadow-xl">
                <div class="grid gap-1">
                    @foreach ($navigationItems as $item)
                        @php($active = request()->routeIs($item['pattern']))
                        <a href="{{ route($item['route']) }}" @class([
                            'flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-400',
                            'bg-white/10 text-cyan-200' => $active,
                            'text-slate-200 hover:bg-white/5 hover:text-white' => ! $active,
                        ]) @if ($active) aria-current="page" @endif>
                            <span>{{ $item['label'] }}</span>
                            @if ($item['route'] === 'notifications.index' && $unreadNotificationsCount > 0)
                                <span class="rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white">{{ $unreadNotificationsCount }}</span>
                            @elseif ($active)
                                <span class="h-1.5 w-1.5 rounded-full bg-cyan-300" aria-hidden="true"></span>
                            @endif
                        </a>
                    @endforeach
                    <a href="{{ route('logout') }}" class="flex h-10 items-center justify-center rounded-xl text-rose-300 hover:bg-rose-400/10" aria-label="Déconnexion" title="Déconnexion">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    </a>
                </div>
            </div>
        </details>
    </div>
</nav>
@include('messages.widget')
