<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $order->reference }} - {{ $order->store->name }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
<main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    @if (session('status'))<div class="no-print mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="no-print mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3"><a href="{{ route('pos.index') }}" class="text-sm font-medium text-cyan-700">Retour à la caisse</a><a href="{{ route('pos.orders.pdf', $order) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Télécharger le bordereau PDF</a></div>
    <section class="print-sheet overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="print-header bg-gradient-to-r from-slate-950 via-slate-900 to-cyan-950 p-5 text-white sm:p-7">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($order->store->logo_path)
                        <img src="{{ asset('storage/'.$order->store->logo_path) }}" alt="Logo de {{ $order->store->name }}" class="h-16 w-16 shrink-0 rounded-2xl bg-white p-2 object-contain">
                    @elseif ($systemSettings->logo_path)
                        <img src="{{ asset('storage/'.$systemSettings->logo_path) }}" alt="Logo {{ $systemSettings->name }}" class="h-16 w-16 shrink-0 rounded-2xl bg-white p-2 object-contain">
                    @else
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-cyan-500 text-xl font-black tracking-wide" aria-hidden="true">HM</div>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-200">Votre boutique</p>
                        <h1 class="mt-1 break-words text-xl font-bold sm:text-2xl">{{ $order->store->name }}</h1>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-200">{{ $order->transaction_type === 'trade' ? 'Bordereau de troc' : 'Bordereau de vente' }}</p>
                    <p class="mt-1 font-mono text-lg font-bold">{{ $order->reference }}</p>
                    <p class="mt-1 text-sm text-slate-300">Émis le {{ $order->ordered_at->format('d/m/Y à H:i') }}</p>
                </div>
            </div>
        </header>

        <div class="grid gap-3 border-b border-slate-200 p-5 sm:grid-cols-2 sm:p-7">
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Facturé à</p>
                <p class="mt-1 break-words font-semibold text-slate-900">{{ $order->customer_name ?: 'Client de passage' }}</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Origine de la commande</p>
                <p class="mt-1 font-semibold text-slate-900">{{ ['pos' => 'Vente en caisse', 'ecommerce' => 'Boutique en ligne', 'social' => 'Réseaux sociaux'][$order->source] }}</p>
            </div>
        </div>

        <div class="print-table-wrap overflow-x-auto px-5 pt-5 sm:px-7">
            <table class="print-table w-full min-w-[42rem] text-left text-sm">
                <thead><tr class="border-b bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><th class="px-3 py-3">Article</th><th class="px-3 py-3 text-right">Qté</th><th class="px-3 py-3 text-right">Prix négocié</th><th class="px-3 py-3 text-right">Réduction article</th><th class="px-3 py-3 text-right">Total net</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr class="border-b border-slate-100">
                            <td class="px-3 py-3 font-medium">{{ $item->product->name }}</td>
                            <td class="px-3 py-3 text-right">{{ $item->quantity }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($item->original_unit_price, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($item->discount_amount * $item->quantity, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ number_format($item->line_total, 0, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-slate-200">
                    <tr><td colspan="4" class="pt-4 text-right text-slate-600">Montant avant réductions</td><td class="pt-4 text-right">{{ number_format($order->items->sum(fn ($item) => $item->original_unit_price * $item->quantity), 0, ',', ' ') }} F CFA</td></tr>
                    <tr><td colspan="4" class="pt-2 text-right text-slate-600">Réductions articles</td><td class="pt-2 text-right">− {{ number_format($order->items->sum(fn ($item) => $item->discount_amount * $item->quantity), 0, ',', ' ') }} F CFA</td></tr>
                    <tr><td colspan="4" class="pt-2 text-right text-slate-600">Sous-total</td><td class="pt-2 text-right">{{ number_format($order->subtotal_amount, 0, ',', ' ') }} F CFA</td></tr>
                    @if ($order->discount_amount > 0)
                        <tr><td colspan="4" class="pt-2 text-right text-slate-600">Réduction sur la commande{{ $order->discount_type === 'percentage' ? ' ('.$order->discount_value.' %)' : '' }}</td><td class="pt-2 text-right">− {{ number_format($order->discount_amount, 0, ',', ' ') }} F CFA</td></tr>
                    @endif
                    <tr><td colspan="4" class="pt-3 text-right text-lg font-bold">Total de la vente</td><td class="pt-3 text-right text-lg font-bold">{{ number_format($order->total_amount, 0, ',', ' ') }} F CFA</td></tr>
                    @if ($order->transaction_type === 'trade')
                        <tr><td colspan="4" class="pt-2 text-right text-slate-600">Article reçu : {{ $order->trade_in_name }} · valeur estimée</td><td class="pt-2 text-right">− {{ number_format($order->trade_in_value, 0, ',', ' ') }} F CFA</td></tr>
                        <tr><td colspan="4" class="pt-2 text-right font-semibold text-amber-800">Reste à payer après troc</td><td class="pt-2 text-right font-semibold text-amber-800">{{ number_format(max(0, $order->total_amount - $order->trade_in_value), 0, ',', ' ') }} F CFA</td></tr>
                    @endif
                </tfoot>
            </table>
        </div>
        <div class="mx-5 mb-5 mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm sm:mx-7 sm:grid-cols-3">
            <div><p class="text-xs uppercase tracking-wide text-slate-500">Paiement</p><p class="mt-1 font-semibold">{{ $paymentSummary['label'] }}</p><p class="mt-1 text-slate-600">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire', 'credit' => 'Crédit client', 'store_credit' => 'Avoir client'][$order->payment_method] ?? $order->payment_method }}</p></div>
            <div><p class="text-xs uppercase tracking-wide text-slate-500">Préparation / remise</p><p class="mt-1 font-semibold">{{ ['pending' => 'À préparer', 'preparing' => 'En préparation', 'ready' => 'Prête à être remise', 'picked_up' => 'Retirée / prise en charge', 'in_transit' => 'En cours de livraison', 'delivered' => 'Livrée / remise au client', 'failed' => 'Livraison échouée', 'returned' => 'Retournée à la boutique'][$order->fulfillment_status] ?? $order->fulfillment_status }}</p></div>
            <div><p class="text-xs uppercase tracking-wide text-slate-500">Montants</p>@if ($order->transaction_type === 'trade')<p class="mt-1">Article apporté : <strong>{{ number_format($paymentSummary['trade_in_value'], 0, ',', ' ') }} F CFA</strong></p>@endif<p class="mt-1">Montant encaissé : <strong>{{ number_format($paymentSummary['cash_paid_amount'], 0, ',', ' ') }} F CFA</strong></p><p class="{{ $paymentSummary['balance_due'] > 0 ? 'font-semibold text-amber-700' : 'text-slate-600' }}">Reste dû : {{ number_format($paymentSummary['balance_due'], 0, ',', ' ') }} F CFA</p></div>
        </div>
        @if ($order->returned_amount > 0)<p class="mt-4 text-sm text-slate-600">Valeur des articles retournés : {{ number_format($order->returned_amount, 0, ',', ' ') }} F CFA · solde restant : {{ number_format($order->outstandingAmount(), 0, ',', ' ') }} F CFA</p>@endif
        @foreach ($order->creditRedemptions as $redemption)<p class="mt-2 text-sm text-slate-600">Avoir utilisé : {{ $redemption->customerCredit->reference }} · {{ number_format($redemption->amount, 0, ',', ' ') }} F CFA</p>@endforeach
    </section>
    @if ($order->status !== 'cancelled')
        <section class="no-print mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="text-xl font-bold">Retour d’articles</h2>
            <p class="mt-1 text-sm text-slate-500">Le retour réintègre les articles en stock. Une dette est réduite d’abord ; les remboursements d’une vente encaissée sont effectués en espèces. Un excédent sur une vente à crédit devient un avoir client.</p>
            @if ($returnableItems->isNotEmpty())
                <form method="POST" action="{{ route('pos.orders.returns.store', $order) }}" class="mt-4 space-y-3" data-modal-title="Enregistrer un retour" data-modal-trigger="Créer un retour" data-modal-key="sales-return" data-modal-reopen="{{ old('_modal_form') === 'sales-return' ? 'true' : 'false' }}" data-modal-size="wide">
                    @csrf
                    <input type="hidden" name="_modal_form" value="sales-return">
                    @foreach ($returnableItems as $index => $line)
                        <div class="grid items-center gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[minmax(0,1fr)_120px]">
                            <input type="hidden" name="items[{{ $index }}][sales_order_item_id]" value="{{ $line['item']->id }}">
                            <div><p class="font-semibold">{{ $line['item']->product->name }}</p><p class="text-xs text-slate-500">{{ $line['remaining_quantity'] }} retournable(s) · remboursement restant possible : {{ number_format($line['remaining_amount'], 0, ',', ' ') }} F CFA</p></div>
                            <input name="items[{{ $index }}][quantity]" type="number" min="1" max="{{ $line['remaining_quantity'] }}" value="{{ old('items.'.$index.'.quantity') }}" placeholder="Qté" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endforeach
                    <textarea name="reason" rows="2" required maxlength="1000" placeholder="Motif du retour" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('reason') }}</textarea>
                    <button class="rounded-xl bg-amber-600 px-4 py-3 text-sm font-semibold text-white">Enregistrer le retour</button>
                </form>
            @else
                <p class="mt-3 text-sm text-slate-500">Tous les articles de cette commande ont déjà été retournés.</p>
            @endif
            @if ($order->returns->isNotEmpty())
                <h3 class="mt-6 font-semibold">Retours précédents</h3>
                <div class="mt-3 space-y-3">
                    @foreach ($order->returns as $return)
                        <article class="rounded-xl border border-slate-200 p-4 text-sm">
                            <div class="flex flex-wrap justify-between gap-2"><strong>{{ $return->reference }}</strong><span>{{ $return->processed_at->format('d/m/Y H:i') }} · {{ $return->processor->name }}</span></div>
                            <p class="mt-1 text-slate-600">{{ $return->reason }}</p>
                            <p class="mt-2">Total retourné : {{ number_format($return->total_amount, 0, ',', ' ') }} F CFA</p>
                            <p class="text-slate-600">Dette réduite : {{ number_format($return->debt_reduction_amount, 0, ',', ' ') }} F · Remboursé en espèces : {{ number_format($return->cash_refund_amount, 0, ',', ' ') }} F</p>
                            @if ($return->customerCredit)<p class="font-semibold text-cyan-700">Avoir créé : {{ $return->customerCredit->reference }} · {{ number_format($return->credit_issued_amount, 0, ',', ' ') }} F CFA</p>@endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
    <section class="no-print mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <h2 class="text-xl font-bold">Suivi de la commande</h2>
            <p class="mt-1 text-sm text-slate-600">Gérez le paiement, la préparation, le retrait ou la livraison, quel que soit le canal de vente.</p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-slate-200 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">État du paiement</p>
                <p class="mt-1 font-semibold">{{ $paymentSummary['label'] }}</p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progression du paiement" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $paymentSummary['progress'] }}">
                    <div class="h-full rounded-full bg-cyan-600" style="width: {{ $paymentSummary['progress'] }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ $paymentSummary['progress'] }} % {{ $order->transaction_type === 'trade' ? 'réglé, troc inclus' : 'du montant net réglé' }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Montant déjà payé</p>
                <p class="mt-1 text-lg font-bold">{{ number_format($paymentSummary['cash_paid_amount'], 0, ',', ' ') }} F CFA</p>
                <p class="mt-1 text-xs text-slate-500">Sur {{ number_format(max(0, $order->total_amount - $order->returned_amount), 0, ',', ' ') }} F CFA après retours</p>
            </article>
            <article class="rounded-xl border {{ $paymentSummary['balance_due'] > 0 ? 'border-amber-200 bg-amber-50' : 'border-green-200 bg-green-50' }} p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Solde restant</p>
                <p class="mt-1 text-lg font-bold">{{ number_format($paymentSummary['balance_due'], 0, ',', ' ') }} F CFA</p>
                @if ($canManageCustomerCredit && $paymentSummary['balance_due'] > 0)
                    <a href="{{ route('customers.show', $order->customer_id) }}" class="mt-2 inline-flex text-sm font-semibold text-cyan-700 underline underline-offset-2">Enregistrer un règlement dans la fiche client</a>
                @elseif ($order->payment_method === 'credit' && $paymentSummary['balance_due'] > 0)
                    <p class="mt-2 text-xs text-amber-800">Associez un client à cette vente pour suivre ses règlements.</p>
                @else
                    <p class="mt-2 text-xs text-slate-500">{{ $paymentSummary['balance_due'] > 0 ? 'Paiement à compléter' : 'Aucun solde à régler' }}</p>
                @endif
            </article>
        </div>

        @if ($order->status === 'paid' || $order->status === 'cancelled' || $order->payment_method === 'credit')
            <input form="order-status-form" type="hidden" name="status" value="{{ $order->status }}">
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                @if ($order->status === 'paid')
                    Le paiement est enregistré comme complet. Son statut ne peut plus être modifié ici.
                @elseif ($order->status === 'cancelled')
                    Cette commande est annulée et ne peut pas être réactivée.
                @else
                    Les paiements de cette vente à crédit se gèrent depuis la fiche client. La préparation et la remise restent modifiables ci-dessous.
                @endif
            </p>
        @endif

        <form id="order-status-form" method="POST" action="{{ route('pos.orders.status', $order) }}" class="mt-5 grid gap-4 sm:grid-cols-2" data-modal-title="Modifier le suivi de la commande" data-modal-trigger="Modifier le suivi" data-modal-key="order-status" data-modal-reopen="{{ old('_modal_form') === 'order-status' ? 'true' : 'false' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal_form" value="order-status">
            @if ($order->status !== 'paid' && $order->status !== 'cancelled' && $order->payment_method !== 'credit')
                <div>
                    <label for="order-status" class="mb-1 block text-sm font-medium">État de la commande</label>
                    <select id="order-status" name="status" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                        <option value="pending" @selected($order->status === 'pending')>En attente de paiement</option>
                        <option value="paid" @selected($order->status === 'paid')>Paiement complet reçu</option>
                        @if ($order->paid_amount === 0)
                            <option value="cancelled" @selected($order->status === 'cancelled')>Annuler la commande</option>
                        @endif
                    </select>
                </div>
            @endif
            <div>
                <label for="fulfillment-status" class="mb-1 block text-sm font-medium">Préparation, retrait ou livraison</label>
                <select id="fulfillment-status" name="fulfillment_status" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                    <option value="pending" @selected($order->fulfillment_status === 'pending')>À préparer</option>
                    <option value="preparing" @selected($order->fulfillment_status === 'preparing')>En préparation</option>
                    <option value="ready" @selected($order->fulfillment_status === 'ready')>Prête à être remise</option>
                    <option value="picked_up" @selected($order->fulfillment_status === 'picked_up')>Retirée / prise en charge</option>
                    <option value="in_transit" @selected($order->fulfillment_status === 'in_transit')>En cours de livraison</option>
                    <option value="delivered" @selected($order->fulfillment_status === 'delivered')>Livrée / remise au client</option>
                    <option value="failed" @selected($order->fulfillment_status === 'failed')>Échec de livraison</option>
                    <option value="returned" @selected($order->fulfillment_status === 'returned')>Retournée à la boutique</option>
                </select>
            </div>
            <details class="rounded-xl border border-slate-200 p-4 sm:col-span-2" @if ($order->delivery_zone || $order->delivery_person || $order->delivery_address) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">Informations de remise ou de livraison <span class="font-normal text-slate-500">(facultatif)</span></summary>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="delivery-zone" class="mb-1 block text-sm font-medium">Zone</label>
                        <input id="delivery-zone" name="delivery_zone" value="{{ $order->delivery_zone }}" placeholder="Ex. Dakar Plateau" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                    </div>
                    <div>
                        <label for="delivery-person" class="mb-1 block text-sm font-medium">Livreur ou personne chargée de la remise</label>
                        <input id="delivery-person" name="delivery_person" value="{{ $order->delivery_person }}" placeholder="Nom du livreur ou du responsable" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="delivery-address" class="mb-1 block text-sm font-medium">Adresse de livraison</label>
                        <input id="delivery-address" name="delivery_address" value="{{ $order->delivery_address }}" placeholder="Adresse, quartier ou point de remise" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                    </div>
                </div>
            </details>
            <button class="rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white sm:col-span-2">Enregistrer le suivi</button>
        </form>
    </section>
</main>
<style>
    @page { size: A4; margin: 14mm; }
    @media print {
        .no-print { display: none !important; }
        html, body { width: 100% !important; height: auto !important; min-height: 0 !important; overflow: visible !important; background: #fff !important; color: #0f172a !important; }
        main { max-width: none !important; padding: 0 !important; }
        .print-sheet { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
        .print-header { border-bottom: 2px solid #0f172a; background: #fff !important; color: #0f172a !important; }
        .print-header * { color: #0f172a !important; }
        .print-table-wrap { overflow: visible !important; }
        .print-table { width: 100% !important; min-width: 0 !important; }
        .print-table th, .print-table td { padding: .45rem .35rem !important; }
        tr { break-inside: avoid; }
    }
</style>
</body>
</html>
