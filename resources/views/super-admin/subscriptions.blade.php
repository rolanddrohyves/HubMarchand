<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes d’abonnement · Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Validation manuelle</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Demandes d’abonnement</h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-600">Vérifiez les paiements puis approuvez ou refusez les demandes. Un essai Pro approuvé dure 14 jours à partir de la validation.</p>
            <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                À vérifier avant validation
            </div>
        </header>
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-4" aria-label="Demandes d’abonnement">
            @forelse ($requests as $subscriptionRequest)
                <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 sm:p-6">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-950">{{ $subscriptionRequest->store?->name ?? 'Boutique supprimée' }}</h2>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-amber-100 text-amber-800' => $subscriptionRequest->status === 'pending',
                                    'bg-emerald-100 text-emerald-800' => $subscriptionRequest->status === 'approved',
                                    'bg-red-100 text-red-800' => $subscriptionRequest->status === 'rejected',
                                ])>{{ ['pending' => 'En attente', 'approved' => 'Approuvée', 'rejected' => 'Refusée'][$subscriptionRequest->status] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-slate-600">{{ $subscriptionRequest->store?->user?->name }} · {{ $subscriptionRequest->store?->user?->email }}</p>
                            <p class="mt-3 font-semibold text-slate-900">{{ $subscriptionRequest->plan_name_snapshot }} · {{ $subscriptionRequest->request_type === 'trial' ? 'Essai gratuit de 14 jours' : ($subscriptionRequest->billing_cycle === 'annual' ? 'Abonnement annuel' : 'Abonnement mensuel') }}</p>
                            @if ($subscriptionRequest->amount_snapshot > 0)
                                <p class="mt-1 text-sm text-slate-700">{{ number_format($subscriptionRequest->amount_snapshot, 0, ',', ' ') }} FCFA · {{ $subscriptionRequest->payment_method === 'mobile_money' ? 'Mobile Money' : 'Carte bancaire' }} · Référence : {{ $subscriptionRequest->payment_reference }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">Demandée le {{ $subscriptionRequest->requested_at->format('d/m/Y à H:i') }}{{ $subscriptionRequest->requester ? ' par '.$subscriptionRequest->requester->name : '' }}</p>
                            @if ($subscriptionRequest->review_note)
                                <p class="mt-2 text-sm text-red-700">Motif du refus : {{ $subscriptionRequest->review_note }}</p>
                            @endif
                            @if ($subscriptionRequest->reviewer)
                                <p class="mt-1 text-xs text-slate-500">Traitée par {{ $subscriptionRequest->reviewer->name }} le {{ $subscriptionRequest->reviewed_at?->format('d/m/Y à H:i') }}</p>
                            @endif
                        </div>
                        @if ($subscriptionRequest->status === 'pending')
                            <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
                                <form method="POST" action="{{ route('super-admin.subscriptions.approve', $subscriptionRequest) }}">
                                    @csrf
                                    @method('PUT')
                                    <button class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Approuver</button>
                                </form>
                                <form method="POST" action="{{ route('super-admin.subscriptions.reject', $subscriptionRequest) }}" class="grid gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label class="sr-only" for="review-note-{{ $subscriptionRequest->id }}">Motif du refus</label>
                                    <input id="review-note-{{ $subscriptionRequest->id }}" name="review_note" maxlength="1000" placeholder="Motif facultatif" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <button class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Refuser</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <p class="font-semibold text-slate-800">Aucune demande d’abonnement</p>
                    <p class="mt-1 text-sm text-slate-500">Les nouvelles demandes apparaîtront ici pour vérification.</p>
                </div>
            @endforelse
        </section>
        {{ $requests->links() }}
    </main>
</body>
</html>
