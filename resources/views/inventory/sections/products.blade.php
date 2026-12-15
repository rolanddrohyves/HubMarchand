<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-600">
        Produits actifs : <span class="font-semibold text-slate-900">{{ $activeProductCount }}</span>
        @if ($productLimit !== null)
            sur {{ $productLimit }}. Les produits inactifs et leurs données sont conservés.
        @else
            · limite illimitée
        @endif
    </p>
    @if ($productLimit !== null && $activeProductCount >= $productLimit)
        @if ($isStoreOwner)
            <a href="{{ route('subscription.index') }}" class="rounded-xl border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm font-semibold text-cyan-800 hover:bg-cyan-100">Voir les forfaits supérieurs</a>
        @endif
    @endif
    <button type="button" id="open-add-product-modal" @disabled($productLimit !== null && $activeProductCount >= $productLimit) class="inline-flex items-center gap-2 rounded-xl bg-cyan-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-100 disabled:cursor-not-allowed disabled:bg-slate-400">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
        {{ $productLimit !== null && $activeProductCount >= $productLimit ? 'Limite atteinte' : 'Ajouter un produit' }}
    </button>
</div>

<dialog id="add-product-modal" aria-labelledby="add-product-title" data-reopen="{{ old('_form') === 'product-create' ? 'true' : 'false' }}" class="m-auto max-h-[92vh] w-[min(56rem,calc(100%-1rem))] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50">
    <div class="p-5 sm:p-7">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Catalogue</p><h2 id="add-product-title" class="mt-1 text-xl font-bold text-slate-950">Ajouter un produit</h2><p class="mt-1 text-sm text-slate-500">Complétez la fiche et le stock initial.</p></div>
            <button type="button" id="close-add-product-modal" class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Fermer la fenêtre">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        @if (old('_form') === 'product-create' && $errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('inventory.products.store') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-product-form data-stock-editable="true">
                @csrf
                <input type="hidden" name="_form" value="product-create">
                <input type="hidden" name="custom_attributes_present" value="1">
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Nom du produit<input name="name" required value="{{ old('name') }}" placeholder="Ex. Café moulu" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Référence / SKU<input name="sku" required value="{{ old('sku') }}" placeholder="Ex. CAF-001" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Code-barres<input name="barcode" value="{{ old('barcode') }}" placeholder="Facultatif" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Catégorie<input name="category" value="{{ old('category') }}" placeholder="Ex. Épicerie" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Type de produit<select name="product_type" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal"><option value="standard" @selected(old('product_type', 'standard') === 'standard')>Produit courant</option><option value="fashion" @selected(old('product_type') === 'fashion')>Mode et habillement</option><option value="electronics" @selected(old('product_type') === 'electronics')>Électronique</option><option value="bundle" @selected(old('product_type') === 'bundle')>Lot ou kit</option><option value="other" @selected(old('product_type') === 'other')>Autre</option></select></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Marque<input name="brand" value="{{ old('brand') }}" placeholder="Facultatif" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Unité de vente<input name="unit" required value="{{ old('unit', 'unité') }}" placeholder="Ex. pièce, kg, litre" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2 xl:col-span-3">Description<textarea name="description" rows="2" placeholder="Détails utiles pour identifier le produit" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">{{ old('description') }}</textarea></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700" data-stock-field>Stock initial<input name="stock_quantity" type="number" min="0" required value="{{ old('stock_quantity', 0) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Seuil minimum<input name="minimum_stock" type="number" min="0" required value="{{ old('minimum_stock', 0) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Prix d’achat (F CFA)<input name="purchase_price" type="number" min="0" required value="{{ old('purchase_price') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Prix de vente (F CFA)<input name="unit_price" type="number" min="0" required value="{{ old('unit_price') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
                <label class="grid gap-1.5 text-sm font-medium text-slate-700">Photo<input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" data-product-image-input class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold"><span class="text-xs font-normal text-slate-500">Les photos volumineuses sont optimisées automatiquement avant l’envoi.</span><span data-image-upload-status role="status" aria-live="polite" class="text-xs font-normal text-slate-600"></span></label>

                <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3" data-bundle-section>
                    <div><h3 class="text-sm font-bold text-slate-800">Gestion du lot ou kit</h3><p class="mt-1 text-xs text-slate-500">Utilisez un stock autonome ou calculez le disponible à partir des composants.</p></div>
                    <label class="grid max-w-sm gap-1.5 text-sm font-medium text-slate-700">Mode de gestion<select name="bundle_mode" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal"><option value="standalone" @selected(old('bundle_mode', 'standalone') === 'standalone')>Stock autonome</option><option value="components" @selected(old('bundle_mode') === 'components')>Composition liée</option></select></label>
                    <fieldset class="grid gap-3" data-components-fieldset>
                        <legend class="text-xs font-semibold text-slate-700">Composants et quantités par kit</legend>
                        <div class="grid gap-2" data-components-list>
                            @foreach (old('components', []) as $index => $component)
                                <div class="component-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_8rem_auto]">
                                    <select name="components[{{ $index }}][product_id]" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Choisir un produit</option>@foreach ($componentProducts as $componentProduct)<option value="{{ $componentProduct->id }}" @selected((int) ($component['product_id'] ?? 0) === $componentProduct->id)>{{ $componentProduct->name }} · {{ $componentProduct->sku }}</option>@endforeach</select>
                                    <input name="components[{{ $index }}][quantity]" type="number" min="1" required value="{{ $component['quantity'] ?? 1 }}" aria-label="Quantité par kit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <button type="button" class="remove-component rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="add-component justify-self-start rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter un composant</button>
                    </fieldset>
                </section>

                <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div><h3 class="text-sm font-bold text-slate-800">Caractéristiques complémentaires</h3><p class="mt-1 text-xs text-slate-500">Ajoutez les informations propres à ce produit : taille, couleur, matière, garantie, modèle, capacité…</p></div>
                        <button type="button" class="add-attribute rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter un attribut</button>
                    </div>
                    <div class="grid gap-2" data-attributes-list>
                        @foreach (old('custom_attributes', []) as $index => $attribute)
                            <div class="attribute-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                                <input name="custom_attributes[{{ $index }}][name]" required value="{{ $attribute['name'] ?? '' }}" placeholder="Nom (ex. Couleur)" aria-label="Nom de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="custom_attributes[{{ $index }}][value]" required value="{{ $attribute['value'] ?? '' }}" placeholder="Valeur (ex. Bleu)" aria-label="Valeur de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button type="button" class="remove-attribute rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div><h3 class="text-sm font-bold text-slate-800">Variantes</h3><p class="mt-1 text-xs text-slate-500">Ajoutez des tailles, couleurs ou références différentes si nécessaire.</p></div>
                        <button type="button" id="add-variant" data-add-variant class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">Ajouter une variante</button>
                    </div>
                    <div id="variants" data-variants-list class="grid gap-3"></div>
                </div>
                <div class="flex flex-wrap justify-end gap-3 sm:col-span-2 xl:col-span-3">
                    <button type="button" id="cancel-add-product-modal" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</button>
                    <button class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Enregistrer le produit</button>
                </div>
        </form>
    </div>
</dialog>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div><h2 class="text-xl font-bold text-slate-950">Catalogue produits</h2><p class="mt-1 text-sm text-slate-500">Consultez et gérez les fiches et niveaux de stock.</p></div>
        <form method="GET" action="{{ route('inventory.index') }}" class="grid gap-2 sm:grid-cols-[minmax(12rem,1fr)_auto_auto]">
            <input type="hidden" name="section" value="products">
            <input name="search" value="{{ request('search') }}" placeholder="Nom, référence, catégorie" aria-label="Rechercher un produit" class="min-w-0 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">
            <select name="stock" aria-label="Filtrer par niveau de stock" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                <option value="">Tous les niveaux</option>
                <option value="low" @selected(request('stock') === 'low')>Sous le seuil minimum</option>
            </select>
            <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">Rechercher</button>
        </form>
    </div>

    @if ($products->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-500 shadow-sm">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/></svg>
            </div>
            <h3 class="mt-4 font-bold text-slate-900">Aucun produit trouvé</h3>
            <p class="mt-1 text-sm text-slate-500">Modifiez votre recherche ou ajoutez un produit au catalogue.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
            @foreach ($products as $product)
                <li class="grid gap-4 p-4 transition hover:bg-slate-50/70 sm:p-5 xl:grid-cols-[minmax(15rem,1.2fr)_minmax(20rem,1fr)_auto] xl:items-center">
                    <div class="flex min-w-0 items-center gap-4">
                        @if ($product->image_path)
                            <img src="{{ asset('storage/'.$product->image_path) }}" alt="" class="h-14 w-14 shrink-0 rounded-xl object-cover">
                        @else
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="truncate font-bold text-slate-950">{{ $product->name }}</h3>
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                    'bg-amber-50 text-amber-800' => $product->isLowStock(),
                                    'bg-emerald-50 text-emerald-800' => ! $product->isLowStock(),
                                ])>{{ $product->isLowStock() ? 'Stock bas' : 'En stock' }}</span>
                            </div>
                            <p class="mt-1 truncate text-xs text-slate-500">{{ $product->sku }}{{ $product->category ? ' · '.$product->category : '' }} · {{ $product->unit }}</p>
                            <p class="mt-1 truncate text-xs text-slate-500">{{ $product->brand ?: ['standard' => 'Produit courant', 'fashion' => 'Mode', 'electronics' => 'Électronique', 'bundle' => 'Lot / kit', 'other' => 'Autre'][$product->product_type] }}</p>
                            <p class="mt-1 truncate text-xs text-slate-500">{{ $product->suppliers->pluck('name')->join(', ') ?: 'Aucun fournisseur associé' }}</p>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-4 xl:grid-cols-4">
                        <div><dt class="text-xs text-slate-500">Disponible</dt><dd class="mt-0.5 font-bold">{{ $product->availableStock() }} <span class="text-xs font-normal text-slate-500">{{ $product->unit }}</span></dd></div>
                        <div><dt class="text-xs text-slate-500">Seuil minimum</dt><dd class="mt-0.5 font-semibold">{{ $product->minimum_stock }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Prix d’achat</dt><dd class="mt-0.5 font-semibold">{{ number_format($product->purchase_price, 0, ',', ' ') }} F</dd></div>
                        <div><dt class="text-xs text-slate-500">Prix de vente</dt><dd class="mt-0.5 font-semibold">{{ number_format($product->unit_price, 0, ',', ' ') }} F</dd></div>
                    </dl>

                    <div class="relative flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 xl:border-0 xl:pt-0">
                        <button type="button" data-product-details-target="product-details-{{ $product->id }}" aria-haspopup="dialog" aria-label="Fiche produit : {{ $product->name }}" title="Fiche produit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-800 focus:outline-none focus:ring-2 focus:ring-cyan-200">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            <span class="sr-only">Fiche produit : {{ $product->name }}</span>
                        </button>
                        <button id="open-stock-movement-{{ $product->id }}" type="button" aria-label="Mouvement de stock : {{ $product->name }}" title="Mouvement de stock" class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-cyan-200 bg-cyan-50 text-cyan-800 transition hover:bg-cyan-100 focus:outline-none focus:ring-2 focus:ring-cyan-200">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 3 20 7l-4 4M4 7h16M8 21l-4-4 4-4m12 4H4"/></svg>
                            <span class="sr-only">Mouvement de stock : {{ $product->name }}</span>
                        </button>
                        @php
                            $movementModalIsReopened = old('_modal_form') === 'stock-movement-'.$product->id;
                        @endphp
                        <form id="stock-movement-{{ $product->id }}" method="POST" action="{{ route('inventory.movements.store', $product) }}" class="grid gap-3" data-modal-title="Mouvement de stock" data-modal-trigger-id="open-stock-movement-{{ $product->id }}" data-modal-key="stock-movement-{{ $product->id }}" data-modal-reopen="{{ old('_modal_form') === 'stock-movement-'.$product->id ? 'true' : 'false' }}">
                                @csrf
                                <label class="grid gap-1 text-xs font-semibold text-slate-700">Opération
                                    <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                        <option value="entry" @selected($movementModalIsReopened && old('type', 'entry') === 'entry')>Entrée</option>
                                        <option value="exit" @selected($movementModalIsReopened && old('type') === 'exit')>Sortie</option>
                                        <option value="adjustment" @selected($movementModalIsReopened && old('type') === 'adjustment')>Ajuster le stock</option>
                                    </select>
                                </label>
                                <label class="grid gap-1 text-xs font-semibold text-slate-700">Quantité<input name="quantity" type="number" min="1" required value="{{ $movementModalIsReopened ? old('quantity') : '' }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                <label class="grid gap-1 text-xs font-semibold text-slate-700">Motif<input name="reason" maxlength="100" value="{{ $movementModalIsReopened ? old('reason') : '' }}" placeholder="Ex. Vente, inventaire..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                <label class="grid gap-1 text-xs font-semibold text-slate-700">Note<textarea name="note" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">{{ $movementModalIsReopened ? old('note') : '' }}</textarea></label>
                                <button class="rounded-lg bg-cyan-700 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-800">Enregistrer le mouvement</button>
                        </form>
                        <button id="open-edit-product-{{ $product->id }}" type="button" aria-label="Modifier le produit {{ $product->name }}" title="Modifier" class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition hover:bg-slate-50 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-slate-200">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-.8L19.2 8a2.1 2.1 0 0 0-3-3L5 16.2 4 20Z"/></svg>
                            <span class="sr-only">Modifier le produit {{ $product->name }}</span>
                        </button>
                        @php
                                $productEditModalKey = 'product-edit-'.$product->id;
                                $productEditModalIsReopened = old('_modal_form') === $productEditModalKey;
                                $editComponents = $productEditModalIsReopened
                                    ? old('components', [])
                                    : $product->components->map(fn ($component): array => [
                                        'product_id' => $component->id,
                                        'quantity' => $component->pivot->quantity,
                                    ])->all();
                                $editAttributes = $productEditModalIsReopened
                                    ? old('custom_attributes', [])
                                    : ($product->custom_attributes ?? []);
                                $editVariants = $productEditModalIsReopened
                                    ? old('variants', [])
                                    : $product->variants->map(fn ($variant): array => [
                                        'size' => $variant->size,
                                        'color' => $variant->color,
                                        'sku' => $variant->sku,
                                        'stock_quantity' => $variant->stock_quantity,
                                        'price' => $variant->price,
                                    ])->all();
                        @endphp
                        <form method="POST" action="{{ route('inventory.products.update', $product) }}" class="grid max-h-[80vh] gap-3 overflow-y-auto" data-product-form data-stock-editable="{{ $product->hasComponentStock() ? 'true' : 'false' }}" data-modal-title="Modifier {{ $product->name }}" data-modal-trigger-id="open-edit-product-{{ $product->id }}" data-modal-key="{{ $productEditModalKey }}" data-modal-reopen="{{ $productEditModalIsReopened ? 'true' : 'false' }}" data-modal-size="wide">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="custom_attributes_present" value="1">
                                <input type="hidden" name="variants_present" value="1">
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Nom<input name="name" required value="{{ $productEditModalIsReopened ? old('name', $product->name) : $product->name }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Référence<input name="sku" required value="{{ $productEditModalIsReopened ? old('sku', $product->sku) : $product->sku }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Type de produit<select name="product_type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal"><option value="standard" @selected(($productEditModalIsReopened ? old('product_type', $product->product_type) : $product->product_type) === 'standard')>Produit courant</option><option value="fashion" @selected(($productEditModalIsReopened ? old('product_type', $product->product_type) : $product->product_type) === 'fashion')>Mode et habillement</option><option value="electronics" @selected(($productEditModalIsReopened ? old('product_type', $product->product_type) : $product->product_type) === 'electronics')>Électronique</option><option value="bundle" @selected(($productEditModalIsReopened ? old('product_type', $product->product_type) : $product->product_type) === 'bundle')>Lot ou kit</option><option value="other" @selected(($productEditModalIsReopened ? old('product_type', $product->product_type) : $product->product_type) === 'other')>Autre</option></select></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Marque<input name="brand" value="{{ $productEditModalIsReopened ? old('brand', $product->brand) : $product->brand }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Catégorie<input name="category" value="{{ $productEditModalIsReopened ? old('category', $product->category) : $product->category }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Unité<input name="unit" required value="{{ $productEditModalIsReopened ? old('unit', $product->unit) : $product->unit }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Code-barres<input name="barcode" value="{{ $productEditModalIsReopened ? old('barcode', $product->barcode) : $product->barcode }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700" data-stock-field>Stock autonome<input name="stock_quantity" type="number" min="0" required value="{{ $productEditModalIsReopened ? old('stock_quantity', $product->stock_quantity) : $product->stock_quantity }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Seuil minimum<input name="minimum_stock" type="number" min="0" required value="{{ $productEditModalIsReopened ? old('minimum_stock', $product->minimum_stock) : $product->minimum_stock }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Prix achat<input name="purchase_price" type="number" min="0" required value="{{ $productEditModalIsReopened ? old('purchase_price', $product->purchase_price) : $product->purchase_price }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Prix vente<input name="unit_price" type="number" min="0" required value="{{ $productEditModalIsReopened ? old('unit_price', $product->unit_price) : $product->unit_price }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm font-normal"></label>
                                </div>
                                <label class="grid gap-1 text-xs font-semibold text-slate-700">Description<textarea name="description" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">{{ $productEditModalIsReopened ? old('description', $product->description) : $product->description }}</textarea></label>
                                <section class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3" data-bundle-section>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Mode du kit<select name="bundle_mode" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal"><option value="standalone" @selected(($productEditModalIsReopened ? old('bundle_mode', $product->hasComponentStock() ? 'components' : 'standalone') : ($product->hasComponentStock() ? 'components' : 'standalone')) === 'standalone')>Stock autonome</option><option value="components" @selected(($productEditModalIsReopened ? old('bundle_mode', $product->hasComponentStock() ? 'components' : 'standalone') : ($product->hasComponentStock() ? 'components' : 'standalone')) === 'components')>Composition liée</option></select></label>
                                    <fieldset class="grid gap-2" data-components-fieldset>
                                        <legend class="text-xs font-semibold text-slate-700">Composants</legend>
                                        <div class="grid gap-2" data-components-list>
                                            @foreach ($editComponents as $index => $component)
                                                <div class="component-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_6rem_auto]">
                                                    <select name="components[{{ $index }}][product_id]" required class="min-w-0 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="">Choisir</option>@foreach ($componentProducts as $componentProduct)@unless($componentProduct->id === $product->id)<option value="{{ $componentProduct->id }}" @selected((int) ($component['product_id'] ?? 0) === $componentProduct->id)>{{ $componentProduct->name }} · {{ $componentProduct->sku }}</option>@endunless @endforeach</select>
                                                    <input name="components[{{ $index }}][quantity]" type="number" min="1" required value="{{ $component['quantity'] ?? 1 }}" aria-label="Quantité par kit" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                    <button type="button" class="remove-component rounded-lg border border-red-200 px-2 text-xs text-red-700">Retirer</button>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" class="add-component justify-self-start rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter un composant</button>
                                    </fieldset>
                                </section>
                                <section class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div class="flex items-center justify-between gap-2"><h3 class="text-xs font-bold text-slate-800">Attributs</h3><button type="button" class="add-attribute rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">Ajouter</button></div>
                                    <div class="grid gap-2" data-attributes-list>
                                        @foreach ($editAttributes as $index => $attribute)
                                            <div class="attribute-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                                                <input name="custom_attributes[{{ $index }}][name]" required value="{{ $attribute['name'] ?? '' }}" placeholder="Attribut" aria-label="Nom de l’attribut" class="min-w-0 rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <input name="custom_attributes[{{ $index }}][value]" required value="{{ $attribute['value'] ?? '' }}" placeholder="Valeur" aria-label="Valeur de l’attribut" class="min-w-0 rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <button type="button" class="remove-attribute rounded-lg border border-red-200 px-2 text-xs text-red-700">Retirer</button>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                                <section class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-xs font-bold text-slate-800">Variantes</h3>
                                        <button type="button" data-add-variant class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">Ajouter</button>
                                    </div>
                                    <div class="grid gap-2" data-variants-list>
                                        @foreach ($editVariants as $index => $variant)
                                            <div class="variant-row grid gap-2 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-5">
                                                <input name="variants[{{ $index }}][size]" value="{{ $variant['size'] ?? '' }}" placeholder="Taille" aria-label="Taille de la variante" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <input name="variants[{{ $index }}][color]" value="{{ $variant['color'] ?? '' }}" placeholder="Couleur" aria-label="Couleur de la variante" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <input name="variants[{{ $index }}][sku]" value="{{ $variant['sku'] ?? '' }}" placeholder="SKU variante" aria-label="Référence de la variante" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <input name="variants[{{ $index }}][stock_quantity]" type="number" min="0" value="{{ $variant['stock_quantity'] ?? 0 }}" placeholder="Stock" aria-label="Stock de la variante" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                                <div class="flex gap-2"><input name="variants[{{ $index }}][price]" type="number" min="0" value="{{ $variant['price'] ?? '' }}" placeholder="Prix" aria-label="Prix de la variante" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-2 text-xs"><button type="button" class="remove-variant rounded-lg border border-red-200 px-2 text-xs text-red-700">Retirer</button></div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                                <input type="hidden" name="is_active" value="0">
                                <label class="flex items-center gap-2 text-xs font-medium text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($productEditModalIsReopened ? old('is_active', 0) : $product->is_active)> Produit actif</label>
                                <button class="rounded-lg bg-slate-900 px-3 py-2.5 text-sm font-semibold text-white">Enregistrer les modifications</button>
                        </form>
                        <form method="POST" action="{{ route('inventory.products.destroy', $product) }}" class="ml-auto" onsubmit="return confirm('{{ $canDeleteImmediately ? 'Voulez-vous vraiment supprimer ce produit ?' : 'Envoyer une demande de suppression au propriétaire ?' }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="{{ $canDeleteImmediately ? 'Supprimer le produit' : 'Demander la suppression du produit' }} {{ $product->name }}" title="{{ $canDeleteImmediately ? 'Supprimer' : 'Demander la suppression' }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18m-2 0-.9 14H5.9L5 6m4 0V4h6v2m-5 4v6m4-6v6"/></svg>
                                <span class="sr-only">{{ $canDeleteImmediately ? 'Supprimer' : 'Demander la suppression' }} le produit {{ $product->name }}</span>
                            </button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
        @foreach ($products as $product)
            <dialog id="product-details-{{ $product->id }}" aria-labelledby="product-details-title-{{ $product->id }}" class="m-auto max-h-[92vh] w-[min(56rem,calc(100%-1rem))] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60">
                <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-5 py-4 backdrop-blur sm:px-7">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Fiche produit</p>
                    <button type="button" data-product-details-close class="inline-flex h-10 w-10 items-center justify-center rounded-full text-2xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-cyan-300" aria-label="Fermer la fiche de {{ $product->name }}">×</button>
                </div>
                <div class="grid gap-6 p-5 sm:p-7 md:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
                    <div class="grid content-start gap-4">
                        @if ($product->image_path)
                            <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="aspect-square w-full rounded-xl bg-slate-100 object-cover">
                        @endif
                        <div>
                            <h2 id="product-details-title-{{ $product->id }}" class="text-2xl font-bold text-slate-950">{{ $product->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $product->sku }}</p>
                            @if (filled($product->description))
                                <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $product->description }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="grid content-start gap-5">
                        <dl class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                            <div><dt class="text-xs text-slate-500">Stock disponible</dt><dd class="mt-1 font-bold">{{ $product->availableStock() }} {{ $product->unit }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Seuil minimum</dt><dd class="mt-1 font-semibold">{{ $product->minimum_stock }} {{ $product->unit }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Prix d’achat</dt><dd class="mt-1 font-semibold">{{ number_format($product->purchase_price, 0, ',', ' ') }} F CFA</dd></div>
                            <div><dt class="text-xs text-slate-500">Prix de vente</dt><dd class="mt-1 font-semibold">{{ number_format($product->unit_price, 0, ',', ' ') }} F CFA</dd></div>
                            <div><dt class="text-xs text-slate-500">Type</dt><dd class="mt-1 font-semibold">{{ ['standard' => 'Produit courant', 'fashion' => 'Mode et habillement', 'electronics' => 'Électronique', 'bundle' => 'Lot ou kit', 'other' => 'Autre'][$product->product_type] }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Statut</dt><dd class="mt-1 font-semibold">{{ $product->is_active ? 'Actif' : 'Inactif' }}</dd></div>
                            @if (filled($product->category))
                                <div><dt class="text-xs text-slate-500">Catégorie</dt><dd class="mt-1 font-semibold">{{ $product->category }}</dd></div>
                            @endif
                            @if (filled($product->brand))
                                <div><dt class="text-xs text-slate-500">Marque</dt><dd class="mt-1 font-semibold">{{ $product->brand }}</dd></div>
                            @endif
                            @if (filled($product->barcode))
                                <div><dt class="text-xs text-slate-500">Code-barres</dt><dd class="mt-1 font-semibold">{{ $product->barcode }}</dd></div>
                            @endif
                        </dl>

                        @if (! empty($product->custom_attributes))
                            <section class="grid gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Caractéristiques</h3>
                                <dl class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($product->custom_attributes as $attribute)
                                        <div class="rounded-lg border border-slate-200 px-3 py-2"><dt class="text-xs text-slate-500">{{ $attribute['name'] }}</dt><dd class="mt-1 text-sm font-semibold">{{ $attribute['value'] }}</dd></div>
                                    @endforeach
                                </dl>
                            </section>
                        @endif

                        @if ($product->hasComponentStock())
                            <section class="grid gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Composition du kit</h3>
                                <ul class="grid gap-2 text-sm">
                                    @foreach ($product->components as $component)
                                        <li class="flex justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2"><span>{{ $component->name }}</span><span class="shrink-0 font-semibold">{{ $component->pivot->quantity }} {{ $component->unit }}</span></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($product->suppliers->isNotEmpty())
                            <section class="grid gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Fournisseurs</h3>
                                <ul class="flex flex-wrap gap-2 text-sm">
                                    @foreach ($product->suppliers as $supplier)
                                        <li class="rounded-full bg-slate-100 px-3 py-1">{{ $supplier->name }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($product->variants->isNotEmpty())
                            <section class="grid gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Variantes et stocks</h3>
                                <ul class="grid gap-2 text-sm sm:grid-cols-2">
                                    @foreach ($product->variants as $variant)
                                        <li class="rounded-lg border border-slate-200 px-3 py-2">
                                            <span class="font-semibold">{{ collect(['Taille' => $variant->size, 'Couleur' => $variant->color])->filter(fn (?string $value): bool => filled($value))->map(fn (string $value, string $label): string => $label.': '.$value)->join(' · ') ?: ($variant->sku ?: 'Variante') }}</span>
                                            <span class="mt-1 block text-slate-600">{{ $variant->stock_quantity }} en stock@if ($variant->price !== null) · {{ number_format($variant->price, 0, ',', ' ') }} F CFA@endif</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap justify-between gap-3 border-t border-slate-200 px-5 py-4 sm:px-7">
                    <button type="button" data-product-details-edit-trigger="open-edit-product-{{ $product->id }}" class="rounded-xl bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-800">Modifier</button>
                    <a href="{{ route('inventory.products.show', $product) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Voir l’historique complet</a>
                </div>
            </dialog>
        @endforeach
        <div class="mt-5">{{ $products->links() }}</div>
    @endif
</section>

<template id="variant-template">
    <div class="variant-row grid gap-2 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-5">
        <input name="variants[__INDEX__][size]" placeholder="Taille" aria-label="Taille de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <input name="variants[__INDEX__][color]" placeholder="Couleur" aria-label="Couleur de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <input name="variants[__INDEX__][sku]" placeholder="SKU variante" aria-label="Référence de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <input name="variants[__INDEX__][stock_quantity]" type="number" min="0" placeholder="Stock" aria-label="Stock de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <div class="flex gap-2"><input name="variants[__INDEX__][price]" type="number" min="0" placeholder="Prix" aria-label="Prix de la variante" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs"><button type="button" class="remove-variant rounded-lg border border-red-200 px-3 text-xs text-red-700">Retirer</button></div>
    </div>
</template>
<template id="attribute-template">
    <div class="attribute-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
        <input name="custom_attributes[__INDEX__][name]" required placeholder="Nom (ex. Couleur)" aria-label="Nom de l’attribut" class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input name="custom_attributes[__INDEX__][value]" required placeholder="Valeur (ex. Bleu)" aria-label="Valeur de l’attribut" class="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="button" class="remove-attribute rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
    </div>
</template>
<template id="component-template">
    <div class="component-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_8rem_auto]">
        <select name="components[__INDEX__][product_id]" required class="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Choisir un produit</option>@foreach ($componentProducts as $componentProduct)<option value="{{ $componentProduct->id }}">{{ $componentProduct->name }} · {{ $componentProduct->sku }}</option>@endforeach</select>
        <input name="components[__INDEX__][quantity]" type="number" min="1" required value="1" aria-label="Quantité par kit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="button" class="remove-component rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
    </div>
</template>
<script>
    const productModal = document.getElementById('add-product-modal');
    const openProductModalButton = document.getElementById('open-add-product-modal');
    const closeProductModalButtons = [
        document.getElementById('close-add-product-modal'),
        document.getElementById('cancel-add-product-modal'),
    ];

    openProductModalButton.addEventListener('click', () => productModal.showModal());
    closeProductModalButtons.forEach((button) => button.addEventListener('click', () => productModal.close()));
    productModal.addEventListener('click', (event) => {
        if (event.target === productModal) {
            productModal.close();
        }
    });

    if (productModal.dataset.reopen === 'true') {
        productModal.showModal();
    }

    const variantTemplate = document.getElementById('variant-template').innerHTML;
    const attributeTemplate = document.getElementById('attribute-template').innerHTML;
    const componentTemplate = document.getElementById('component-template').innerHTML;

    document.querySelectorAll('[data-product-form]').forEach((form) => {
        const typeSelect = form.querySelector('[name="product_type"]');
        const bundleSection = form.querySelector('[data-bundle-section]');
        const bundleMode = form.querySelector('[name="bundle_mode"]');
        const stockField = form.querySelector('[data-stock-field]');
        const stockInput = form.querySelector('[name="stock_quantity"]');
        const variantList = form.querySelector('[data-variants-list]');
        let variantIndex = variantList.querySelectorAll('.variant-row').length;
        const componentFieldset = form.querySelector('[data-components-fieldset]');
        const componentList = form.querySelector('[data-components-list]');
        const attributeList = form.querySelector('[data-attributes-list]');
        let componentIndex = componentList.querySelectorAll('.component-row').length;
        let attributeIndex = attributeList.querySelectorAll('.attribute-row').length;

        const updateProductFields = () => {
            const isBundle = typeSelect.value === 'bundle';
            const usesComponents = isBundle && bundleMode.value === 'components';
            bundleSection.hidden = !isBundle;
            bundleMode.disabled = !isBundle;
            componentFieldset.hidden = !usesComponents;
            componentFieldset.disabled = !usesComponents;
            stockField.hidden = usesComponents;
            stockInput.disabled = usesComponents || form.dataset.stockEditable !== 'true';
            stockInput.required = !usesComponents && !stockInput.disabled;
        };

        typeSelect.addEventListener('change', updateProductFields);
        bundleMode.addEventListener('change', updateProductFields);
        updateProductFields();

        form.querySelector('[data-add-variant]').addEventListener('click', () => {
            variantList.insertAdjacentHTML('beforeend', variantTemplate.replaceAll('__INDEX__', variantIndex++));
        });
        form.querySelector('.add-component').addEventListener('click', () => {
            componentList.insertAdjacentHTML('beforeend', componentTemplate.replaceAll('__INDEX__', componentIndex++));
        });
        form.querySelector('.add-attribute').addEventListener('click', () => {
            attributeList.insertAdjacentHTML('beforeend', attributeTemplate.replaceAll('__INDEX__', attributeIndex++));
        });
        form.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-variant')) {
                event.target.closest('.variant-row').remove();
            }
            if (event.target.classList.contains('remove-component')) {
                event.target.closest('.component-row').remove();
            }
            if (event.target.classList.contains('remove-attribute')) {
                event.target.closest('.attribute-row').remove();
            }
        });
    });
</script>
