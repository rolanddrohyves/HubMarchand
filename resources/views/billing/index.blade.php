<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturation - {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')

    @php
        $typeLabels = [
            'quote' => 'Devis',
            'proforma' => 'Facture pro forma',
            'invoice' => 'Facture',
            'credit_note' => 'Avoir',
        ];
        $statusLabels = [
            'draft' => 'Brouillon',
            'sent' => 'Transmis',
            'accepted' => 'Accepté',
            'converted' => 'Facturé',
            'partially_paid' => 'Partiellement réglée',
            'paid' => 'Réglée',
            'cancelled' => 'Annulée',
        ];
        $statusStyles = [
            'draft' => 'border-slate-200 bg-slate-100 text-slate-700',
            'sent' => 'border-blue-200 bg-blue-50 text-blue-800',
            'accepted' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'converted' => 'border-violet-200 bg-violet-50 text-violet-800',
            'partially_paid' => 'border-amber-200 bg-amber-50 text-amber-800',
            'paid' => 'border-green-200 bg-green-50 text-green-800',
            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-800',
        ];
        $documentTabs = [
            ['label' => 'Tous', 'type' => null],
            ['label' => 'Factures', 'type' => 'invoice'],
            ['label' => 'Devis', 'type' => 'quote'],
            ['label' => 'Pro forma', 'type' => 'proforma'],
            ['label' => 'Avoirs', 'type' => 'credit_note'],
        ];
        $canCreateDocument = $customers->isNotEmpty() && $products->isNotEmpty();
        $oldItems = old('items');
        $oldItems = is_array($oldItems) && $oldItems !== []
            ? $oldItems
            : [['product_id' => '', 'quantity' => 1, 'discount_percent' => 0]];
    @endphp

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-7 sm:px-6 lg:px-8">
        <header class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-cyan-950 p-6 text-white shadow-lg sm:p-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-200">Ventes aux professionnels</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Facturation</h1>
                    <p class="mt-3 text-sm leading-6 text-slate-300 sm:text-base">
                        Préparez vos devis, transformez les devis acceptés en factures et suivez les règlements de vos clients.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('settings') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"/></svg>
                        Paramètres fiscaux
                    </a>
                    <button type="button" id="open-document-modal" @disabled(! $canCreateDocument) class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-950 shadow-sm transition hover:bg-cyan-50 disabled:cursor-not-allowed disabled:opacity-60">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Nouveau document
                    </button>
                </div>
            </div>
        </header>

        @if (! $store->tax_id)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-950" role="status">
                <p><strong>Identifiant fiscal manquant.</strong> Complétez les informations de votre boutique avant de transmettre vos documents.</p>
                <a href="{{ route('settings') }}" class="font-bold underline decoration-amber-400 underline-offset-4">Compléter les paramètres</a>
            </div>
        @endif

        @if (! $canCreateDocument)
            <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-950">
                <strong>Pour créer un document :</strong>
                @if ($customers->isEmpty() && $products->isEmpty())
                    ajoutez d’abord un client professionnel et au moins un article actif.
                @elseif ($customers->isEmpty())
                    ajoutez d’abord un client professionnel.
                @else
                    ajoutez au moins un article actif.
                @endif
            </div>
        @endif

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs de facturation">
            <article class="rounded-2xl border border-cyan-100 bg-gradient-to-br from-cyan-50 to-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-cyan-950">Reste à encaisser</p>
                        <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($openInvoiceStats->outstanding, 0, ',', ' ') }} <span class="text-base font-semibold">{{ $currencyLabel }}</span></p>
                        <p class="mt-1 text-xs text-cyan-900">{{ number_format($openInvoiceStats->count, 0, ',', ' ') }} facture(s) ouverte(s)</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-cyan-100 text-cyan-800">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5h17v11h-17zM3.5 10h17M7 15h3"/></svg>
                    </span>
                </div>
            </article>
            <article class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-blue-950">Factures à régler</p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($openInvoiceStats->count, 0, ',', ' ') }}</p>
                        <p class="mt-1 text-xs text-blue-900">Transmises ou partiellement réglées</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-800">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3.75h9l3 3v13.5H6zM15 3.75v3h3M9 11h6M9 14.5h6M9 18h3"/></svg>
                    </span>
                </div>
            </article>
            <article class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-violet-950">Devis en cours</p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($activeQuotesCount, 0, ',', ' ') }}</p>
                        <p class="mt-1 text-xs text-violet-900">Brouillons, transmis ou acceptés</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-100 text-violet-800">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4 4v12.5H7zM14 3.75v4h4M10 12h5M10 15.5h5"/></svg>
                    </span>
                </div>
            </article>
            <article class="rounded-2xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-rose-950">Échéances dépassées</p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($overdueStats->count, 0, ',', ' ') }}</p>
                        <p class="mt-1 text-xs text-rose-900">{{ number_format($overdueStats->outstanding, 0, ',', ' ') }} {{ $currencyLabel }} à relancer</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-100 text-rose-800">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                    </span>
                </div>
            </article>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="billing-process-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Le parcours</p>
                    <h2 id="billing-process-title" class="mt-1 text-lg font-bold text-slate-950">Du devis au règlement</h2>
                </div>
                <p class="max-w-xl text-xs leading-5 text-slate-500">« Transmettre » met à jour le suivi après votre envoi du PDF ; le site n’envoie pas encore le document au client.</p>
            </div>
            <ol class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ([
                    ['number' => '01', 'title' => 'Créer', 'description' => 'Préparer un devis ou une facture brouillon.'],
                    ['number' => '02', 'title' => 'Transmettre', 'description' => 'Imprimer ou enregistrer le PDF, puis le partager.'],
                    ['number' => '03', 'title' => 'Accepter', 'description' => 'Confirmer l’accord du client sur le devis.'],
                    ['number' => '04', 'title' => 'Facturer', 'description' => 'Créer une facture brouillon depuis le devis accepté.'],
                    ['number' => '05', 'title' => 'Encaisser', 'description' => 'Saisir chaque règlement reçu sur la facture.'],
                ] as $step)
                    <li class="flex gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-xs font-bold text-cyan-900">{{ $step['number'] }}</span>
                        <span>
                            <strong class="block text-sm text-slate-900">{{ $step['title'] }}</strong>
                            <span class="mt-1 block text-xs leading-5 text-slate-600">{{ $step['description'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="documents-title">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Registre commercial</p>
                    <h2 id="documents-title" class="mt-1 text-xl font-bold text-slate-950">Documents de vente</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ number_format($documents->total(), 0, ',', ' ') }} document(s)</p>
                </div>
                @include('partials.export-actions', ['resource' => 'billing'])
            </div>

            <nav class="flex gap-1 overflow-x-auto border-b border-slate-100 px-4 pt-3 sm:px-6" aria-label="Filtrer par type de document">
                @foreach ($documentTabs as $tab)
                    @php
                        $tabQuery = array_filter([
                            'search' => $filters['search'] ?? '',
                            'status' => $filters['status'] ?? '',
                            'type' => $tab['type'],
                        ], fn ($value): bool => $value !== null && $value !== '');
                    @endphp
                    <a href="{{ route('billing.index', $tabQuery) }}" @if (($filters['type'] ?? null) === $tab['type']) aria-current="page" @endif class="shrink-0 rounded-t-lg border-b-2 px-4 py-3 text-sm font-semibold transition {{ ($filters['type'] ?? null) === $tab['type'] ? 'border-cyan-700 text-cyan-800' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' }}">
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('billing.index') }}" data-live-search class="grid gap-3 border-b border-slate-100 bg-slate-50/70 p-4 sm:grid-cols-[minmax(14rem,1fr)_13rem_auto_auto] sm:items-end sm:px-6">
                @if (! empty($filters['type']))
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Rechercher
                    <input type="search" name="search" data-live-search-input value="{{ $filters['search'] }}" maxlength="100" placeholder="Numéro, client ou identifiant fiscal" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Statut
                    <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                        <option value="">Tous les statuts</option>
                        @foreach ($statusLabels as $status => $label)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-xl bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Filtrer</button>
                @if (array_filter($filters))
                    <a href="{{ route('billing.index', array_filter(['type' => $filters['type'] ?? null])) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Effacer</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[58rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-white text-[11px] uppercase tracking-[0.12em] text-slate-500">
                        <tr>
                            <th class="px-5 py-4">Document</th>
                            <th class="px-4 py-4">Client</th>
                            <th class="px-4 py-4">Date / échéance</th>
                            <th class="px-4 py-4 text-right">Montant</th>
                            <th class="px-4 py-4">Statut</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($documents as $document)
                            @php($linkedInvoice = $document->derivedDocuments->firstWhere('type', 'invoice'))
                            <tr class="align-top transition hover:bg-slate-50/80">
                                <td class="px-5 py-4">
                                    <a href="{{ route('billing.show', $document) }}" class="font-bold text-cyan-800 hover:text-cyan-950">{{ $document->number }}</a>
                                    <span class="mt-1 block text-xs text-slate-500">{{ $typeLabels[$document->type] ?? $document->type }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="font-semibold text-slate-800">{{ $document->customer->name }}</span>
                                    @if ($document->customer->tax_id)
                                        <span class="mt-1 block text-xs text-slate-500">{{ $document->customer->tax_id }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                    {{ $document->issued_at->format('d/m/Y') }}
                                    @if ($document->due_at)
                                        <span class="mt-1 block text-xs {{ $document->due_at->toDateString() < $today && $document->outstandingAmount() > 0 ? 'font-semibold text-rose-700' : 'text-slate-500' }}">Échéance {{ $document->due_at->format('d/m/Y') }}</span>
                                    @elseif ($document->valid_until)
                                        <span class="mt-1 block text-xs text-slate-500">Valide jusqu’au {{ $document->valid_until->format('d/m/Y') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    <span class="font-bold text-slate-900">{{ number_format($document->total_amount, 0, ',', ' ') }} {{ $currencyLabel }}</span>
                                    @if ($document->type === 'invoice' && $document->paid_amount > 0 && $document->outstandingAmount() > 0)
                                        <span class="mt-1 block text-xs text-slate-500">Reste {{ number_format($document->outstandingAmount(), 0, ',', ' ') }} {{ $currencyLabel }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$document->status] ?? 'border-slate-200 bg-slate-100 text-slate-700' }}">{{ $statusLabels[$document->status] ?? $document->status }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('billing.show', $document) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">Consulter</a>

                                        @if ($document->status === 'draft')
                                            <form method="POST" action="{{ route('billing.status', $document) }}" title="Après avoir partagé le PDF avec le client, marquez le document comme transmis.">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="sent">
                                                <button class="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">Marquer transmis</button>
                                            </form>
                                        @elseif ($document->type === 'quote' && $document->status === 'sent')
                                            <form method="POST" action="{{ route('billing.status', $document) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="accepted">
                                                <button class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">Marquer accepté</button>
                                            </form>
                                        @elseif ($document->type === 'quote' && $document->status === 'accepted' && $linkedInvoice)
                                            <a href="{{ route('billing.show', $linkedInvoice) }}" class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-800 transition hover:bg-violet-100">Voir la facture</a>
                                        @elseif ($document->type === 'quote' && $document->status === 'accepted')
                                            <form method="POST" action="{{ route('billing.convert', $document) }}">
                                                @csrf
                                                <button class="rounded-lg bg-violet-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-violet-800">Créer la facture</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-700">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4 4v12.5H7zM14 3.75v4h4M10 12h5M10 15.5h5"/></svg>
                                    </span>
                                    <p class="mt-3 font-semibold text-slate-800">Aucun document pour le moment</p>
                                    <p class="mt-1 text-sm text-slate-500">Créez un devis ou une facture pour commencer votre suivi.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $documents->links() }}</div>
        </section>

        @if ($overdue->isNotEmpty())
            <section class="rounded-2xl border border-rose-200 bg-rose-50/60 p-5 sm:p-6" aria-labelledby="overdue-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">Action requise</p>
                        <h2 id="overdue-title" class="mt-1 text-xl font-bold text-rose-950">Échéances à relancer</h2>
                    </div>
                    <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-rose-800">{{ $overdue->count() }} document(s)</span>
                </div>
                <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($overdue as $document)
                        <a href="{{ route('billing.show', $document) }}" class="rounded-xl border border-rose-200 bg-white p-4 transition hover:border-rose-300 hover:shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-bold text-slate-900">{{ $document->customer->name }}</span>
                                <span class="shrink-0 text-xs font-semibold text-rose-700">{{ $document->due_at->format('d/m/Y') }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $document->number }} · {{ $typeLabels[$document->type] ?? $document->type }}</p>
                            <p class="mt-3 text-sm font-bold text-rose-900">{{ number_format($document->outstandingAmount(), 0, ',', ' ') }} {{ $currencyLabel }} à recevoir</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <dialog id="document-modal" aria-labelledby="document-modal-title" class="m-auto max-h-[92vh] w-[calc(100%-1.5rem)] max-w-4xl overflow-y-auto rounded-2xl p-0 shadow-2xl backdrop:bg-slate-950/60">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-7">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Nouveau document</p>
                <h2 id="document-modal-title" class="mt-1 text-xl font-bold text-slate-950">Préparer un document de vente</h2>
                <p class="mt-1 text-sm text-slate-500">Le document sera enregistré en brouillon. Les montants sont recalculés côté serveur.</p>
            </div>
            <button type="button" id="close-document-modal" class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-cyan-100" aria-label="Fermer la fenêtre">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('billing.store') }}" class="space-y-5 px-5 py-5 sm:px-7 sm:py-6">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Client professionnel
                    <select name="customer_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                        <option value="">Choisir un client</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->tax_id ? ' · '.$customer->tax_id : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Type de document
                    <select name="type" id="document-type" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                        @foreach ($typeLabels as $type => $label)
                            <option value="{{ $type }}" @selected(old('type', 'quote') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <section class="rounded-2xl border border-slate-200 p-4 sm:p-5" aria-labelledby="items-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 id="items-title" class="font-bold text-slate-900">Articles et prestations</h3>
                        <p class="mt-1 text-xs text-slate-500">Les prix sont repris du catalogue de votre boutique.</p>
                    </div>
                    <button type="button" id="add-item" class="rounded-lg border border-cyan-200 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:bg-cyan-50">+ Ajouter une ligne</button>
                </div>

                <div id="items" class="mt-4 grid gap-3">
                    @foreach ($oldItems as $itemIndex => $itemInput)
                        @php($itemInput = is_array($itemInput) ? $itemInput : [])
                        <div data-document-item class="grid gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-[minmax(0,1fr)_6rem_7rem_auto] sm:items-end">
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                Article
                                <select name="items[{{ $itemIndex }}][product_id]" required class="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                                    @forelse ($products as $product)
                                        <option value="{{ $product->id }}" data-unit-price="{{ $product->unit_price }}" @selected((string) ($itemInput['product_id'] ?? '') === (string) $product->id)>{{ $product->name }} · {{ number_format($product->unit_price, 0, ',', ' ') }} {{ $currencyLabel }}</option>
                                    @empty
                                        <option value="">Aucun article actif</option>
                                    @endforelse
                                </select>
                            </label>
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                Quantité
                                <input name="items[{{ $itemIndex }}][quantity]" type="number" min="1" value="{{ $itemInput['quantity'] ?? 1 }}" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                            </label>
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                Remise %
                                <input name="items[{{ $itemIndex }}][discount_percent]" type="number" min="0" max="100" value="{{ $itemInput['discount_percent'] ?? 0 }}" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                            </label>
                            <button type="button" data-remove-item class="rounded-lg px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Retirer cette ligne">Retirer</button>
                        </div>
                    @endforeach
                </div>

                <template id="item-template">
                    <div data-document-item class="grid gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-[minmax(0,1fr)_6rem_7rem_auto] sm:items-end">
                        <label class="grid gap-1 text-xs font-semibold text-slate-600">
                            Article
                            <select name="items[__INDEX__][product_id]" required class="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-unit-price="{{ $product->unit_price }}">{{ $product->name }} · {{ number_format($product->unit_price, 0, ',', ' ') }} {{ $currencyLabel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="grid gap-1 text-xs font-semibold text-slate-600">
                            Quantité
                            <input name="items[__INDEX__][quantity]" type="number" min="1" value="1" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1 text-xs font-semibold text-slate-600">
                            Remise %
                            <input name="items[__INDEX__][discount_percent]" type="number" min="0" max="100" value="0" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <button type="button" data-remove-item class="rounded-lg px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Retirer cette ligne">Retirer</button>
                    </div>
                </template>
            </section>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Remise globale (%)
                    <input name="discount_percent" type="number" min="0" max="100" value="{{ old('discount_percent', 0) }}" required class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Taxe / TVA (%)
                    <input name="tax_rate" type="number" min="0" max="100" value="{{ old('tax_rate', $store->tax_rate ?? 18) }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Validité du devis
                    <input name="valid_until" type="date" value="{{ old('valid_until') }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Échéance de paiement
                    <input name="due_at" type="date" value="{{ old('due_at') }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                </label>
            </div>

            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Notes et conditions
                <textarea name="notes" rows="3" maxlength="2000" placeholder="Conditions de règlement, références ou mentions complémentaires…" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">{{ old('notes') }}</textarea>
            </label>

            <div class="rounded-xl border border-cyan-100 bg-cyan-50/70 p-4" aria-live="polite">
                <p class="text-xs font-bold uppercase tracking-wide text-cyan-900">Estimation du total</p>
                <p class="mt-1 text-xl font-bold text-slate-950"><span data-document-total>0</span> {{ $currencyLabel }}</p>
                <p class="mt-1 text-xs text-cyan-900">Le total définitif sera calculé et enregistré par le serveur.</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <p class="max-w-xl text-xs leading-5 text-slate-500">Un brouillon n’est pas transmis au client. Après création, ouvrez-le, imprimez ou enregistrez son PDF, puis mettez à jour son suivi.</p>
                <button @disabled(! $canCreateDocument) class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 disabled:cursor-not-allowed disabled:opacity-60">Enregistrer le brouillon</button>
            </div>
        </form>
    </dialog>

    <script>
        const documentModal = document.getElementById('document-modal');
        const items = document.getElementById('items');
        const itemTemplate = document.getElementById('item-template');
        let itemIndex = {{ count($oldItems) }};

        function updateRemoveButtons() {
            const rows = items.querySelectorAll('[data-document-item]');
            items.querySelectorAll('[data-remove-item]').forEach((button) => {
                button.disabled = rows.length <= 1;
            });
        }

        function addItem() {
            items.insertAdjacentHTML('beforeend', itemTemplate.innerHTML.replaceAll('__INDEX__', itemIndex++));
            updateRemoveButtons();
            updateEstimate();
        }

        function updateEstimate() {
            let subtotal = 0;
            items.querySelectorAll('[data-document-item]').forEach((row) => {
                const product = row.querySelector('select[name$="[product_id]"]');
                const quantity = row.querySelector('input[name$="[quantity]"]');
                const discount = row.querySelector('input[name$="[discount_percent]"]');
                const price = Number(product?.selectedOptions[0]?.dataset.unitPrice ?? 0);
                const units = Math.max(0, Number(quantity?.value ?? 0));
                const lineDiscount = Math.min(100, Math.max(0, Number(discount?.value ?? 0)));
                subtotal += Math.round(price * units * (1 - lineDiscount / 100));
            });

            const globalDiscount = Math.min(100, Math.max(0, Number(document.querySelector('[name="discount_percent"]').value ?? 0)));
            const taxRate = Math.min(100, Math.max(0, Number(document.querySelector('[name="tax_rate"]').value ?? 0)));
            const taxBase = Math.max(0, subtotal - Math.round(subtotal * globalDiscount / 100));
            const total = taxBase + Math.round(taxBase * taxRate / 100);
            document.querySelector('[data-document-total]').textContent = new Intl.NumberFormat('fr-FR').format(total);
        }

        document.getElementById('open-document-modal').addEventListener('click', () => documentModal.showModal());
        document.getElementById('close-document-modal').addEventListener('click', () => documentModal.close());
        document.getElementById('add-item').addEventListener('click', addItem);
        documentModal.addEventListener('click', (event) => {
            if (event.target === documentModal) {
                documentModal.close();
            }
        });
        items.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const removeButton = event.target.closest('[data-remove-item]');
            if (removeButton && items.querySelectorAll('[data-document-item]').length > 1) {
                removeButton.closest('[data-document-item]')?.remove();
                updateRemoveButtons();
                updateEstimate();
            }
        });
        items.addEventListener('input', updateEstimate);
        items.addEventListener('change', updateEstimate);
        document.querySelector('[name="discount_percent"]').addEventListener('input', updateEstimate);
        document.querySelector('[name="tax_rate"]').addEventListener('input', updateEstimate);
        updateRemoveButtons();
        updateEstimate();

        @if ($errors->any())
            documentModal.showModal();
        @endif
    </script>
</body>
</html>
