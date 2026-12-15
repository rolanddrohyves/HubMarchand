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
        <header class="flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Gestion du marchand</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Modifier {{ $store->name }}</h1>
                <p class="mt-2 text-sm text-slate-600">Mettez à jour le profil et les paramètres du compte.</p>
            </div>
            <a href="{{ route('super-admin.merchants.show', $store) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Retour à la fiche</a>
        </header>
        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('super-admin.merchants.update', $store) }}" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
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
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('super-admin.merchants.show', $store) }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700">Enregistrer les modifications</button>
            </div>
        </form>
    </main>
</body>
</html>
