@extends('analytics.reports.layout')

@section('title', 'Stock')

@section('actions')
    <a href="{{ route('inventory.index') }}" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">Gérer les stocks</a>
@endsection

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        @foreach ([
            ['Références', number_format($stockSummary['products'], 0, ',', ' '), 'text-slate-950'],
            ['Articles de troc', number_format($stockSummary['trade_items'], 0, ',', ' '), 'text-amber-800'],
            ['Unités physiques', number_format($stockSummary['units'], 0, ',', ' '), 'text-slate-950'],
            ['Valeur estimée', number_format($stockSummary['value'], 0, ',', ' ').' '.$currencyLabel, 'text-cyan-800'],
            ['À réapprovisionner', number_format($stockSummary['low_stock'], 0, ',', ' '), 'text-amber-700'],
            ['Entrées / sorties', '+'.number_format($stockSummary['incoming'], 0, ',', ' ').' / −'.number_format($stockSummary['outgoing'], 0, ',', ' '), 'text-slate-950'],
        ] as [$label, $value, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-xl font-bold {{ $color }}">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">État actuel du catalogue</h2>
        <p class="mt-1 text-sm text-slate-500">Les packs affichent leur quantité disponible; la valeur globale ne recompte pas les produits qui les composent.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[78rem] text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Produit</th><th class="px-3 py-3">Référence produit</th><th class="px-3 py-3">Nature</th><th class="px-3 py-3">Provenance</th><th class="px-3 py-3">Fournisseur(s)</th><th class="px-3 py-3 text-right">Quantité disponible</th><th class="px-3 py-3 text-right">Stock minimum</th><th class="px-3 py-3 text-right">Prix d’achat unitaire</th><th class="px-3 py-3 text-right">Valeur estimée</th><th class="px-3 py-3">État</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $product->name }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $product->sku }}</td>
                            <td class="px-3 py-3">{{ $product->is_trade_item ? 'Article de troc' : 'Vente simple' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $product->provenance ?: 'Non renseignée' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $product->suppliers->pluck('name')->join(', ') ?: 'Aucun fournisseur' }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ number_format($product->report_stock, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right text-slate-600">{{ number_format($product->minimum_stock, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->purchase_price, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($product->report_value, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-50 text-amber-800' => $product->report_low_stock, 'bg-emerald-50 text-emerald-700' => ! $product->report_low_stock])>{{ $product->report_low_stock ? 'À réapprovisionner' : 'Disponible' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-10 text-center text-slate-500">Aucun produit enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $products->links() }}</div>
    </article>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Historique des mouvements</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Date</th><th class="px-3 py-3">Produit</th><th class="px-3 py-3">Type</th><th class="px-3 py-3 text-right">Quantité</th><th class="px-3 py-3 text-right">Stock après</th><th class="px-3 py-3">Motif</th><th class="px-3 py-3">Utilisateur</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $movement)
                        @php($movementQuantity = $movement->type === 'exit' ? -abs($movement->quantity) : $movement->quantity)
                        <tr>
                            <td class="px-3 py-3 text-slate-600">{{ $movement->created_at?->setTimezone($store->timezone ?: config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-3 font-medium">{{ $movement->product?->name }}</td>
                            <td class="px-3 py-3">{{ ucfirst($movement->type) }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ $movementQuantity > 0 ? '+' : '' }}{{ number_format($movementQuantity, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($movement->stock_after, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3">{{ $movement->reason ?: $movement->note ?: '—' }}</td>
                            <td class="px-3 py-3">{{ $movement->user?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-10 text-center text-slate-500">Aucun mouvement sur cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $movements->links() }}</div>
    </article>
@endsection
