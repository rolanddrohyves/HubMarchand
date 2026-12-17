@extends('analytics.reports.layout')

@section('title', 'Rentabilité')

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['Chiffre d’affaires net', $profitSummary['revenue'], 'text-cyan-800'],
            ['Coût des marchandises vendues', $profitSummary['cost'], 'text-slate-950'],
            ['Marge brute', $profitSummary['gross'], $profitSummary['gross'] >= 0 ? 'text-emerald-700' : 'text-red-700'],
            ['Dépenses enregistrées', $profitSummary['expenses'], 'text-red-700'],
            ['Résultat estimé (bénéfice ou perte)', $profitSummary['net'], $profitSummary['net'] >= 0 ? 'text-emerald-700' : 'text-red-700'],
            ['Taux de marge brute', number_format($profitSummary['margin_rate'], 1, ',', ' ').' %', 'text-slate-950'],
        ] as [$label, $value, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-2xl font-bold {{ $color }}">{{ is_numeric($value) ? number_format($value, 0, ',', ' ').' '.$currencyLabel : $value }}</p>
            </article>
        @endforeach
    </section>

    <div class="mt-5 rounded-2xl border border-cyan-200 bg-cyan-50 p-5">
        <p class="text-sm font-semibold text-cyan-950">Ventes nécessaires pour couvrir les dépenses (estimation)</p>
        <p class="mt-1 text-2xl font-bold text-cyan-900">{{ $profitSummary['break_even'] === null ? 'Non calculable sur cette période' : number_format($profitSummary['break_even'], 0, ',', ' ').' '.$currencyLabel }}</p>
        <p class="mt-1 text-sm text-cyan-800">Estimation basée sur la marge brute et les dépenses enregistrées ici; les frais non déclarés ne sont pas inclus.</p>
    </div>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Marge par produit</h2>
        <p class="mt-1 text-sm text-slate-500">La marge produit est calculée après déduction des articles retournés.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Produit</th><th class="px-3 py-3">Référence produit</th><th class="px-3 py-3 text-right">Articles vendus</th><th class="px-3 py-3 text-right">Montant net des ventes</th><th class="px-3 py-3 text-right">Marge brute</th><th class="px-3 py-3 text-right">Marge (%)</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($productMargins as $product)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $product->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $product->sku }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->units, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->revenue, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td @class(['px-3 py-3 text-right font-semibold', 'text-emerald-700' => $product->margin >= 0, 'text-red-700' => $product->margin < 0])>{{ number_format($product->margin, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ $product->revenue > 0 ? number_format(($product->margin / $product->revenue) * 100, 1, ',', ' ').' %' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-10 text-center text-slate-500">Aucune vente de produit sur cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $productMargins->links() }}</div>
    </article>
@endsection
