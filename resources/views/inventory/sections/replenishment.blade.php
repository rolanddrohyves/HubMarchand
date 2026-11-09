<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5"><h2 class="text-xl font-bold text-slate-950">Bons de commande</h2><p class="mt-1 text-sm text-slate-500">Suivez vos commandes fournisseur et réceptionnez les produits pour mettre le stock à jour.</p></div>
        @if ($purchaseOrders->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                <h3 class="font-bold text-slate-900">Aucun bon de commande</h3>
                <p class="mt-1 text-sm text-slate-500">Créez un bon pour suivre le prochain réapprovisionnement.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($purchaseOrders as $order)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-slate-900">{{ $order->reference }}</h3>
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-amber-50 text-amber-800' => $order->status === 'ordered',
                                        'bg-emerald-50 text-emerald-800' => $order->status === 'received',
                                        'bg-slate-100 text-slate-600' => ! in_array($order->status, ['ordered', 'received'], true),
                                    ])>{{ ['ordered' => 'En attente de réception', 'received' => 'Réceptionné'][$order->status] ?? $order->status }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ $order->supplier->name }} · créé le {{ $order->created_at->format($store->date_format ?: 'd/m/Y') }}</p>
                            </div>
                            <p class="font-bold text-slate-900">{{ number_format($order->total_amount, 0, ',', ' ') }} F CFA</p>
                        </div>
                        <ul class="mt-4 space-y-1 border-t border-slate-100 pt-3 text-sm text-slate-600">
                            @foreach ($order->items as $item)
                                <li class="flex justify-between gap-3"><span>{{ $item->product->name }}</span><span>{{ $item->quantity }} × {{ number_format($item->unit_price, 0, ',', ' ') }} F CFA</span></li>
                            @endforeach
                        </ul>
                        @if ($order->expected_at)
                            <p class="mt-3 text-xs text-slate-500">Livraison attendue : {{ $order->expected_at->format($store->date_format ?: 'd/m/Y') }}</p>
                        @endif
                        @if ($order->status === 'ordered')
                            <form method="POST" action="{{ route('inventory.purchase-orders.receive', $order) }}" class="mt-4 border-t border-slate-100 pt-3">
                                @csrf
                                <button class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">Réceptionner et mettre à jour le stock</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-5">{{ $purchaseOrders->links() }}</div>
        @endif
    </section>

    <section class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5"><h2 class="text-lg font-bold text-slate-950">Créer un réapprovisionnement</h2><p class="mt-1 text-sm text-slate-500">Préparez une commande auprès d’un fournisseur.</p></div>
        @if ($suppliers->isEmpty() || $products->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Informations manquantes</p>
                <p class="mt-1">Ajoutez au moins un fournisseur et un produit actif avant de créer un bon de commande.</p>
                @if ($suppliers->isEmpty())
                    <a href="{{ route('inventory.index', ['section' => 'suppliers']) }}" class="mt-3 inline-flex font-semibold underline">Ajouter un fournisseur</a>
                @endif
                @if ($products->isEmpty())
                    <a href="{{ route('inventory.index', ['section' => 'products']) }}" class="mt-2 inline-flex font-semibold underline">Ajouter un produit</a>
                @endif
            </div>
        @else
            <form method="POST" action="{{ route('inventory.purchase-orders.store') }}" class="grid gap-3" data-modal-title="Créer un réapprovisionnement" data-modal-trigger="Créer un bon de commande" data-modal-key="purchase-order-create" data-modal-reopen="{{ old('_modal_form') === 'purchase-order-create' ? 'true' : 'false' }}" data-modal-size="wide">
                @csrf
                <input type="hidden" name="_modal_form" value="purchase-order-create">
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Fournisseur<select name="supplier_id" required class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-normal"><option value="">Choisir un fournisseur</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Produit<select name="product_id" required class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-normal"><option value="">Choisir un produit</option>@foreach ($products as $product)<option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} · {{ $product->stock_quantity }} en stock</option>@endforeach</select></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Quantité commandée<input name="quantity" type="number" min="1" required value="{{ old('quantity') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Prix d’achat unitaire (F CFA)<input name="unit_price" type="number" min="0" required value="{{ old('unit_price') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Date de livraison prévue<input name="expected_at" type="date" value="{{ old('expected_at') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Notes<textarea name="notes" rows="3" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal">{{ old('notes') }}</textarea></label>
                <button class="rounded-xl bg-cyan-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Créer le bon de commande</button>
            </form>
        @endif
    </section>
</div>
