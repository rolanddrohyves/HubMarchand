@extends('analytics.reports.layout')

@section('title', 'Troc')

@section('actions')
    <a href="{{ route('pos.index') }}" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Ouvrir la caisse</a>
@endsection

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Échanges enregistrés', number_format($tradeSummary->count, 0, ',', ' ')],
            ['Valeur des articles reçus', number_format($tradeSummary->received_value, 0, ',', ' ').' '.$currencyLabel],
            ['Valeur nette des commandes', number_format($tradeSummary->net_order_value, 0, ',', ' ').' '.$currencyLabel],
            ['Montant encaissé hors troc', number_format($tradeSummary->cash_collected, 0, ',', ' ').' '.$currencyLabel],
            ['Solde restant à régler', number_format($tradeSummary->balance_due, 0, ',', ' ').' '.$currencyLabel],
        ] as [$label, $value])
            <article class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-xl font-bold text-amber-900">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Échanges et articles reçus</h2>
        <p class="mt-1 text-sm text-slate-500">La valeur reçue est déduite du montant de la commande; les articles cédés sont ensuite intégrés au stock.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[72rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-3 py-3">Référence</th><th class="px-3 py-3">Date</th><th class="px-3 py-3">Client</th><th class="px-3 py-3">Articles cédés</th><th class="px-3 py-3">Article reçu</th><th class="px-3 py-3 text-right">Valeur reçue</th><th class="px-3 py-3 text-right">Montant encaissé</th><th class="px-3 py-3 text-right">Solde restant</th><th class="px-3 py-3">Statut</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tradeOrders as $order)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $order->reference }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $order->ordered_at?->setTimezone($store->timezone ?: config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $order->customer?->name ?? $order->customer_name ?? 'Client de passage' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $order->items->map(fn ($item): string => ($item->product?->name ?? 'Produit supprimé').' × '.$item->quantity)->join(', ') ?: '—' }}</td>
                            <td class="px-3 py-3 font-medium text-slate-800">{{ $order->tradeInProduct?->name ?? $order->trade_in_name ?? 'Non renseigné' }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($order->trade_in_value, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format(max(0, $order->paid_amount - $order->trade_in_value), 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format(max(0, $order->total_amount - $order->paid_amount - $order->returned_amount), 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $order->status === 'paid', 'bg-amber-50 text-amber-700' => $order->status === 'pending', 'bg-red-50 text-red-700' => $order->status === 'cancelled'])>{{ ['paid' => 'Payée', 'pending' => 'En attente', 'cancelled' => 'Annulée'][$order->status] ?? $order->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-3 py-10 text-center text-slate-500">Aucun échange sur cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $tradeOrders->links() }}</div>
    </article>
@endsection
