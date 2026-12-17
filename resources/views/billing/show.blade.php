<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $document->number }} - HubMarchand</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}"><main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
@if(session('status'))<div class="no-print mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>@endif
@if($errors->any())<div class="no-print mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
<div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3"><a href="{{ route('billing.index') }}" class="text-sm font-medium text-cyan-700">Retour à la facturation</a><button onclick="window.print()" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Imprimer / Enregistrer en PDF</button></div>
<section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8"><div class="flex flex-col justify-between gap-5 border-b border-slate-200 pb-6 sm:flex-row"><div class="min-w-0"><p class="text-sm font-semibold uppercase tracking-widest text-slate-500">{{ $document->store->name }}</p><h1 class="mt-2 text-3xl font-bold">{{ ['quote' => 'Devis', 'proforma' => 'Facture pro forma', 'invoice' => 'Facture', 'credit_note' => 'Avoir'][$document->type] }}</h1><p class="mt-1 text-sm text-slate-500">{{ $document->number }} · Émis le {{ $document->issued_at->format('d/m/Y') }}</p><p class="mt-1 text-sm text-slate-500">Identifiant fiscal : {{ $document->store->tax_id ?: 'Non renseigné' }}</p></div><div class="min-w-0 sm:text-right"><p class="break-words font-semibold">{{ $document->customer->name }}</p><p class="break-words text-sm text-slate-500">{{ $document->customer->address }}</p><p class="break-words text-sm text-slate-500">Identifiant fiscal client : {{ $document->customer->tax_id ?: 'Non renseigné' }}</p></div></div>
<div class="mt-6 overflow-x-auto">
<table class="min-w-[42rem] text-left text-sm"><thead class="border-b text-xs uppercase text-slate-500"><tr><th class="py-3">Désignation</th><th class="py-3">Qté</th><th class="py-3 text-right">Prix unitaire</th><th class="py-3 text-right">Remise</th><th class="py-3 text-right">Total HT</th></tr></thead><tbody>@foreach($document->items as $item)<tr class="border-b border-slate-100"><td class="py-3">{{ $item->description }}</td><td class="py-3">{{ $item->quantity }}</td><td class="py-3 text-right">{{ number_format($item->unit_price, 0, ',', ' ') }}</td><td class="py-3 text-right">{{ $item->discount_percent }} %</td><td class="py-3 text-right">{{ number_format($item->line_total, 0, ',', ' ') }}</td></tr>@endforeach</tbody><tfoot><tr><td colspan="4" class="pt-5 text-right">Sous-total HT</td><td class="pt-5 text-right">{{ number_format($document->subtotal, 0, ',', ' ') }} F CFA</td></tr><tr><td colspan="4" class="pt-2 text-right">Remise globale</td><td class="pt-2 text-right">- {{ number_format($document->discount_amount, 0, ',', ' ') }} F CFA</td></tr><tr><td colspan="4" class="pt-2 text-right">Base TVA ({{ $document->tax_rate }} %)</td><td class="pt-2 text-right">{{ number_format($document->tax_base_amount, 0, ',', ' ') }} F CFA</td></tr><tr><td colspan="4" class="pt-2 text-right">TVA {{ $document->tax_rate }} %</td><td class="pt-2 text-right">{{ number_format($document->tax_amount, 0, ',', ' ') }} F CFA</td></tr><tr><td colspan="4" class="pt-3 text-right text-lg font-bold">Total TTC à payer</td><td class="pt-3 text-right text-lg font-bold">{{ number_format($document->total_amount, 0, ',', ' ') }} F CFA</td></tr></tfoot></table>
</div>
<div class="mt-8 grid gap-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-3"><div><p class="text-slate-500">Statut</p><p class="font-semibold">{{ ['draft' => 'Brouillon', 'sent' => 'Envoyée', 'partially_paid' => 'Partiellement payée', 'paid' => 'Payée', 'cancelled' => 'Annulée'][$document->status] ?? $document->status }}</p></div><div><p class="text-slate-500">Échéance</p><p class="font-semibold">{{ $document->due_at?->format('d/m/Y') ?: 'Selon accord' }}</p></div><div><p class="text-slate-500">Conditions</p><p class="font-semibold">{{ ['immediate' => 'À réception', '30_days' => 'À 30 jours', '60_days_eom' => 'À 60 jours fin de mois'][$document->customer->payment_terms] ?? 'À définir' }}</p></div><div><p class="text-slate-500">Déjà réglé</p><p class="font-semibold">{{ number_format($document->paid_amount, 0, ',', ' ') }} F CFA</p></div><div><p class="text-slate-500">Solde dû</p><p class="font-semibold">{{ number_format($document->outstandingAmount(), 0, ',', ' ') }} F CFA</p></div></div>@if($document->notes)<p class="mt-6 whitespace-pre-line text-sm text-slate-600">{{ $document->notes }}</p>@endif</section>
@if($document->type === 'invoice')
<section class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-xl font-bold">Historique des règlements</h2>
        <div class="mt-4 space-y-3">
            @forelse($document->payments as $payment)
                <article class="rounded-xl border border-slate-200 p-4 text-sm">
                    <div class="flex flex-wrap justify-between gap-2"><strong>{{ number_format($payment->amount, 0, ',', ' ') }} F CFA</strong><span>{{ $payment->paid_at->format('d/m/Y') }}</span></div>
                    <p class="mt-1 text-slate-600">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'][$payment->payment_method] ?? $payment->payment_method }} · Enregistré par {{ $payment->recorder->name }}</p>
                    @if($payment->note)<p class="mt-1 text-slate-500">{{ $payment->note }}</p>@endif
                </article>
            @empty
                <p class="text-sm text-slate-500">Aucun règlement détaillé enregistré.</p>
            @endforelse
        </div>
    </div>
    @if(in_array($document->status, ['sent', 'partially_paid'], true) && $document->outstandingAmount() > 0)
        <form method="POST" action="{{ route('billing.payments.store', $document) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-modal-title="Enregistrer un règlement" data-modal-trigger="Ajouter un règlement" data-modal-key="invoice-payment" data-modal-reopen="{{ old('_modal_form') === 'invoice-payment' ? 'true' : 'false' }}">
            @csrf
            <input type="hidden" name="_modal_form" value="invoice-payment">
            <h2 class="text-xl font-bold">Enregistrer un règlement</h2>
            <p class="mt-1 text-sm text-slate-500">Reste à payer : {{ number_format($document->outstandingAmount(), 0, ',', ' ') }} F CFA</p>
            <div class="mt-4 space-y-3">
                <input name="amount" type="number" min="1" max="{{ $document->outstandingAmount() }}" required placeholder="Montant reçu" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                <select name="payment_method" required class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                    @foreach(['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'] as $method => $label)
                        @if(in_array($method, $paymentMethods, true))<option value="{{ $method }}">{{ $label }}</option>@endif
                    @endforeach
                </select>
                <input name="paid_at" type="date" value="{{ $today }}" max="{{ $today }}" required class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                <input name="note" maxlength="255" placeholder="Référence ou note" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                <button class="w-full rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white">Enregistrer le règlement</button>
            </div>
        </form>
    @endif
</section>
@endif
</main><style>@media print {.no-print{display:none!important}body{background:#fff}section{border:0;box-shadow:none}}</style></body></html>
