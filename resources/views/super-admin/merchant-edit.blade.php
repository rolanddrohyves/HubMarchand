<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier {{ $store->name }} · Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-cyan-700">Gestion du marchand</p>
            <h1 class="mt-2 text-3xl font-bold">Modifier {{ $store->name }}</h1>
        </header>
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('super-admin.merchants.update', $store) }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold">Responsable
                    <input name="name" required value="{{ old('name', $store->user?->name) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                </label>
                <label class="text-sm font-semibold">Email
                    <input name="email" required type="email" value="{{ old('email', $store->user?->email) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                </label>
                <label class="text-sm font-semibold">Nom de la boutique
                    <input name="store_name" required value="{{ old('store_name', $store->name) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                </label>
                <label class="text-sm font-semibold">Nouveau mot de passe
                    <input name="password" type="password" minlength="8" placeholder="Laisser vide pour conserver" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                </label>
                @if($canManageSubscriptions)
                    <label class="text-sm font-semibold">Forfait
                        <select name="plan_id" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected($store->subscription_plan_id === $plan->id)>{{ $plan->name }} · {{ number_format($plan->monthly_price, 0, ',', ' ') }} FCFA/mois</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Fin de l'abonnement
                        <input name="subscription_ends_at" type="date" value="{{ old('subscription_ends_at', $store->subscription_ends_at?->format('Y-m-d')) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                    </label>
                @else
                    <div class="text-sm font-semibold">
                        Forfait
                        <p class="mt-1 rounded-xl border border-slate-300 px-3 py-3 font-normal">{{ $store->subscriptionPlan?->name ?? 'Aucun forfait' }}</p>
                    </div>
                    <div class="text-sm font-semibold">
                        Fin de l'abonnement
                        <p class="mt-1 rounded-xl border border-slate-300 px-3 py-3 font-normal">{{ $store->subscription_ends_at?->format('d/m/Y') ?? 'Non définie' }}</p>
                        <p class="mt-1 text-xs font-normal text-slate-500">Seul le super administrateur peut gérer les abonnements.</p>
                    </div>
                @endif
            </div>
            <div class="flex justify-end gap-3">
                <a href="{{ route('super-admin.merchants.show', $store) }}" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700">Annuler</a>
                <button class="rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white">Enregistrer</button>
            </div>
        </form>
    </main>
</body>
</html>
