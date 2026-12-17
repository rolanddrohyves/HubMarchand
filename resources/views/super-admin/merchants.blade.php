<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Marchands · Super Admin</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">@include('super-admin.partials.nav')
<main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
<header class="flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Comptes marchands</p><h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Répertoire des boutiques</h1><p class="mt-2 text-sm text-slate-600">Gérez les comptes, les forfaits et l’accès des marchands.</p></div>
    <div class="flex flex-wrap items-center gap-3"><span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $merchants->total() }} boutique(s)</span>@include('partials.export-actions', ['resource' => 'merchants'])</div>
</header>
@if(session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>@endif
@if(session('error'))<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>@endif
<form method="GET" action="{{ route('super-admin.merchants') }}" data-live-search class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <label class="sr-only" for="merchant-search">Rechercher un marchand</label>
    <div class="relative min-w-0 flex-1 sm:max-w-lg">
        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-4-4"/></svg>
        <input id="merchant-search" name="search" data-live-search-input type="search" value="{{ request('search') }}" placeholder="Boutique, responsable ou e-mail…" class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm">
    </div>
    <button type="submit" class="rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Rechercher</button>
    @if(request()->filled('search'))
        <a href="{{ route('super-admin.merchants') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Effacer la recherche</a>
    @endif
</form>
<section id="creation-marchand" class="scroll-mt-24 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Nouvelle boutique</p>
    <h2 class="mt-1 text-xl font-bold text-slate-950">Créer un compte marchand</h2>
    <p class="mt-1 text-sm text-slate-600">La création ne déclenche pas d’essai. Le marchand pourra le demander depuis son espace ; vous validerez ensuite la demande.</p>
    <form method="POST" action="{{ route('super-admin.merchants.store') }}" class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @csrf
        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Responsable<input name="name" required value="{{ old('name') }}" placeholder="Nom du responsable" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900"></label>
        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Adresse e-mail<input name="email" required type="email" value="{{ old('email') }}" placeholder="Email de connexion" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900"></label>
        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Mot de passe temporaire<input name="password" required type="password" minlength="8" placeholder="8 caractères minimum" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900"></label>
        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Nom de la boutique<input name="store_name" required value="{{ old('store_name') }}" placeholder="Nom de la boutique" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900"></label>
        <div class="flex items-end"><button class="min-w-0 w-full rounded-xl bg-cyan-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Créer le compte marchand</button></div>
    </form>
</section>
<div class="flex flex-wrap items-end justify-between gap-2">
    <div><h2 class="text-lg font-bold text-slate-950">Boutiques enregistrées</h2><p class="mt-1 text-sm text-slate-500">Consultez et gérez les accès des marchands.</p></div>
    <span class="text-xs text-slate-500">Page {{ $merchants->currentPage() }} sur {{ max(1, $merchants->lastPage()) }}</span>
</div>
<div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full min-w-[1100px] text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-5 py-4">Boutique</th>
                <th class="px-5 py-4">Propriétaire</th>
                <th class="px-5 py-4">Forfait</th>
                <th class="px-5 py-4">Inscription</th>
                <th class="px-5 py-4">État</th>
                <th class="px-5 py-4">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($merchants as $store)
                <tr class="transition hover:bg-slate-50">
                    <td class="px-5 py-4 font-semibold text-slate-900">{{ $store->name }}</td>
                    <td class="px-5 py-4">{{ $store->user?->email }}</td>
                    <td class="px-5 py-4">
                        <form method="POST" action="{{ route('super-admin.merchants.plan', $store) }}">
                            @csrf
                            @method('PUT')
                            <label class="sr-only" for="plan-{{ $store->id }}">Forfait de {{ $store->name }}</label>
                            <select id="plan-{{ $store->id }}" name="plan_id" required onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                @if($store->subscription_plan_id && !$store->subscriptionPlan?->is_active)
                                    <option value="" selected disabled>{{ $store->subscriptionPlan?->name ?? 'Forfait indisponible' }} (inactif)</option>
                                @elseif(!$store->subscription_plan_id)
                                    <option value="" selected disabled>Attribuer un forfait</option>
                                @endif
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected($store->subscription_plan_id === $plan->id)>{{ $plan->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="px-5 py-4 text-slate-500">{{ $store->created_at->format('d/m/Y') }}</td>
                    <td class="px-5 py-4">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $store->status === 'pending' ? 'bg-amber-50 text-amber-800 ring-amber-600/20' : ($store->hasActiveSubscription() ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/20' : 'bg-rose-50 text-rose-800 ring-rose-600/20') }}">
                            {{ $store->status === 'pending' ? 'En attente' : ($store->hasActiveSubscription() ? 'Autorisé' : 'Bloqué') }}
                        </span>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('super-admin.merchants.show', $store) }}" title="Voir le marchand" aria-label="Voir le marchand" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-cyan-700 transition hover:bg-cyan-50 hover:text-cyan-900 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12s-3.5 6.25-9.75 6.25S2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                                <span class="sr-only">Voir</span>
                            </a>
                            <a href="{{ route('super-admin.merchants.edit', $store) }}" title="Modifier le marchand" aria-label="Modifier le marchand" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-slate-500">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75-.75 4.5 4.5-.75L19.5 8.25a2.12 2.12 0 0 0-3-3L5.25 16.5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m14.75 6.75 2.5 2.5"/></svg>
                                <span class="sr-only">Modifier</span>
                            </a>
                            <form method="POST" action="{{ route('super-admin.merchants.destroy', $store) }}" onsubmit="return confirm('Supprimer définitivement ce compte marchand et sa boutique ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Supprimer le marchand" aria-label="Supprimer le marchand" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-700 transition hover:bg-red-50 hover:text-red-900 focus:outline-none focus:ring-2 focus:ring-red-500">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5h16M9.25 7.5V5.75A1.75 1.75 0 0 1 11 4h2a1.75 1.75 0 0 1 1.75 1.75V7.5m-9 0 .75 12.5h11L18.25 7.5M10 11v5.5m4-5.5v5.5"/></svg>
                                    <span class="sr-only">Supprimer</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('super-admin.merchants.toggle', $store) }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" title="{{ $store->status === 'active' ? 'Suspendre le marchand' : ($store->status === 'pending' ? 'Valider le marchand' : 'Réactiver le marchand') }}" aria-label="{{ $store->status === 'active' ? 'Suspendre le marchand' : ($store->status === 'pending' ? 'Valider le marchand' : 'Réactiver le marchand') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg transition focus:outline-none focus:ring-2 {{ $store->status === 'active' ? 'text-orange-700 hover:bg-orange-50 hover:text-orange-900 focus:ring-orange-500' : 'text-green-700 hover:bg-green-50 hover:text-green-900 focus:ring-green-500' }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        @if($store->status === 'active')
                                            <rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/>
                                        @else
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8 5 10 7-10 7V5Z"/>
                                        @endif
                                    </svg>
                                    <span class="sr-only">{{ $store->status === 'active' ? 'Suspendre' : ($store->status === 'pending' ? 'Valider' : 'Réactiver') }}</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-12 text-center"><p class="font-semibold text-slate-800">Aucun marchand trouvé</p><p class="mt-1 text-sm text-slate-500">Essayez une autre recherche ou créez un nouveau compte.</p></td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pt-1">{{ $merchants->links() }}</div>
</main>
</body>
</html>
