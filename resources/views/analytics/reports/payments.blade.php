@extends('analytics.reports.layout')

@section('title', 'Paiements')

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Ventes nettes', number_format($paymentSummary['sales'], 0, ',', ' ').' '.$currencyLabel],
            ['Encaissé ventes + crédits', number_format($paymentSummary['collected'], 0, ',', ' ').' '.$currencyLabel],
            ['Règlements de crédits reçus', number_format($paymentSummary['credit_repayments'], 0, ',', ' ').' '.$currencyLabel],
            ['Solde restant à recevoir', number_format($paymentSummary['outstanding'], 0, ',', ' ').' '.$currencyLabel],
        ] as [$label, $value])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-xl font-bold text-slate-950">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-6 grid gap-6 xl:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-slate-950">Ventes par mode de paiement</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[28rem] text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Moyen de paiement</th><th class="px-3 py-3 text-right">Ventes</th><th class="px-3 py-3 text-right">Montant net des ventes</th><th class="px-3 py-3 text-right">Montant encaissé</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($salesByMethod as $method)
                            <tr>
                                <td class="px-3 py-3 font-semibold">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire', 'credit' => 'Crédit'][$method->payment_method] ?? ucfirst(str_replace('_', ' ', $method->payment_method)) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($method->sales_count, 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($method->sales_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($method->collected_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">Aucune vente payée sur cette période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-slate-950">Règlements des ventes à crédit</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[30rem] text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Date</th><th class="px-3 py-3">Client / commande</th><th class="px-3 py-3">Mode</th><th class="px-3 py-3 text-right">Montant</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($creditPayments as $payment)
                            <tr>
                                <td class="px-3 py-3 text-slate-600">{{ $payment->paid_at?->format('d/m/Y') }}</td>
                                <td class="px-3 py-3"><span class="font-semibold">{{ $payment->customer?->name ?? 'Client' }}</span><span class="block text-xs text-slate-500">{{ $payment->order?->reference }}</span></td>
                                <td class="px-3 py-3 text-slate-600">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'][$payment->payment_method] ?? ucfirst($payment->payment_method) }}</td>
                                <td class="px-3 py-3 text-right font-semibold">{{ number_format($payment->amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">Aucun règlement de crédit sur cette période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $creditPayments->links() }}</div>
        </article>
    </section>
@endsection
