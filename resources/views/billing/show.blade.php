<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document->number }} - {{ $document->store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    <div class="no-print">
        @include('partials.module-navbar')
    </div>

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
        $linkedInvoice = $document->derivedDocuments->firstWhere('type', 'invoice');
        $paymentTerms = [
            'immediate' => 'À réception',
            '30_days' => 'À 30 jours',
            '60_days_eom' => 'À 60 jours fin de mois',
        ];
    @endphp

    <main class="mx-auto max-w-5xl space-y-5 px-4 py-7 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="no-print rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="no-print rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ $errors->first() }}</div>
        @endif

        <header class="no-print flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-800 hover:text-cyan-950">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14 18-6-6 6-6M8 12h12"/></svg>
                Retour aux documents
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8V3.75h10V8M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v6.25H7z"/></svg>
                    Imprimer / PDF
                </button>
                @if ($document->status === 'draft')
                    <form method="POST" action="{{ route('billing.status', $document) }}" title="Après avoir partagé le PDF avec le client, marquez le document comme transmis.">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="sent">
                        <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">Marquer transmis</button>
                    </form>
                @elseif ($document->type === 'quote' && $document->status === 'sent')
                    <form method="POST" action="{{ route('billing.status', $document) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="accepted">
                        <button class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">Marquer accepté</button>
                    </form>
                @elseif ($document->type === 'quote' && $document->status === 'accepted' && $linkedInvoice)
                    <a href="{{ route('billing.show', $linkedInvoice) }}" class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-2.5 text-sm font-semibold text-violet-800 transition hover:bg-violet-100">Voir la facture</a>
                @elseif ($document->type === 'quote' && $document->status === 'accepted')
                    <form method="POST" action="{{ route('billing.convert', $document) }}">
                        @csrf
                        <button class="rounded-xl bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-800">Créer la facture</button>
                    </form>
                @endif
            </div>
        </header>

        @if ($document->status === 'draft')
            <p class="no-print rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm leading-5 text-blue-950">
                Ce document est un brouillon. Imprimez ou enregistrez son PDF, partagez-le avec le client, puis utilisez « Marquer transmis » pour suivre son envoi.
            </p>
        @endif
        @if ($document->type === 'quote' && $document->status === 'sent')
            <p class="no-print rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-5 text-emerald-950">
                Après accord du client, marquez le devis comme accepté. Vous pourrez ensuite créer une facture brouillon à partir de celui-ci.
            </p>
        @endif
        @if ($document->type === 'quote' && $document->status === 'accepted' && ! $linkedInvoice)
            <p class="no-print rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm leading-5 text-violet-950">
                Le client a accepté ce devis. Créez une facture brouillon pour vérifier les informations avant de la transmettre.
            </p>
        @endif

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm print:border-0 print:shadow-none">
            <div class="border-b border-slate-200 bg-gradient-to-r from-slate-50 to-cyan-50/70 p-5 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-6">
                    <div class="flex min-w-0 items-center gap-4">
                        @if ($document->store->logo_path)
                            <img src="{{ asset('storage/'.$document->store->logo_path) }}" alt="{{ $document->store->name }}" class="h-14 w-14 rounded-xl border border-slate-200 bg-white object-contain p-1">
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-xl font-bold text-white">{{ strtoupper(substr($document->store->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-800">Émis par</p>
                            <h1 class="mt-1 break-words text-xl font-bold text-slate-950 sm:text-2xl">{{ $document->store->name }}</h1>
                            @if ($document->store->address)
                                <p class="mt-1 text-sm text-slate-600">{{ $document->store->address }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($document->store->phone){{ $document->store->phone }}@endif
                                @if ($document->store->phone && $document->store->email) · @endif
                                @if ($document->store->email){{ $document->store->email }}@endif
                            </p>
                        </div>
                    </div>
                    <div class="min-w-0 sm:text-right">
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $statusStyles[$document->status] ?? 'border-slate-200 bg-slate-100 text-slate-700' }}">{{ $statusLabels[$document->status] ?? $document->status }}</span>
                        <p class="mt-3 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">{{ $typeLabels[$document->type] ?? 'Document' }}</p>
                        <h2 class="mt-1 break-all text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $document->number }}</h2>
                        <p class="mt-1 text-sm text-slate-600">Date d’émission : {{ $document->issued_at->format('d/m/Y') }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-8">
                <section class="rounded-xl border border-slate-200 p-4" aria-labelledby="seller-details">
                    <h3 id="seller-details" class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Vendeur</h3>
                    <p class="mt-2 font-semibold text-slate-900">{{ $document->store->name }}</p>
                    @if ($document->store->tax_id)
                        <p class="mt-1 text-sm text-slate-600">Identifiant fiscal : {{ $document->store->tax_id }}</p>
                    @else
                        <p class="mt-1 text-sm font-medium text-amber-700">Identifiant fiscal non renseigné</p>
                    @endif
                    @if ($document->store->address)<p class="mt-1 text-sm text-slate-600">{{ $document->store->address }}</p>@endif
                    @if ($document->store->phone)<p class="mt-1 text-sm text-slate-600">Tél. {{ $document->store->phone }}</p>@endif
                    @if ($document->store->email)<p class="mt-1 break-all text-sm text-slate-600">{{ $document->store->email }}</p>@endif
                </section>
                <section class="rounded-xl border border-slate-200 p-4" aria-labelledby="customer-details">
                    <h3 id="customer-details" class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Client / destinataire</h3>
                    <p class="mt-2 font-semibold text-slate-900">{{ $document->customer->name }}</p>
                    @if ($document->customer->tax_id)<p class="mt-1 text-sm text-slate-600">Identifiant fiscal : {{ $document->customer->tax_id }}</p>@endif
                    @if ($document->customer->address)<p class="mt-1 text-sm text-slate-600">{{ $document->customer->address }}</p>@endif
                    @if ($document->customer->phone)<p class="mt-1 text-sm text-slate-600">Tél. {{ $document->customer->phone }}</p>@endif
                    @if ($document->customer->email)<p class="mt-1 break-all text-sm text-slate-600">{{ $document->customer->email }}</p>@endif
                </section>
            </div>

            @if ($document->sourceDocument)
                <p class="mx-5 -mt-3 mb-5 rounded-lg bg-violet-50 px-4 py-3 text-sm text-violet-900 sm:mx-8">
                    Document lié : <a href="{{ route('billing.show', $document->sourceDocument) }}" class="font-bold underline underline-offset-2">{{ $document->sourceDocument->number }}</a>
                </p>
            @endif

            <div class="px-5 sm:px-8">
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[42rem] text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] uppercase tracking-[0.12em] text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Désignation</th>
                                <th class="px-4 py-3 text-right">Qté</th>
                                <th class="px-4 py-3 text-right">Prix unitaire</th>
                                <th class="px-4 py-3 text-right">Remise</th>
                                <th class="px-4 py-3 text-right">Montant HT</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($document->items as $item)
                                <tr>
                                    <td class="px-4 py-4">
                                        <span class="font-semibold text-slate-800">{{ $item->description }}</span>
                                        @if ($item->tax_amount > 0)
                                            <span class="mt-1 block text-xs text-slate-500">Taxe de la ligne : {{ number_format($item->tax_amount, 0, ',', ' ') }} {{ $currencyLabel }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right">{{ number_format($item->quantity, 0, ',', ' ') }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right">{{ number_format($item->unit_price, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right">{{ $item->discount_percent }} %</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right font-semibold">{{ number_format($item->line_total, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid gap-6 p-5 sm:grid-cols-[minmax(0,1fr)_20rem] sm:p-8">
                <div class="space-y-4">
                    @if ($document->notes)
                        <section class="rounded-xl bg-slate-50 p-4">
                            <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Notes et conditions</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $document->notes }}</p>
                        </section>
                    @endif
                    @if ($document->type === 'quote' && $document->valid_until)
                        <p class="text-sm text-slate-600">Devis valable jusqu’au <strong class="text-slate-900">{{ $document->valid_until->format('d/m/Y') }}</strong>.</p>
                    @endif
                    @if ($document->type === 'invoice' && $document->due_at)
                        <p class="text-sm text-slate-600">Date limite de règlement : <strong class="text-slate-900">{{ $document->due_at->format('d/m/Y') }}</strong>.</p>
                    @endif
                    @if ($document->type === 'invoice')
                        <p class="text-sm text-slate-600">Conditions de paiement : <strong class="text-slate-900">{{ $paymentTerms[$document->customer->payment_terms] ?? 'À définir' }}</strong>.</p>
                    @endif
                </div>

                <dl class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Sous-total HT</dt><dd class="whitespace-nowrap font-medium">{{ number_format($document->subtotal, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Remise globale</dt><dd class="whitespace-nowrap font-medium">− {{ number_format($document->discount_amount, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Base taxable</dt><dd class="whitespace-nowrap font-medium">{{ number_format($document->tax_base_amount, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Taxe / TVA ({{ $document->tax_rate }} %)</dt><dd class="whitespace-nowrap font-medium">{{ number_format($document->tax_amount, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base font-bold text-slate-950"><dt>Total TTC</dt><dd class="whitespace-nowrap">{{ number_format($document->total_amount, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    @if ($document->type === 'invoice')
                        <div class="flex justify-between gap-4 pt-2 text-slate-600"><dt>Déjà réglé</dt><dd class="whitespace-nowrap">{{ number_format($document->paid_amount, 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                        <div class="flex justify-between gap-4 font-bold text-cyan-900"><dt>Solde dû</dt><dd class="whitespace-nowrap">{{ number_format($document->outstandingAmount(), 0, ',', ' ') }} {{ $currencyLabel }}</dd></div>
                    @endif
                </dl>
            </div>
        </article>

        @if ($document->type === 'invoice')
            <section class="no-print grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-cyan-700">Suivi des encaissements</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-950">Historique des règlements</h2>
                        </div>
                        <span class="rounded-full bg-cyan-50 px-3 py-1.5 text-xs font-bold text-cyan-900">{{ number_format($document->payments->count(), 0, ',', ' ') }} règlement(s)</span>
                    </div>
                    <div class="mt-4 grid gap-3">
                        @forelse ($document->payments as $payment)
                            <article class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-200 p-4 text-sm">
                                <div>
                                    <p class="font-bold text-slate-900">{{ number_format($payment->amount, 0, ',', ' ') }} {{ $currencyLabel }}</p>
                                    <p class="mt-1 text-slate-600">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'][$payment->payment_method] ?? $payment->payment_method }} · Enregistré par {{ $payment->recorder->name }}</p>
                                    @if ($payment->note)<p class="mt-1 text-xs text-slate-500">{{ $payment->note }}</p>@endif
                                </div>
                                <time class="text-xs font-medium text-slate-500">{{ $payment->paid_at->format('d/m/Y') }}</time>
                            </article>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">Aucun règlement enregistré pour cette facture.</p>
                        @endforelse
                    </div>
                </article>

                @if (in_array($document->status, ['sent', 'partially_paid'], true) && $document->outstandingAmount() > 0)
                    <form method="POST" action="{{ route('billing.payments.store', $document) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" data-modal-title="Enregistrer un règlement" data-modal-trigger="Ajouter un règlement" data-modal-key="invoice-payment" data-modal-reopen="{{ old('_modal_form') === 'invoice-payment' ? 'true' : 'false' }}">
                        @csrf
                        <input type="hidden" name="_modal_form" value="invoice-payment">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-cyan-700">Nouveau paiement</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Enregistrer un règlement</h2>
                        <p class="mt-2 text-sm text-slate-600">Reste à recevoir : <strong>{{ number_format($document->outstandingAmount(), 0, ',', ' ') }} {{ $currencyLabel }}</strong></p>
                        <div class="mt-4 grid gap-3">
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">Montant reçu
                                <input name="amount" type="number" min="1" max="{{ $document->outstandingAmount() }}" required value="{{ old('amount') }}" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900">
                            </label>
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">Mode de paiement
                                <select name="payment_method" required class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900">
                                    @foreach (['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'] as $method => $label)
                                        @if (in_array($method, $paymentMethods, true))
                                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $label }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">Date du paiement
                                <input name="paid_at" type="date" value="{{ old('paid_at', $today) }}" max="{{ $today }}" required class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900">
                            </label>
                            <label class="grid gap-1 text-xs font-semibold text-slate-600">Référence ou note
                                <input name="note" maxlength="255" value="{{ old('note') }}" placeholder="Ex. référence Mobile Money" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900">
                            </label>
                            <button class="mt-1 w-full rounded-xl bg-cyan-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-cyan-800">Enregistrer le paiement</button>
                        </div>
                    </form>
                @endif
            </section>
        @endif
    </main>

    <style>
        @media print {
            body {
                background: #fff !important;
                padding: 0 !important;
            }

            main {
                max-width: none !important;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            article {
                break-inside: avoid;
            }
        }
    </style>
</body>
</html>
