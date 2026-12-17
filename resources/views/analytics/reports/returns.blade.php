@extends('analytics.reports.layout')

@section('title', 'Retours')

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Nombre de retours', number_format($returnSummary->count, 0, ',', ' ')],
            ['Valeur retournée', number_format($returnSummary->total, 0, ',', ' ').' '.$currencyLabel],
            ['Remboursements espèces', number_format($returnSummary->cash, 0, ',', ' ').' '.$currencyLabel],
            ['Dette réduite / avoirs', number_format($returnSummary->debt + $returnSummary->credit, 0, ',', ' ').' '.$currencyLabel],
        ] as [$label, $value])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-xl font-bold text-slate-950">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Historique des retours</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[70rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Référence</th><th class="px-3 py-3">Date</th><th class="px-3 py-3">Commande / client</th><th class="px-3 py-3">Articles retournés</th><th class="px-3 py-3">Motif</th><th class="px-3 py-3 text-right">Total</th><th class="px-3 py-3 text-right">Espèces</th><th class="px-3 py-3 text-right">Dette réduite</th><th class="px-3 py-3 text-right">Avoir</th><th class="px-3 py-3">Traité par</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($returns as $return)
                        <tr>
                            <td class="px-3 py-3 font-semibold">{{ $return->reference }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $return->processed_at?->setTimezone($store->timezone ?: config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-3"><span>{{ $return->order?->reference }}</span><span class="block text-xs text-slate-500">{{ $return->order?->customer?->name ?? $return->order?->customer_name ?? 'Client de passage' }}</span></td>
                            <td class="px-3 py-3">
                                @forelse ($return->items as $item)
                                    <span class="block">{{ $item->product_name }} × {{ $item->quantity }}</span>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </td>
                            <td class="max-w-56 truncate px-3 py-3 text-slate-600" title="{{ $return->reason }}">{{ $return->reason }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ number_format($return->total_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($return->cash_refund_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($return->debt_reduction_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($return->credit_issued_amount, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3">{{ $return->processor?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-10 text-center text-slate-500">Aucun retour traité sur cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $returns->links() }}</div>
    </article>
@endsection
