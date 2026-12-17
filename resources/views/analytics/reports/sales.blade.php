@extends('analytics.reports.layout')

@section('title', 'Ventes')

@section('actions')
    @include('partials.export-actions', ['resource' => 'orders'])
@endsection

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Commandes payées', number_format($salesSummary->count, 0, ',', ' '), 'text-slate-950'],
            ['CA brut', number_format($salesSummary->gross, 0, ',', ' ').' '.$currencyLabel, 'text-slate-950'],
            ['Retours déduits', number_format($salesSummary->returned, 0, ',', ' ').' '.$currencyLabel, 'text-red-700'],
            ['Montant net des ventes', number_format($salesSummary->net, 0, ',', ' ').' '.$currencyLabel, 'text-cyan-800'],
            ['Montant encaissé', number_format($salesSummary->collected, 0, ',', ' ').' '.$currencyLabel, 'text-emerald-700'],
            ['Troc enregistrés', number_format($tradeSummary->count, 0, ',', ' '), 'text-amber-800'],
            ['Valeur reçue en troc', number_format($tradeSummary->received_value, 0, ',', ' ').' '.$currencyLabel, 'text-amber-800'],
        ] as [$label, $value, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-xl font-bold {{ $color }}">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-6 grid gap-6">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Toutes les commandes</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $pendingCount }} en attente · {{ $cancelledCount }} annulée(s)</p>
                </div>
                <a href="{{ route('pos.index') }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900">Ouvrir la caisse →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[78rem] text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-3 py-3">Référence</th><th class="px-3 py-3">Date</th><th class="px-3 py-3">Client</th><th class="px-3 py-3">Canal</th><th class="px-3 py-3">Opération</th><th class="px-3 py-3">Article reçu en troc</th><th class="px-3 py-3">Statut</th><th class="px-3 py-3 text-right">Articles</th><th class="px-3 py-3 text-right">Brut</th><th class="px-3 py-3 text-right">Retours</th><th class="px-3 py-3 text-right">Net</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $order)
                            <tr>
                                <td class="px-3 py-3 font-semibold text-slate-800">{{ $order->reference }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $order->ordered_at?->setTimezone($store->timezone ?: config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $order->customer?->name ?? $order->customer_name ?? 'Client de passage' }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ ['pos' => 'Boutique', 'ecommerce' => 'Boutique en ligne', 'social' => 'Réseaux sociaux'][$order->source] ?? ucfirst($order->source) }}</td>
                                <td class="px-3 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-50 text-amber-800' => $order->transaction_type === 'trade', 'bg-slate-100 text-slate-700' => $order->transaction_type !== 'trade'])>{{ $order->transaction_type === 'trade' ? 'Troc' : 'Vente simple' }}</span></td>
                                <td class="px-3 py-3 text-slate-600">{{ $order->transaction_type === 'trade' ? ($order->tradeInProduct?->name ?? $order->trade_in_name).' · '.number_format($order->trade_in_value, 0, ',', ' ').' '.$currencyLabel : '—' }}</td>
                                <td class="px-3 py-3">
                                    <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $order->status === 'paid', 'bg-amber-50 text-amber-700' => $order->status === 'pending', 'bg-red-50 text-red-700' => $order->status === 'cancelled'])>{{ ['paid' => 'Payée', 'pending' => 'En attente', 'cancelled' => 'Annulée'][$order->status] ?? $order->status }}</span>
                                </td>
                                <td class="px-3 py-3 text-right text-slate-600">{{ $order->items_count }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($order->total_amount, 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right text-red-700">{{ number_format($order->returned_amount, 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right font-semibold">{{ number_format(max(0, $order->total_amount - $order->returned_amount), 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right"><a href="{{ route('pos.orders.show', $order) }}" class="font-semibold text-cyan-700 hover:text-cyan-900">Détail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="px-3 py-10 text-center text-slate-500">Aucune commande sur cette période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $orders->links() }}</div>
        </article>
    </section>
@endsection
