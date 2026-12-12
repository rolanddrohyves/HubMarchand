<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Marchands · Super Admin</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">@include('super-admin.partials.nav')
<main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8"><header><p class="text-sm font-semibold uppercase tracking-[0.18em] text-cyan-700">Comptes marchands</p><h1 class="mt-2 text-3xl font-bold">Répertoire global des boutiques</h1><div class="mt-4">@include('partials.export-actions', ['resource' => 'merchants'])</div></header>
@if(session('status'))<div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>@endif
@if(session('error'))<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
@if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
<form method="GET" action="{{ route('super-admin.merchants') }}" class="flex flex-wrap gap-3"><label class="sr-only" for="merchant-search">Rechercher un marchand</label><input id="merchant-search" name="search" value="{{ request('search') }}" placeholder="Boutique, responsable ou email..." class="w-full max-w-md rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm"><button type="submit" class="rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">Rechercher</button>@if(request()->filled('search'))<a href="{{ route('super-admin.merchants') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Réinitialiser</a>@endif</form>
<section id="creation-marchand" class="scroll-mt-24 rounded-2xl border border-cyan-200 bg-cyan-50 p-6">
    <h2 class="text-xl font-bold text-slate-950">Créer un compte marchand</h2>
    <p class="mt-1 text-sm text-slate-600">La création ne déclenche pas d’essai. Le marchand pourra le demander depuis son espace ; vous validerez ensuite la demande.</p>
    <form method="POST" action="{{ route('super-admin.merchants.store') }}" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @csrf
        <input name="name" required value="{{ old('name') }}" placeholder="Nom du responsable" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm">
        <input name="email" required type="email" value="{{ old('email') }}" placeholder="Email de connexion" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm">
        <input name="password" required type="password" minlength="8" placeholder="Mot de passe temporaire" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm">
        <input name="store_name" required value="{{ old('store_name') }}" placeholder="Nom de la boutique" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm">
        <button class="min-w-0 rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-cyan-700">Créer le compte marchand</button>
    </form>
</section>
<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full min-w-[1100px] text-left text-sm">
        <thead class="border-b bg-slate-50 text-xs uppercase text-slate-500">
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
                <tr>
                    <td class="px-5 py-4 font-semibold">{{ $store->name }}</td>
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
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $store->status === 'pending' ? 'bg-amber-100 text-amber-700' : ($store->hasActiveSubscription() ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">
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
                    <td colspan="6" class="px-5 py-8 text-center text-slate-500">Aucun marchand trouvé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $merchants->links() }}
</main>
</body>
</html>
