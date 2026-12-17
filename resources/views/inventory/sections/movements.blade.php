<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div><h2 class="text-xl font-bold text-slate-950">Journal des mouvements</h2><p class="mt-1 text-sm text-slate-500">Historique des entrées, sorties et ajustements du stock.</p></div>
        <a href="{{ route('inventory.index', ['section' => 'products']) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Gérer les quantités
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
    </div>

    @if ($movements->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
            <h3 class="font-bold text-slate-900">Aucun mouvement enregistré</h3>
            <p class="mt-1 text-sm text-slate-500">Les entrées, sorties et ajustements apparaîtront ici.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead><tr class="text-xs uppercase tracking-wide text-slate-500"><th class="px-3 py-3">Date</th><th class="px-3 py-3">Produit</th><th class="px-3 py-3">Opération</th><th class="px-3 py-3">Quantité</th><th class="px-3 py-3">Stock après</th><th class="px-3 py-3">Motif</th><th class="px-3 py-3"><span class="sr-only">Action</span></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($movements as $movement)
                        <tr class="hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ $movement->created_at->format(($store->date_format ?: 'd/m/Y').' H:i') }}</td>
                            <td class="px-3 py-3 font-semibold text-slate-900">{{ $movement->product->name }}<span class="mt-0.5 block text-xs font-normal text-slate-500">Réf. {{ $movement->product->sku }}</span></td>
                            <td class="px-3 py-3">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $movement->type === 'entry',
                                    'bg-rose-50 text-rose-800' => $movement->type === 'exit',
                                    'bg-sky-50 text-sky-800' => $movement->type === 'adjustment',
                                ])>{{ ['entry' => 'Entrée', 'exit' => 'Sortie', 'adjustment' => 'Ajustement'][$movement->type] }}</span>
                            </td>
                            <td class="px-3 py-3 font-semibold">{{ $movement->quantity }}</td>
                            <td class="px-3 py-3">{{ $movement->stock_after }}</td>
                            <td class="px-3 py-3 text-slate-500">{{ $movement->reason ?: ($movement->note ?: '—') }}</td>
                            <td class="px-3 py-3 text-right"><a href="{{ route('inventory.products.show', $movement->product) }}" class="font-semibold text-cyan-700 hover:text-cyan-900">Fiche</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $movements->links() }}</div>
    @endif
</section>
