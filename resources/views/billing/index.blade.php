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
            'sent' => 'Envoyé',
            'partially_paid' => 'Partiellement payé',
            'paid' => 'Payé',
            'cancelled' => 'Annulé',
        ];
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-700',
            'sent' => 'bg-cyan-50 text-cyan-800',
            'partially_paid' => 'bg-amber-50 text-amber-800',
            'paid' => 'bg-emerald-50 text-emerald-800',
            'cancelled' => 'bg-rose-50 text-rose-800',
        ];
    @endphp

    <main class="mx-auto max-w-7xl space-y-7 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <a href="{{ route('accueil') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:text-cyan-900">
                    <span aria-hidden="true">←</span> Retour à l’accueil
                </a>
                <p class="mt-4 text-sm font-semibold uppercase tracking-[0.16em] text-cyan-700">Ventes aux professionnels</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Facturation</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-600">Créez vos devis et factures, suivez les règlements et repérez rapidement les échéances à traiter.</p>
            </div>
            <div class="no-print flex flex-wrap gap-2">
                @include('partials.export-actions', ['resource' => 'billing'])
                <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Imprimer
                </button>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs de facturation">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Factures à encaisser</p>
                <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format($openInvoiceStats->count, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-slate-500">Factures envoyées ou partiellement réglées</p>
            </article>
            <article class="rounded-2xl border border-cyan-100 bg-cyan-50 p-5 shadow-sm">
                <p class="text-sm font-medium text-cyan-900">Solde à recevoir</p>
                <p class="mt-3 text-2xl font-bold text-cyan-950">{{ number_format($openInvoiceStats->outstanding, 0, ',', ' ') }} {{ $currencyLabel }}</p>
                <p class="mt-1 text-xs text-cyan-800">Montant restant sur les factures ouvertes</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Devis actifs</p>
                <p class="mt-3 text-3xl font-bold text-slate-950">{{ number_format($activeQuotesCount, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-slate-500">Brouillons et devis envoyés</p>
            </article>
            <article class="rounded-2xl border border-rose-100 bg-rose-50 p-5 shadow-sm">
                <p class="text-sm font-medium text-rose-900">Paiements en retard</p>
                <p class="mt-3 text-2xl font-bold text-rose-950">{{ number_format($overdueStats->count, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-rose-800">{{ number_format($overdueStats->outstanding, 0, ',', ' ') }} {{ $currencyLabel }} à relancer</p>
            </article>
        </section>

        <section class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)]">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Création rapide</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Un nouveau document ?</h2>
                        <p class="mt-1 text-sm text-slate-500">Préparez un devis, une facture pro forma, une facture ou un avoir.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $customers->count() }} client(s) professionnel(s)</span>
                </div>

                <button type="button" id="open-document-modal" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-200 sm:w-auto">
                    <span aria-hidden="true">+</span> Créer un document
                </button>
            </article>

            <dialog id="document-modal" aria-labelledby="document-modal-title" class="m-auto max-h-[92vh] w-[calc(100%-2rem)] max-w-4xl overflow-y-auto rounded-2xl p-0 shadow-2xl backdrop:bg-slate-950/60">
                <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-7">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Nouveau document</p>
                        <h2 id="document-modal-title" class="mt-1 text-xl font-bold text-slate-950">Préparer un document de vente</h2>
                        <p class="mt-1 text-sm text-slate-500">Les montants et la TVA sont calculés automatiquement.</p>
                    </div>
                    <button type="button" id="close-document-modal" class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-cyan-100" aria-label="Fermer la fenêtre">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('billing.store') }}" class="space-y-4 px-5 py-5 sm:px-7 sm:py-6">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                            Client (entreprise ou professionnel)
                            <select name="customer_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                                <option value="">Choisir un client</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->tax_id ? ' · '.$customer->tax_id : '' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                            Type de document
                            <select name="type" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-4 focus:ring-cyan-100">
                                @foreach ($typeLabels as $type => $label)
                                    <option value="{{ $type }}" @selected(old('type', 'quote') === $type)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-sm font-bold text-slate-800">Articles</h3>
                        <button type="button" id="add-item" class="rounded-lg border border-cyan-200 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:bg-cyan-50">+ Ajouter un article</button>
                    </div>
                    <div id="items" class="grid gap-3"></div>

                    <template id="item-template">
                        <div data-document-item class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[minmax(0,1fr)_6rem_7rem_auto] sm:items-end">
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                Produit
                                <select name="items[__INDEX__][product_id]" required class="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }} · {{ number_format($product->unit_price, 0, ',', ' ') }} {{ $currencyLabel }}</option>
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
                            <button type="button" data-remove-item class="rounded-lg px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Retirer cet article">Retirer</button>
                        </div>
                    </template>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                            Remise globale (%)
                            <input name="discount_percent" type="number" min="0" max="100" value="{{ old('discount_percent', 0) }}" required class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                            TVA (%)
                            <input name="tax_rate" type="number" min="0" max="100" value="{{ old('tax_rate', $store->tax_rate ?? 18) }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                            Validité du devis
                            <input name="valid_until" type="date" value="{{ old('valid_until') }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                            Échéance
                            <input name="due_at" type="date" value="{{ old('due_at') }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                    </div>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                        Notes et conditions
                        <textarea name="notes" rows="3" maxlength="2000" placeholder="Conditions de règlement, références ou mentions complémentaires…" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900">{{ old('notes') }}</textarea>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="max-w-xl text-xs text-slate-500">Le document sera créé en brouillon. Vous pourrez ensuite l’envoyer ou convertir un devis en facture.</p>
                        <button class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-200">Créer le document</button>
                    </div>
                </form>
            </dialog>

            <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">À suivre</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Échéances en retard</h2>
                    </div>
                    <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-800">{{ $overdueStats->count }}</span>
                </div>
                <div class="mt-4 grid gap-3">
                    @forelse ($overdue as $document)
                        <a href="{{ route('billing.show', $document) }}" class="rounded-xl border border-rose-100 bg-rose-50/60 p-4 transition hover:border-rose-200 hover:bg-rose-50">
                            <div class="flex items-start justify-between gap-2">
                                <strong class="text-sm text-slate-900">{{ $document->customer->name }}</strong>
                                <span class="shrink-0 text-xs font-semibold text-rose-700">{{ $document->due_at->format('d/m/Y') }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $document->number }} · {{ $typeLabels[$document->type] ?? $document->type }}</p>
                            <p class="mt-3 text-sm font-bold text-rose-900">{{ number_format($document->outstandingAmount(), 0, ',', ' ') }} {{ $currencyLabel }} à régler</p>
                        </a>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center">
                            <p class="text-sm font-semibold text-slate-700">Tout est à jour</p>
                            <p class="mt-1 text-xs text-slate-500">Aucune échéance dépassée pour le moment.</p>
                        </div>
                    @endforelse
                </div>
            </aside>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Devis et factures</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-950">Suivi des documents</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ number_format($documents->total(), 0, ',', ' ') }} document(s)</p>
                </div>
            </div>

            <form method="GET" action="{{ route('billing.index') }}" data-live-search class="grid gap-3 border-b border-slate-100 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(14rem,1fr)_12rem_12rem_auto_auto] lg:items-end sm:p-5">
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Rechercher un document ou un client
                    <input type="search" name="search" data-live-search-input value="{{ $filters['search'] }}" placeholder="Numéro, entreprise ou identifiant fiscal" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Type
                    <select name="type" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                        <option value="">Tous les types</option>
                        @foreach ($typeLabels as $type => $label)
                            <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600">
                    Statut
                    <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                        <option value="">Tous les statuts</option>
                        @foreach ($statusLabels as $status => $label)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-xl bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Filtrer</button>
                @if (array_filter($filters))
                    <a href="{{ route('billing.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Réinitialiser</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-white text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Document</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3">Émis le</th>
                            <th class="px-4 py-3 text-right">Montant</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($documents as $document)
                            <tr class="transition hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <a href="{{ route('billing.show', $document) }}" class="font-bold text-cyan-800 hover:text-cyan-950">{{ $document->number }}</a>
                                    @if ($document->due_at)
                                        <p class="mt-1 text-xs text-slate-500">Échéance : {{ $document->due_at->format('d/m/Y') }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 font-medium text-slate-700">{{ $document->customer->name }}</td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $typeLabels[$document->type] ?? $document->type }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$document->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$document->status] ?? $document->status }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $document->issued_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-slate-900">{{ number_format($document->total_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        @if ($document->type === 'quote' && in_array($document->status, ['draft', 'sent'], true))
                                            <form method="POST" action="{{ route('billing.convert', $document) }}">
                                                @csrf
                                                <button class="rounded-lg border border-cyan-200 px-3 py-2 text-xs font-semibold text-cyan-800 transition hover:bg-cyan-50">Convertir</button>
                                            </form>
                                        @endif
                                        @if ($document->status === 'draft')
                                            <form method="POST" action="{{ route('billing.status', $document) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status" value="sent">
                                                <button class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-700">Envoyer</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <p class="font-semibold text-slate-700">Aucun document trouvé</p>
                                    <p class="mt-1 text-sm text-slate-500">Modifiez les filtres ou créez un nouveau document.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $documents->links() }}</div>
        </section>
    </main>

    <script>
        let itemIndex = 0;
        const items = document.getElementById('items');
        const template = document.getElementById('item-template').innerHTML;
        const documentModal = document.getElementById('document-modal');

        function updateRemoveButtons() {
            const rows = items.querySelectorAll('[data-document-item]');
            items.querySelectorAll('[data-remove-item]').forEach((button) => {
                button.disabled = rows.length === 1;
            });
        }

        function addItem() {
            items.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', itemIndex++));
            updateRemoveButtons();
        }

        document.getElementById('add-item').addEventListener('click', addItem);
        document.getElementById('open-document-modal').addEventListener('click', () => documentModal.showModal());
        document.getElementById('close-document-modal').addEventListener('click', () => documentModal.close());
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
            }
        });

        addItem();
        @if ($errors->any())
            documentModal.showModal();
        @endif
    </script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            main { max-width: none; padding: 0; }
        }
    </style>
</body>
</html>
