<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrateurs · HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @php($selectedStoreIds = is_array(old('store_ids')) ? old('store_ids') : [])

        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Accès délégués</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Administrateurs plateforme</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Attribuez à chaque administrateur uniquement les marchands qu’il doit gérer.</p>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="create-admin-heading">
            <div class="mb-5">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Nouvel accès</p>
                <h2 id="create-admin-heading" class="mt-1 text-xl font-bold text-slate-950">Créer un administrateur délégué</h2>
                <p class="mt-1 text-sm text-slate-500">Définissez son accès puis choisissez les boutiques qu’il pourra gérer.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.admins.store') }}" class="grid gap-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Nom
                        <input name="name" required value="{{ old('name') }}" autocomplete="name" placeholder="Nom complet" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Adresse e-mail
                        <input name="email" type="email" required value="{{ old('email') }}" autocomplete="email" placeholder="nom@entreprise.com" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Mot de passe temporaire
                        <input name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="8 caractères minimum" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal">
                    </label>
                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-600">Créer le compte</button>
                    </div>
                </div>
                <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <legend class="px-1 text-sm font-semibold text-slate-800">Boutiques accessibles</legend>
                    @forelse ($stores as $store)
                        <label class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-white">
                            <input type="checkbox" name="store_ids[]" value="{{ $store->id }}" @checked(in_array($store->id, $selectedStoreIds)) class="rounded border-slate-300 text-cyan-700 focus:ring-cyan-600">
                            <span class="min-w-0"><span class="block font-medium">{{ $store->name }}</span><span class="block truncate text-xs text-slate-500">{{ $store->user?->email }}</span></span>
                        </label>
                    @empty
                        <p class="py-3 text-sm text-slate-500">Aucune boutique n’est disponible pour l’instant.</p>
                    @endforelse
                </fieldset>
            </form>
        </section>

        <section class="space-y-4" aria-label="Administrateurs délégués">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Administrateurs existants</h2>
                    <p class="mt-1 text-sm text-slate-500">Gérez le périmètre d’accès de chaque compte.</p>
                </div>
                <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">{{ $admins->count() }} compte(s)</span>
            </div>
            @forelse ($admins as $admin)
                <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-cyan-100 text-sm font-bold text-cyan-800">{{ strtoupper(substr($admin->name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <h3 class="truncate font-bold text-slate-950">{{ $admin->name }}</h3>
                                <p class="truncate text-sm text-slate-500">{{ $admin->email }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('super-admin.admins.destroy', $admin) }}" onsubmit="return confirm('Supprimer cet administrateur délégué ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Supprimer l’accès</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('super-admin.admins.update', $admin) }}" class="mt-5 border-t border-slate-100 pt-5">
                        @csrf
                        @method('PUT')
                        <fieldset>
                            <legend class="mb-3 text-sm font-semibold text-slate-800">Boutiques attribuées <span class="font-normal text-slate-500">({{ $admin->assignedStores->count() }})</span></legend>
                            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @forelse ($stores as $store)
                                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 transition hover:border-cyan-200 hover:bg-cyan-50/50">
                                        <input type="checkbox" name="store_ids[]" value="{{ $store->id }}" @checked($admin->assignedStores->contains($store->id)) class="rounded border-slate-300 text-cyan-700 focus:ring-cyan-600">
                                        <span class="min-w-0 truncate">{{ $store->name }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-500">Aucune boutique disponible.</p>
                                @endforelse
                            </div>
                        </fieldset>
                        <div class="mt-4 flex justify-end">
                            <button type="submit" class="rounded-xl bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700">Enregistrer le périmètre</button>
                        </div>
                    </form>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <p class="font-semibold text-slate-800">Aucun administrateur délégué</p>
                    <p class="mt-1 text-sm text-slate-500">Les comptes créés apparaîtront ici pour la gestion de leurs accès.</p>
                </div>
            @endforelse
        </section>
    </main>
</body>
</html>
