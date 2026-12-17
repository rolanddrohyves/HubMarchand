<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boutique en ligne - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
@include('partials.module-navbar')
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-7 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-cyan-950 text-white shadow-xl">
        <div class="flex flex-wrap items-end justify-between gap-6 p-6 sm:p-8">
            <div class="max-w-2xl">
                <a href="{{ route('accueil') }}" class="text-sm font-semibold text-cyan-200 transition hover:text-white">← Retour à l’accueil</a>
                <p class="mt-5 text-xs font-bold uppercase tracking-[0.2em] text-cyan-300">Ventes en ligne</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Votre boutique en ligne</h1>
                <p class="mt-3 text-sm leading-6 text-slate-300">Choisissez les produits visibles par vos clients et suivez leur disponibilité au même endroit.</p>
            </div>
            <a href="{{ route('ecommerce.shop', $store) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-900 shadow-sm transition hover:bg-cyan-50">
                Prévisualiser la boutique <span aria-hidden="true">↗</span>
            </a>
        </div>
        <div class="grid gap-px bg-white/10 sm:grid-cols-3">
            <div class="bg-slate-950/30 px-6 py-4 sm:px-8"><p class="text-xs font-medium text-slate-300">Produits publiés</p><p class="mt-1 text-2xl font-bold">{{ number_format($publishedCount, 0, ',', ' ') }}</p></div>
            <div class="bg-slate-950/30 px-6 py-4 sm:px-8"><p class="text-xs font-medium text-slate-300">Produits avec stock</p><p class="mt-1 text-2xl font-bold">{{ number_format($availableCount, 0, ',', ' ') }}</p></div>
            <div class="bg-slate-950/30 px-6 py-4 sm:px-8"><p class="text-xs font-medium text-slate-300">Ruptures parmi les produits publiés</p><p class="mt-1 text-2xl font-bold">{{ number_format($outOfStockCount, 0, ',', ' ') }}</p></div>
        </div>
    </div>
    @if(session('status'))<div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('ecommerce.update') }}" enctype="multipart/form-data" class="space-y-6">@csrf @method('PUT')
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold">Présentation de la boutique</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                <label class="text-sm font-medium">Style de la boutique<select name="shop_theme" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3"><option value="minimal" @selected($store->shop_theme === 'minimal')>Simple</option><option value="mode" @selected($store->shop_theme === 'mode')>Mode</option><option value="epicerie" @selected($store->shop_theme === 'epicerie')>Épicerie</option><option value="restaurant" @selected($store->shop_theme === 'restaurant')>Restaurant</option><option value="electronique" @selected($store->shop_theme === 'electronique')>Électronique</option></select></label>
                <label class="text-sm font-medium">Couleur principale<input name="primary_color" type="text" pattern="#[0-9a-fA-F]{6}" value="{{ old('primary_color', $store->primary_color ?: '#0891b2') }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3"></label>
                <label class="text-sm font-medium">Adresse de la boutique<input name="subdomain" value="{{ old('subdomain', $store->subdomain) }}" placeholder="ma-boutique" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3"><span class="mt-1 block text-xs text-slate-500">Votre adresse sera par exemple : ma-boutique.hubmarchand.com</span></label>
                <label class="text-sm font-medium md:col-span-2">Adresse web personnalisée (facultatif)<input name="custom_domain" value="{{ old('custom_domain', $store->custom_domain) }}" placeholder="www.maboutique.com" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3"><span class="mt-1 block text-xs text-slate-500">À remplir si vous avez déjà une adresse web pour votre boutique.</span></label>
                <label class="text-sm font-medium">Phrase d'accroche<input name="shop_tagline" value="{{ old('shop_tagline', $store->shop_tagline) }}" placeholder="La qualité au meilleur prix" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3"></label>
                <label class="text-sm font-medium md:col-span-2">Annonce de la boutique<textarea name="shop_announcement" rows="2" placeholder="Livraison gratuite dès 30 000 F CFA..." class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-3">{{ old('shop_announcement', $store->shop_announcement) }}</textarea></label>
                <label class="text-sm font-medium">Icône de l’onglet du navigateur<input name="favicon" type="file" accept=".png,.ico,.jpg,.jpeg" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
                <label class="text-sm font-medium md:col-span-2">Image de bannière<input name="homepage_banner" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold">Moyens de paiement en ligne</h2><p class="mt-1 text-sm text-slate-500">Ces moyens de paiement sont proposés sur la boutique en ligne.</p>
            @php($webPayments = $store->web_payment_methods ?: ['mobile_money'])<div class="mt-4 grid gap-3 sm:grid-cols-3">@foreach(['mobile_money'=>'Mobile Money','card'=>'Carte bancaire'] as $value=>$label)<label class="flex items-center gap-3 rounded-xl border border-slate-200 p-4"><input type="checkbox" name="web_payment_methods[]" value="{{ $value }}" @checked(in_array($value, $webPayments, true)) class="h-4 w-4 text-cyan-600"><span class="text-sm font-medium">{{ $label }}</span></label>@endforeach<label class="flex items-center gap-3 rounded-xl border border-slate-200 p-4"><input type="checkbox" name="cash_on_delivery" value="1" @checked($store->cash_on_delivery ?? true) class="h-4 w-4 text-cyan-600"><span class="text-sm font-medium">Paiement à la livraison</span></label></div>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold">Éléments affichés sur la page d’accueil</h2><div class="mt-4 grid gap-3 sm:grid-cols-3">@foreach(['banner'=>'Bannière publicitaire','featured'=>'Produits vedettes','testimonials'=>'Avis des clients'] as $value=>$label)<label class="flex items-center gap-3 rounded-xl border border-slate-200 p-4"><input type="checkbox" name="homepage_blocks[]" value="{{ $value }}" @checked(in_array($value, $store->homepage_blocks ?: ['banner','featured'], true)) class="h-4 w-4 text-cyan-600"><span class="text-sm font-medium">{{ $label }}</span></label>@endforeach</div>
        </section>
        <div class="flex justify-end"><button class="rounded-xl bg-cyan-600 px-5 py-3 text-sm font-semibold text-white">Enregistrer la configuration</button></div>
    </form>
    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Catalogue</p>
                <h2 class="mt-1 text-xl font-bold">Produits de la boutique</h2>
                <p class="mt-1 text-sm text-slate-500">Recherchez vos produits, classez-les par groupe et choisissez ceux qui sont visibles en ligne.</p>
            </div>
            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                <span>Recherche rapide</span>
                <input id="catalog-search" type="search" data-catalog-filter placeholder="Nom, catégorie ou groupe" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal sm:w-72">
            </label>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3">
            <p class="text-sm text-slate-600"><span id="catalog-visible-count" class="font-bold text-slate-900">{{ $products->count() }}</span> produit(s) dans le catalogue</p>
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                <input id="published-only" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-cyan-700 focus:ring-cyan-600">
                Voir uniquement les produits publiés
            </label>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-2 py-3">Produit</th><th class="px-2 py-3">Groupe de produits</th><th class="px-2 py-3 text-right">Stock disponible</th><th class="px-2 py-3 text-right">Prix</th><th class="px-2 py-3 text-right">Visible en ligne</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($products as $product)
                        @php($availableStock = $product->availableStock())
                        <tr data-catalog-row data-name="{{ mb_strtolower($product->name) }}" data-category="{{ mb_strtolower($product->category ?? '') }}" data-collection="{{ mb_strtolower($product->web_collection ?? '') }}" data-published="{{ $product->is_published ? '1' : '0' }}" class="transition hover:bg-slate-50">
                            <td class="px-2 py-3">
                                <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $product->category ?: 'Sans catégorie' }}</p>
                            </td>
                            <td class="px-2 py-3">
                                <form method="POST" action="{{ route('ecommerce.products.publish', $product) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="web_collection" value="{{ $product->web_collection }}" placeholder="Ex. Promotions" class="w-40 rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                                    <input type="hidden" name="is_published" value="{{ $product->is_published ? '1' : '0' }}">
                                    <button name="save_collection" value="1" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-cyan-200 hover:text-cyan-800">Enregistrer</button>
                                </form>
                            </td>
                            <td class="px-2 py-3 text-right">
                                <span class="font-semibold {{ $availableStock > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($availableStock, 0, ',', ' ') }}</span>
                            </td>
                            <td class="whitespace-nowrap px-2 py-3 text-right font-medium text-slate-700">{{ number_format($product->unit_price, 0, ',', ' ') }} F CFA</td>
                            <td class="px-2 py-3 text-right">
                                <form method="POST" action="{{ route('ecommerce.products.publish', $product) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="web_collection" value="{{ $product->web_collection }}">
                                    <button name="is_published" value="{{ $product->is_published ? '0' : '1' }}" class="rounded-full px-3 py-2 text-xs font-bold transition {{ $product->is_published ? 'bg-emerald-50 text-emerald-800 hover:bg-rose-50 hover:text-rose-800' : 'bg-slate-100 text-slate-700 hover:bg-cyan-50 hover:text-cyan-800' }}">{{ $product->is_published ? 'Publié · Retirer' : 'Non publié · Publier' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p id="catalog-empty-state" class="hidden rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Aucun produit ne correspond à ces filtres.</p>
        </div>
    </section>
</main>
<script>
    const catalogSearch = document.getElementById('catalog-search');
    const publishedOnly = document.getElementById('published-only');
    const catalogRows = [...document.querySelectorAll('[data-catalog-row]')];
    const visibleCount = document.getElementById('catalog-visible-count');
    const emptyState = document.getElementById('catalog-empty-state');

    function filterCatalog() {
        const searchTerm = catalogSearch.value.trim().toLocaleLowerCase();
        const onlyPublished = publishedOnly.checked;
        let visibleRows = 0;

        catalogRows.forEach((row) => {
            const matchesSearch = [row.dataset.name, row.dataset.category, row.dataset.collection]
                .some((value) => value.includes(searchTerm));
            const matchesPublication = !onlyPublished || row.dataset.published === '1';
            const isVisible = matchesSearch && matchesPublication;

            row.classList.toggle('hidden', !isVisible);
            visibleRows += Number(isVisible);
        });

        visibleCount.textContent = new Intl.NumberFormat('fr-FR').format(visibleRows);
        emptyState.classList.toggle('hidden', visibleRows > 0);
    }

    catalogSearch.addEventListener('input', filterCatalog);
    publishedOnly.addEventListener('change', filterCatalog);
</script>
</body>
</html>
