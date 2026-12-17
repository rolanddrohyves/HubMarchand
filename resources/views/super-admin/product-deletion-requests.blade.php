<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes de suppression · Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif

        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Demandes des marchands</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Suppression d’articles avec historique</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Le marchand doit demander le retrait d’un article ayant des opérations. Vous pouvez traiter sa demande depuis cet espace, sans vous connecter à sa boutique.</p>
        </header>

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Demandes en attente">
            @forelse ($productDeletionRequests as $actionRequest)
                <article class="grid gap-4 border-b border-slate-100 p-5 last:border-b-0 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-bold text-slate-950">{{ $actionRequest->subject_label }}</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Boutique : <span class="font-semibold">{{ $actionRequest->store->name }}</span>
                                · Marchand : {{ $actionRequest->requester->name }}
                                · {{ $actionRequest->created_at->format('d/m/Y à H:i') }}
                            </p>
                            <p class="mt-2 text-sm text-slate-700"><span class="font-semibold">Motif :</span> {{ $actionRequest->reason }}</p>
                            <p class="mt-2 text-sm text-slate-500">L’article sera retiré du catalogue. Ses ventes, mouvements et autres opérations resteront consultables.</p>
                        </div>
                        <a href="{{ route('super-admin.merchants.show', $actionRequest->store) }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900">Fiche du marchand</a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('super-admin.product-deletion-requests.approve', $actionRequest) }}" onsubmit="return confirm('Retirer cet article du catalogue en conservant son historique ?')">
                            @csrf
                            <button type="submit" class="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800">Approuver et retirer l’article</button>
                        </form>
                        <form method="POST" action="{{ route('super-admin.product-deletion-requests.reject', $actionRequest) }}" onsubmit="return confirm('Refuser cette demande ? L’article restera dans le catalogue.')">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Refuser la demande</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="px-6 py-12 text-center text-sm text-slate-500">Aucune demande de suppression en attente.</p>
            @endforelse
        </section>

        {{ $productDeletionRequests->links() }}
    </main>
</body>
</html>
