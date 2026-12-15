<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('inventory.index') }}" class="text-sm font-medium text-cyan-700 hover:text-cyan-600">Retour au stock</a>
                <h1 class="mt-3 text-3xl font-bold">{{ $product->name }}</h1>
                <p class="mt-2 text-slate-600">Détail de la fiche produit.</p>
            </div>
            <div class="flex gap-2">
                <button type="button" id="open-edit-product-modal" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold transition hover:bg-slate-50">Modifier</button>
                <form method="POST" action="{{ route('inventory.products.destroy', $product) }}" onsubmit="return confirm('{{ $canDeleteImmediately ? 'Voulez-vous vraiment supprimer ce produit ?' : 'Envoyer une demande de suppression au propriétaire ?' }}');">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-xl border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700">{{ $canDeleteImmediately ? 'Supprimer' : 'Demander la suppression' }}</button>
                </form>
            </div>
        </div>

        <dialog id="edit-product-modal" aria-labelledby="edit-product-title" data-reopen="{{ old('_form') === 'product-detail-edit' ? 'true' : 'false' }}" class="m-auto max-h-[92vh] w-[min(56rem,calc(100%-1rem))] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50">
            <div class="p-5 sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Catalogue</p><h2 id="edit-product-title" class="mt-1 text-xl font-bold text-slate-950">Modifier le produit</h2><p class="mt-1 text-sm text-slate-500">Mettez à jour les informations de cette fiche.</p></div>
                    <button type="button" id="close-edit-product-modal" class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Fermer la fenêtre">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                @if (old('_form') === 'product-detail-edit' && $errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @php
                    $editComponents = old('components', $product->components->map(fn ($component): array => [
                        'product_id' => $component->id,
                        'quantity' => $component->pivot->quantity,
                    ])->all());
                    $editAttributes = old('custom_attributes', $product->custom_attributes ?? []);
                    $editVariants = old('variants', $product->variants->map(fn ($variant): array => [
                        'size' => $variant->size,
                        'color' => $variant->color,
                        'sku' => $variant->sku,
                        'stock_quantity' => $variant->stock_quantity,
                        'price' => $variant->price,
                    ])->all());
                @endphp
                <form method="POST" action="{{ route('inventory.products.update', $product) }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-product-form data-stock-editable="{{ $product->hasComponentStock() ? 'true' : 'false' }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="product-detail-edit">
                    <input type="hidden" name="_return_to" value="detail">
                    <input type="hidden" name="custom_attributes_present" value="1">
                    <input type="hidden" name="variants_present" value="1">
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Nom du produit<input name="name" required value="{{ old('name', $product->name) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Référence / SKU<input name="sku" required value="{{ old('sku', $product->sku) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Code-barres<input name="barcode" value="{{ old('barcode', $product->barcode) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Catégorie<input name="category" value="{{ old('category', $product->category) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Type de produit<select name="product_type" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal"><option value="standard" @selected(old('product_type', $product->product_type) === 'standard')>Produit courant</option><option value="fashion" @selected(old('product_type', $product->product_type) === 'fashion')>Mode et habillement</option><option value="electronics" @selected(old('product_type', $product->product_type) === 'electronics')>Électronique</option><option value="bundle" @selected(old('product_type', $product->product_type) === 'bundle')>Lot ou kit</option><option value="other" @selected(old('product_type', $product->product_type) === 'other')>Autre</option></select></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Marque<input name="brand" value="{{ old('brand', $product->brand) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Unité de vente<input name="unit" required value="{{ old('unit', $product->unit) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700" data-stock-field>Stock autonome<input name="stock_quantity" type="number" min="0" required value="{{ old('stock_quantity', $product->stock_quantity) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Seuil minimum<input name="minimum_stock" type="number" min="0" required value="{{ old('minimum_stock', $product->minimum_stock) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Prix d’achat (F CFA)<input name="purchase_price" type="number" min="0" required value="{{ old('purchase_price', $product->purchase_price) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Prix de vente (F CFA)<input name="unit_price" type="number" min="0" required value="{{ old('unit_price', $product->unit_price) }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal"></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Remplacer la photo<input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" data-product-image-input class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold"><span class="text-xs font-normal text-slate-500">Les photos volumineuses sont optimisées automatiquement avant l’envoi.</span><span data-image-upload-status role="status" aria-live="polite" class="text-xs font-normal text-slate-600"></span></label>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2 xl:col-span-3">Description<textarea name="description" rows="2" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal">{{ old('description', $product->description) }}</textarea></label>

                    <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3" data-bundle-section>
                        <div><h3 class="text-sm font-bold text-slate-800">Gestion du lot ou kit</h3><p class="mt-1 text-xs text-slate-500">Choisissez un stock autonome ou une composition liée.</p></div>
                        <label class="grid max-w-sm gap-1.5 text-sm font-medium text-slate-700">Mode de gestion<select name="bundle_mode" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal"><option value="standalone" @selected(old('bundle_mode', $product->hasComponentStock() ? 'components' : 'standalone') === 'standalone')>Stock autonome</option><option value="components" @selected(old('bundle_mode', $product->hasComponentStock() ? 'components' : 'standalone') === 'components')>Composition liée</option></select></label>
                        <fieldset class="grid gap-3" data-components-fieldset>
                            <legend class="text-xs font-semibold text-slate-700">Composants et quantités par kit</legend>
                            <div class="grid gap-2" data-components-list>
                                @foreach ($editComponents as $index => $component)
                                    <div class="component-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_8rem_auto]">
                                        <select name="components[{{ $index }}][product_id]" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Choisir un produit</option>@foreach ($componentProducts as $componentProduct)@unless($componentProduct->id === $product->id)<option value="{{ $componentProduct->id }}" @selected((int) ($component['product_id'] ?? 0) === $componentProduct->id)>{{ $componentProduct->name }} · {{ $componentProduct->sku }}</option>@endunless @endforeach</select>
                                        <input name="components[{{ $index }}][quantity]" type="number" min="1" required value="{{ $component['quantity'] ?? 1 }}" aria-label="Quantité par kit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <button type="button" class="remove-component rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="add-component justify-self-start rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter un composant</button>
                        </fieldset>
                    </section>

                    <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3">
                        <div class="flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-sm font-bold text-slate-800">Caractéristiques complémentaires</h3><p class="mt-1 text-xs text-slate-500">Taille, couleur, matière, modèle, garantie, capacité…</p></div><button type="button" class="add-attribute rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter un attribut</button></div>
                        <div class="grid gap-2" data-attributes-list>
                            @foreach ($editAttributes as $index => $attribute)
                                <div class="attribute-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                                    <input name="custom_attributes[{{ $index }}][name]" required value="{{ $attribute['name'] ?? '' }}" placeholder="Nom de l’attribut" aria-label="Nom de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <input name="custom_attributes[{{ $index }}][value]" required value="{{ $attribute['value'] ?? '' }}" placeholder="Valeur" aria-label="Valeur de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <button type="button" class="remove-attribute rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 xl:col-span-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div><h3 class="text-sm font-bold text-slate-800">Variantes</h3><p class="mt-1 text-xs text-slate-500">Modifiez les tailles, couleurs et stocks associés.</p></div>
                            <button type="button" data-add-variant class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Ajouter une variante</button>
                        </div>
                        <div class="grid gap-2" data-variants-list>
                            @foreach ($editVariants as $index => $variant)
                                <div class="variant-row grid gap-2 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-5">
                                    <input name="variants[{{ $index }}][size]" value="{{ $variant['size'] ?? '' }}" placeholder="Taille" aria-label="Taille de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                    <input name="variants[{{ $index }}][color]" value="{{ $variant['color'] ?? '' }}" placeholder="Couleur" aria-label="Couleur de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                    <input name="variants[{{ $index }}][sku]" value="{{ $variant['sku'] ?? '' }}" placeholder="SKU variante" aria-label="Référence de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                    <input name="variants[{{ $index }}][stock_quantity]" type="number" min="0" value="{{ $variant['stock_quantity'] ?? 0 }}" placeholder="Stock" aria-label="Stock de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                    <div class="flex gap-2"><input name="variants[{{ $index }}][price]" type="number" min="0" value="{{ $variant['price'] ?? '' }}" placeholder="Prix" aria-label="Prix de la variante" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs"><button type="button" class="remove-variant rounded-lg border border-red-200 px-3 text-xs text-red-700">Retirer</button></div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700 sm:col-span-2 xl:col-span-3"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Produit actif</label>
                    <div class="flex flex-wrap justify-end gap-3 sm:col-span-2 xl:col-span-3">
                        <button type="button" id="cancel-edit-product-modal" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</button>
                        <button class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </dialog>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                @if ($product->image_path)
                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="mb-6 h-64 w-full rounded-xl object-cover">
                @endif
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><p class="text-xs uppercase text-slate-500">SKU</p><p class="mt-1 font-semibold">{{ $product->sku }}</p></div>
                    @if (filled($product->barcode))
                        <div><p class="text-xs uppercase text-slate-500">Code-barres</p><p class="mt-1 font-semibold">{{ $product->barcode }}</p></div>
                    @endif
                    @if (filled($product->category))
                        <div><p class="text-xs uppercase text-slate-500">Catégorie</p><p class="mt-1 font-semibold">{{ $product->category }}</p></div>
                    @endif
                    <div><p class="text-xs uppercase text-slate-500">Type</p><p class="mt-1 font-semibold">{{ ['standard' => 'Produit courant', 'fashion' => 'Mode et habillement', 'electronics' => 'Électronique', 'bundle' => 'Lot ou kit', 'other' => 'Autre'][$product->product_type] }}</p></div>
                    @if (filled($product->brand))
                        <div><p class="text-xs uppercase text-slate-500">Marque</p><p class="mt-1 font-semibold">{{ $product->brand }}</p></div>
                    @endif
                    <div><p class="text-xs uppercase text-slate-500">Unité</p><p class="mt-1 font-semibold">{{ $product->unit }}</p></div>
                    <div><p class="text-xs uppercase text-slate-500">Statut</p><p class="mt-1 font-semibold">{{ $product->is_active ? 'Actif' : 'Inactif' }}</p></div>
                    <div><p class="text-xs uppercase text-slate-500">Stock disponible</p><p class="mt-1 text-xl font-bold">{{ $product->availableStock() }} {{ $product->unit }}</p></div>
                    <div><p class="text-xs uppercase text-slate-500">Seuil minimum</p><p class="mt-1 font-semibold">{{ $product->minimum_stock }} {{ $product->unit }}</p></div>
                    <div><p class="text-xs uppercase text-slate-500">Prix d'achat</p><p class="mt-1 font-semibold">{{ number_format($product->purchase_price, 0, ',', ' ') }} F CFA</p></div>
                    <div><p class="text-xs uppercase text-slate-500">Prix de vente</p><p class="mt-1 font-semibold">{{ number_format($product->unit_price, 0, ',', ' ') }} F CFA</p></div>
                </div>
                @if ($product->description)
                    <div class="mt-6 border-t border-slate-100 pt-5"><h2 class="text-xs uppercase text-slate-500">Description</h2><p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $product->description }}</p></div>
                @endif
                @if (! empty($product->custom_attributes))
                    <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">@foreach ($product->custom_attributes as $attribute)<div><dt class="text-xs uppercase text-slate-500">{{ $attribute['name'] }}</dt><dd class="mt-1 font-semibold">{{ $attribute['value'] }}</dd></div>@endforeach</dl>
                @endif
                @if ($product->hasComponentStock())
                    <div class="mt-6 border-t border-slate-100 pt-5"><h2 class="font-bold">Composition du kit</h2><ul class="mt-3 grid gap-2 sm:grid-cols-2">@foreach ($product->components as $component)<li class="rounded-lg bg-slate-50 px-3 py-2 text-sm">{{ $component->name }} · {{ $component->pivot->quantity }} par kit</li>@endforeach</ul></div>
                @endif
            </section>

            @if ($product->suppliers->isNotEmpty() || $product->variants->isNotEmpty())
                <aside class="space-y-6">
                    @if ($product->suppliers->isNotEmpty())
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h2 class="font-bold">Fournisseur(s)</h2>
                            <ul class="mt-3 space-y-2 text-sm">@foreach ($product->suppliers as $supplier)<li>{{ $supplier->name }}</li>@endforeach</ul>
                        </section>
                    @endif
                    @if ($product->variants->isNotEmpty())
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h2 class="font-bold">Variantes</h2>
                            <ul class="mt-3 space-y-2 text-sm">
                                @foreach ($product->variants as $variant)
                                    @php($variantDetails = collect(['Taille' => $variant->size, 'Couleur' => $variant->color])->filter(fn (?string $value): bool => filled($value)))
                                    @if ($variantDetails->isNotEmpty())
                                        <li class="rounded-lg bg-slate-50 px-3 py-2">
                                            <span>{{ $variantDetails->map(fn (string $value, string $label): string => $label.': '.$value)->join(' · ') }}</span>
                                            <span class="font-semibold"> · {{ $variant->stock_quantity }} unités</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </aside>
            @endif
        </div>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-bold">Derniers mouvements</h2>
            <div class="mt-3 overflow-x-auto"><table class="min-w-full text-left text-sm"><thead><tr class="border-b text-xs uppercase text-slate-500"><th class="px-2 py-3">Date</th><th class="px-2 py-3">Type</th><th class="px-2 py-3">Quantité</th><th class="px-2 py-3">Stock après</th><th class="px-2 py-3">Motif</th></tr></thead><tbody>@forelse ($product->movements as $movement)<tr class="border-b border-slate-100"><td class="px-2 py-3">{{ $movement->created_at->format('d/m/Y H:i') }}</td><td class="px-2 py-3">{{ ['entry' => 'Entrée', 'exit' => 'Sortie', 'adjustment' => 'Ajustement'][$movement->type] }}</td><td class="px-2 py-3">{{ $movement->quantity }}</td><td class="px-2 py-3">{{ $movement->stock_after }}</td><td class="px-2 py-3">{{ $movement->reason ?: '—' }}</td></tr>@empty<tr><td colspan="5" class="px-2 py-5 text-center text-slate-500">Aucun mouvement.</td></tr>@endforelse</tbody></table></div>
        </section>
    </main>
    <template id="edit-attribute-template">
        <div class="attribute-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
            <input name="custom_attributes[__INDEX__][name]" required placeholder="Nom de l’attribut" aria-label="Nom de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="custom_attributes[__INDEX__][value]" required placeholder="Valeur" aria-label="Valeur de l’attribut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="button" class="remove-attribute rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
        </div>
    </template>
    <template id="edit-component-template">
        <div class="component-row grid gap-2 sm:grid-cols-[minmax(0,1fr)_8rem_auto]">
            <select name="components[__INDEX__][product_id]" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Choisir un produit</option>@foreach ($componentProducts as $componentProduct)@unless($componentProduct->id === $product->id)<option value="{{ $componentProduct->id }}">{{ $componentProduct->name }} · {{ $componentProduct->sku }}</option>@endunless @endforeach</select>
            <input name="components[__INDEX__][quantity]" type="number" min="1" required value="1" aria-label="Quantité par kit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="button" class="remove-component rounded-lg border border-red-200 px-3 py-2 text-xs text-red-700">Retirer</button>
        </div>
    </template>
    <template id="edit-variant-template">
        <div class="variant-row grid gap-2 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-5">
            <input name="variants[__INDEX__][size]" placeholder="Taille" aria-label="Taille de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input name="variants[__INDEX__][color]" placeholder="Couleur" aria-label="Couleur de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input name="variants[__INDEX__][sku]" placeholder="SKU variante" aria-label="Référence de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input name="variants[__INDEX__][stock_quantity]" type="number" min="0" placeholder="Stock" aria-label="Stock de la variante" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <div class="flex gap-2"><input name="variants[__INDEX__][price]" type="number" min="0" placeholder="Prix" aria-label="Prix de la variante" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs"><button type="button" class="remove-variant rounded-lg border border-red-200 px-3 text-xs text-red-700">Retirer</button></div>
        </div>
    </template>
    <script>
        const editProductModal = document.getElementById('edit-product-modal');
        const openEditProductModalButton = document.getElementById('open-edit-product-modal');
        const closeEditProductModalButtons = [
            document.getElementById('close-edit-product-modal'),
            document.getElementById('cancel-edit-product-modal'),
        ];

        openEditProductModalButton.addEventListener('click', () => editProductModal.showModal());
        closeEditProductModalButtons.forEach((button) => button.addEventListener('click', () => editProductModal.close()));
        editProductModal.addEventListener('click', (event) => {
            if (event.target === editProductModal) {
                editProductModal.close();
            }
        });

        if (editProductModal.dataset.reopen === 'true') {
            editProductModal.showModal();
        }

        const editProductForm = editProductModal.querySelector('[data-product-form]');
        const productType = editProductForm.querySelector('[name="product_type"]');
        const bundleSection = editProductForm.querySelector('[data-bundle-section]');
        const bundleMode = editProductForm.querySelector('[name="bundle_mode"]');
        const stockField = editProductForm.querySelector('[data-stock-field]');
        const stockInput = editProductForm.querySelector('[name="stock_quantity"]');
        const componentsFieldset = editProductForm.querySelector('[data-components-fieldset]');
        const componentsList = editProductForm.querySelector('[data-components-list]');
        const attributesList = editProductForm.querySelector('[data-attributes-list]');
        const variantsList = editProductForm.querySelector('[data-variants-list]');
        const attributeTemplate = document.getElementById('edit-attribute-template').innerHTML;
        const componentTemplate = document.getElementById('edit-component-template').innerHTML;
        const variantTemplate = document.getElementById('edit-variant-template').innerHTML;
        let componentIndex = componentsList.querySelectorAll('.component-row').length;
        let attributeIndex = attributesList.querySelectorAll('.attribute-row').length;
        let variantIndex = variantsList.querySelectorAll('.variant-row').length;

        const updateProductFields = () => {
            const isBundle = productType.value === 'bundle';
            const usesComponents = isBundle && bundleMode.value === 'components';
            bundleSection.hidden = !isBundle;
            bundleMode.disabled = !isBundle;
            componentsFieldset.hidden = !usesComponents;
            componentsFieldset.disabled = !usesComponents;
            stockField.hidden = usesComponents;
            stockInput.disabled = usesComponents || editProductForm.dataset.stockEditable !== 'true';
            stockInput.required = !usesComponents && !stockInput.disabled;
        };

        productType.addEventListener('change', updateProductFields);
        bundleMode.addEventListener('change', updateProductFields);
        updateProductFields();

        editProductForm.querySelector('.add-component').addEventListener('click', () => {
            componentsList.insertAdjacentHTML('beforeend', componentTemplate.replaceAll('__INDEX__', componentIndex++));
        });
        editProductForm.querySelector('.add-attribute').addEventListener('click', () => {
            attributesList.insertAdjacentHTML('beforeend', attributeTemplate.replaceAll('__INDEX__', attributeIndex++));
        });
        editProductForm.querySelector('[data-add-variant]').addEventListener('click', () => {
            variantsList.insertAdjacentHTML('beforeend', variantTemplate.replaceAll('__INDEX__', variantIndex++));
        });
        editProductForm.addEventListener('click', (event) => {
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
    </script>
</body>
</html>
