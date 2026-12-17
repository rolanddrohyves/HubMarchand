@extends('analytics.reports.layout')

@section('title', 'Produits')

@section('actions')
    @include('partials.export-actions', ['resource' => 'products'])
@endsection

@section('content')
    <section class="grid gap-4 sm:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Unités vendues nettes des retours</p>
            <p class="mt-3 text-2xl font-bold">{{ number_format($productSummary['units'], 0, ',', ' ') }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Références vendues</p>
            <p class="mt-3 text-2xl font-bold">{{ number_format($productSummary['references'], 0, ',', ' ') }}</p>
        </article>
    </section>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Contribution des produits</h2>
        <p class="mt-1 text-sm text-slate-500">Classement par montant net des ventes, après déduction des retours.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[78rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Produit</th><th class="px-3 py-3">Référence produit</th><th class="px-3 py-3">Catégorie</th><th class="px-3 py-3">Nature</th><th class="px-3 py-3">Provenance</th><th class="px-3 py-3">Fournisseur(s)</th><th class="px-3 py-3 text-right">Articles vendus</th><th class="px-3 py-3 text-right">Montant net des ventes</th><th class="px-3 py-3 text-right">Marge</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($productPerformance as $product)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $product->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $product->sku }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $product->category ?: 'Sans catégorie' }}</td>
                            <td class="px-3 py-3">{{ $product->is_trade_item ? 'Article de troc' : 'Vente simple' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $product->provenance ?: 'Non renseignée' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $product->product?->suppliers->pluck('name')->join(', ') ?: 'Aucun fournisseur' }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->units, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ number_format($product->revenue, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->margin, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-3 py-10 text-center text-slate-500">Aucun article vendu sur cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $productPerformance->links() }}</div>
    </article>
@endsection
