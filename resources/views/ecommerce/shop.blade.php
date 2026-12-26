<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $store->shop_tagline ?: ($store->description ?: 'Découvrez la boutique en ligne de '.$store->name.'.') }}">
    <title>{{ $store->name }} · Boutique en ligne</title>
    @if ($store->favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$store->favicon_path) }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { --shop-primary: {{ $store->primary_color ?: '#0891b2' }}; }
        .shop-primary-bg { background-color: var(--shop-primary); }
        .shop-primary-text { color: var(--shop-primary); }
        .shop-primary-border { border-color: var(--shop-primary); }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    @php
        $currencyLabel = $store->currency === 'XOF' ? 'F CFA' : ($store->currency ?: 'F CFA');
        $paymentLabels = ['mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'];
        $paymentMethods = $store->web_payment_methods ?: [];
        $hasPaymentMethods = count($paymentMethods) > 0 || $store->cash_on_delivery;
        $categories = $products->pluck('category')
            ->map(fn (?string $category): string => trim($category ?? ''))
            ->filter(fn (string $category): bool => $category !== '')
            ->unique()
            ->sort()
            ->values();
    @endphp

    @if ($store->shop_announcement)
        <div class="bg-slate-950 px-4 py-2 text-center text-xs font-medium text-white sm:text-sm">
            {{ $store->shop_announcement }}
        </div>
    @endif

    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 px-4 py-3 sm:px-6 lg:grid-cols-[auto_minmax(18rem,1fr)_auto] lg:px-8">
                <a href="{{ route('ecommerce.shop', $store) }}" class="flex min-w-0 items-center gap-3" aria-label="Accueil de la boutique {{ $store->name }}">
                    @if ($store->logo_path)
                        <img src="{{ asset('storage/'.$store->logo_path) }}" class="h-11 w-11 rounded-xl bg-white object-cover" alt="Logo de {{ $store->name }}">
                    @else
                        <span class="shop-primary-bg flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg font-bold text-white">{{ mb_substr($store->name, 0, 1) }}</span>
                    @endif
                    <span class="min-w-0">
                        <span class="block truncate text-base font-bold tracking-tight text-slate-950 sm:text-lg">{{ $store->name }}</span>
                        <span class="block text-xs text-slate-500">Boutique officielle</span>
                    </span>
                </a>

                <label id="recherche" class="relative col-span-2 row-start-2 min-w-0 lg:col-span-1 lg:col-start-2 lg:row-start-1">
                    <span class="sr-only">Rechercher un produit</span>
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
                    <input id="product-search" type="search" placeholder="Rechercher un produit..." class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-12 pr-4 text-sm outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">
                </label>

                <a href="#panier" class="col-start-2 row-start-1 inline-flex items-center gap-2 justify-self-end rounded-xl bg-slate-950 px-3 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300 sm:px-4 lg:col-start-3" aria-label="Voir mon panier">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                    <span class="hidden sm:inline">Panier</span>
                    <span id="header-cart-count" class="shop-primary-bg inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-xs text-white" aria-live="polite">0</span>
                </a>
        </div>
        <div class="border-b border-slate-200 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center gap-5 overflow-x-auto px-4 py-2.5 text-sm sm:px-6 lg:px-8" aria-label="Catégories de produits">
                <button type="button" data-category-shortcut="" aria-pressed="true" class="category-shortcut shop-primary-text shrink-0 font-bold">Tout voir</button>
                @foreach ($categories as $category)
                    <button type="button" data-category-shortcut="{{ $category }}" aria-pressed="false" class="category-shortcut shrink-0 font-medium text-slate-600 transition hover:text-slate-950">{{ $category }}</button>
                @endforeach
                @if ($collections->isNotEmpty())
                    <a href="#collections" class="shrink-0 font-medium text-slate-600 transition hover:text-slate-950">Collections</a>
                @endif
                @if ($customer)
                    <a href="{{ route('ecommerce.customer.account', $store) }}" class="ml-auto shrink-0 font-bold text-slate-900">Mon compte</a>
                    <form method="POST" action="{{ route('ecommerce.customer.logout', $store) }}" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Déconnexion" title="Déconnexion" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        </button>
                    </form>
                @else
                    <a href="{{ route('ecommerce.customer.login', $store) }}" class="ml-auto shrink-0 font-semibold text-slate-700 transition hover:text-slate-950">Connexion</a>
                    <a href="{{ route('ecommerce.customer.register', $store) }}" class="shop-primary-text shrink-0 font-bold hover:underline">Créer un compte</a>
                @endif
                <a href="#contact" class="shrink-0 font-medium text-slate-600 transition hover:text-slate-950">Contact</a>
            </nav>
        </div>
    </header>

    <main>
        <section id="accueil" class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8 lg:pt-8">
            <div class="relative isolate flex min-h-[25rem] overflow-hidden rounded-[2rem] bg-slate-900 sm:min-h-[31rem]">
                @if (in_array('banner', $store->homepage_blocks ?: [], true) && $store->homepage_banner_path)
                    <img src="{{ asset('storage/'.$store->homepage_banner_path) }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
                    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950/90 via-slate-950/65 to-slate-950/10"></div>
                @else
                    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-slate-950 via-slate-900 to-cyan-950"></div>
                    <div class="absolute -right-20 -top-32 -z-10 h-96 w-96 rounded-full bg-cyan-400/20 blur-3xl"></div>
                    <div class="absolute -bottom-48 right-1/4 -z-10 h-96 w-96 rounded-full bg-blue-500/20 blur-3xl"></div>
                @endif
                <div class="grid w-full items-center gap-10 p-7 sm:p-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:px-16 lg:py-14">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            La boutique de {{ $store->name }}
                        </span>
                        <h1 class="mt-6 max-w-2xl text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-6xl">
                            {{ $store->shop_tagline ?: 'Le bon choix, en quelques clics.' }}
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-200 sm:text-lg">
                            {{ $store->description ?: 'Découvrez notre sélection et commandez simplement depuis notre boutique en ligne.' }}
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <a href="#produits" class="shop-primary-bg inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-white/30">
                                Découvrir les produits <span aria-hidden="true">→</span>
                            </a>
                            <span class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-semibold text-white backdrop-blur">
                                {{ number_format($products->count(), 0, ',', ' ') }} article(s) au catalogue
                            </span>
                        </div>
                    </div>
                    <div class="hidden rounded-2xl border border-white/15 bg-white/10 p-5 text-white backdrop-blur-sm lg:block">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-cyan-200">Achetez en toute simplicité</p>
                        <div class="mt-5 grid gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-cyan-200">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                                </span>
                                <div><p class="text-sm font-semibold">Produits sélectionnés</p><p class="mt-1 text-xs leading-5 text-slate-300">Un catalogue actualisé selon les disponibilités.</p></div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-cyan-200">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="17.5" cy="18" r="1.5"/></svg>
                                </span>
                                <div><p class="text-sm font-semibold">Livraison à renseigner</p><p class="mt-1 text-xs leading-5 text-slate-300">Indiquez vos coordonnées lors de la commande.</p></div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-cyan-200">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M3 10h18"/></svg>
                                </span>
                                <div><p class="text-sm font-semibold">Paiement au choix</p><p class="mt-1 text-xs leading-5 text-slate-300">Les moyens de paiement proposés sont affichés à la commande.</p></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto grid max-w-7xl gap-3 px-4 py-5 sm:grid-cols-3 sm:px-6 lg:px-8">
            <article class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-4">
                <span class="shop-primary-text flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                </span>
                <div><p class="text-sm font-bold">Stock actualisé</p><p class="text-xs text-slate-500">Disponibilité indiquée sur chaque produit</p></div>
            </article>
            <article class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-4">
                <span class="shop-primary-text flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                </span>
                <div><p class="text-sm font-bold">Commande sécurisée</p><p class="text-xs text-slate-500">Vos informations sont transmises à la boutique</p></div>
            </article>
            <article class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-4">
                <span class="shop-primary-text flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v11H7l-3 3V5Z"/><path stroke-linecap="round" d="M8 9h8M8 12h5"/></svg>
                </span>
                <div><p class="text-sm font-bold">Besoin d’aide ?</p><p class="text-xs text-slate-500">Contactez directement {{ $store->name }}</p></div>
            </article>
        </section>

        @if (session('status'))
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
            </div>
        @endif
        @if ($errors->any())
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
            </div>
        @endif

        <section id="collections" class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
            <div id="produits" class="scroll-mt-24 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.18em]">La sélection de la boutique</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Découvrez nos produits</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Parcourez le catalogue, choisissez vos articles et ajoutez-les au panier.</p>
                </div>
                <p class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700">
                    <span id="storefront-product-count" aria-live="polite">{{ $products->count() }}</span> produit(s)
                </p>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0">
                    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
                        <label class="sr-only" for="category-filter">Filtrer par catégorie</label>
                        <select id="category-filter" class="rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-700 focus:outline-none focus:ring-4 focus:ring-slate-100">
                            <option value="">Toutes les catégories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                        <button id="clear-filters" type="button" class="hidden rounded-xl px-3 py-3 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">Effacer</button>
                    </div>

                    @if ($collections->isNotEmpty())
                        <div class="mt-5">
                            <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Collections</p>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-collection="" aria-pressed="true" class="collection-filter shop-primary-bg rounded-full px-4 py-2 text-xs font-bold text-white shadow-sm transition">Tout voir</button>
                                @foreach ($collections as $collection)
                                    <button type="button" data-collection="{{ mb_strtolower($collection) }}" aria-pressed="false" class="collection-filter rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-950">{{ $collection }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="mb-3 mt-6 text-xs text-slate-500" aria-live="polite"><span id="visible-product-count">{{ $products->count() }}</span> produit(s) affiché(s)</p>
                    <div id="product-grid" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($products as $product)
                            @php($availableStock = $product->availableStock())
                            <article class="product-card group overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-200 hover:-translate-y-1 hover:border-slate-300 hover:shadow-xl" data-name="{{ mb_strtolower($product->name) }}" data-category="{{ $product->category }}" data-collection="{{ mb_strtolower($product->web_collection ?? '') }}">
                                <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                                    @if ($product->image_path)
                                        <img src="{{ asset('storage/'.$product->image_path) }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" alt="{{ $product->name }}" loading="lazy">
                                    @else
                                        <div class="flex h-full flex-col items-center justify-center gap-2 text-slate-400">
                                            <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                                            <span class="text-xs font-medium">Image bientôt disponible</span>
                                        </div>
                                    @endif
                                    @if ($product->web_collection)
                                        <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-slate-700 shadow-sm">{{ $product->web_collection }}</span>
                                    @endif
                                    @if ($availableStock < 1)
                                        <span class="absolute right-3 top-3 rounded-full bg-slate-950/80 px-3 py-1 text-[11px] font-bold text-white">Épuisé</span>
                                    @endif
                                </div>
                                <div class="p-4">
                                    <p class="shop-primary-text text-[11px] font-bold uppercase tracking-[0.14em]">{{ $product->category ?: 'À découvrir' }}</p>
                                    <h3 class="mt-1 line-clamp-1 text-base font-bold text-slate-950">{{ $product->name }}</h3>
                                    @if ($product->description)
                                        <p class="mt-2 line-clamp-2 min-h-10 text-xs leading-5 text-slate-500">{{ $product->description }}</p>
                                    @else
                                        <p class="mt-2 min-h-10 text-xs leading-5 text-slate-500">Retrouvez ce produit dans la sélection de {{ $store->name }}.</p>
                                    @endif
                                    <button
                                        type="button"
                                        class="product-details-open shop-primary-text mt-3 inline-flex items-center gap-1 text-sm font-bold hover:underline focus:outline-none focus:ring-2 focus:ring-slate-300"
                                        data-product-details-target="product-details-{{ $product->id }}"
                                        aria-haspopup="dialog"
                                    >
                                        Voir les détails <span aria-hidden="true">→</span>
                                    </button>
                                    <div class="mt-4 flex items-end justify-between gap-3">
                                        <div>
                                            <p class="text-[11px] text-slate-500">Prix</p>
                                            <p class="mt-0.5 text-lg font-extrabold text-slate-950">{{ number_format($product->unit_price, 0, ',', ' ') }} <span class="text-xs font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                                        </div>
                                        <button type="button" class="add-to-cart shop-primary-bg inline-flex items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-slate-200 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600" data-id="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->unit_price }}" data-stock="{{ $availableStock }}" @disabled($availableStock < 1)>
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg>
                                            Ajouter
                                        </button>
                                    </div>
                                    <p class="mt-3 flex items-center gap-1.5 text-[11px] {{ $availableStock > 0 ? 'text-emerald-700' : 'text-slate-500' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $availableStock > 0 ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $availableStock > 0 ? $availableStock.' disponible(s)' : 'Indisponible actuellement' }}
                                    </p>
                                </div>
                                <dialog
                                    id="product-details-{{ $product->id }}"
                                    class="m-auto max-h-[92vh] w-[min(56rem,calc(100%-2rem))] overflow-y-auto rounded-3xl border-0 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60"
                                    aria-labelledby="product-details-title-{{ $product->id }}"
                                >
                                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-5 py-4 backdrop-blur sm:px-7">
                                        <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.16em]">Fiche article</p>
                                        <button type="button" data-product-details-close class="inline-flex h-10 w-10 items-center justify-center rounded-full text-2xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Fermer les détails de {{ $product->name }}">×</button>
                                    </div>
                                    <div class="grid md:grid-cols-2">
                                        <div class="aspect-[4/3] bg-slate-100 md:aspect-auto md:min-h-[28rem]">
                                            @if ($product->image_path)
                                                <img src="{{ asset('storage/'.$product->image_path) }}" class="h-full w-full object-cover" alt="{{ $product->name }}" loading="lazy">
                                            @else
                                                <div class="flex h-full min-h-64 flex-col items-center justify-center gap-3 text-slate-400">
                                                    <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                                                    <span class="text-sm font-medium">Image bientôt disponible</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="grid content-start gap-5 p-5 sm:p-7">
                                            <div>
                                                <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.14em]">{{ $product->category ?: 'À découvrir' }}</p>
                                                <h2 id="product-details-title-{{ $product->id }}" class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950">{{ $product->name }}</h2>
                                                @if ($product->description)
                                                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $product->description }}</p>
                                                @else
                                                    <p class="mt-3 text-sm leading-6 text-slate-500">Retrouvez ce produit dans la sélection de {{ $store->name }}.</p>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-end justify-between gap-3 rounded-2xl bg-slate-50 p-4">
                                                <div>
                                                    <p class="text-xs font-medium text-slate-500">Prix</p>
                                                    <p class="mt-1 text-2xl font-extrabold text-slate-950">{{ number_format($product->unit_price, 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">{{ $currencyLabel }}</span></p>
                                                </div>
                                                <p class="inline-flex items-center gap-2 text-sm font-semibold {{ $availableStock > 0 ? 'text-emerald-700' : 'text-slate-500' }}">
                                                    <span class="h-2 w-2 rounded-full {{ $availableStock > 0 ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                    {{ $availableStock > 0 ? $availableStock.' disponible(s)' : 'Indisponible actuellement' }}
                                                </p>
                                            </div>

                                            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                                @if ($product->brand)
                                                    <div><dt class="text-xs font-medium text-slate-500">Marque</dt><dd class="mt-1 font-semibold text-slate-800">{{ $product->brand }}</dd></div>
                                                @endif
                                                @if ($product->sku)
                                                    <div><dt class="text-xs font-medium text-slate-500">Référence</dt><dd class="mt-1 font-semibold text-slate-800">{{ $product->sku }}</dd></div>
                                                @endif
                                                <div><dt class="text-xs font-medium text-slate-500">Type</dt><dd class="mt-1 font-semibold text-slate-800">{{ ['standard' => 'Produit simple', 'fashion' => 'Mode et habillement', 'electronics' => 'Électronique', 'bundle' => 'Pack ou lot', 'other' => 'Autre'][$product->product_type] ?? 'Produit' }}</dd></div>
                                                <div><dt class="text-xs font-medium text-slate-500">Unité</dt><dd class="mt-1 font-semibold text-slate-800">{{ $product->unit }}</dd></div>
                                                @if ($product->web_collection)
                                                    <div><dt class="text-xs font-medium text-slate-500">Collection</dt><dd class="mt-1 font-semibold text-slate-800">{{ $product->web_collection }}</dd></div>
                                                @endif
                                            </dl>

                                            @if (! empty($product->custom_attributes))
                                                <section class="grid gap-3">
                                                    <h3 class="text-sm font-bold text-slate-900">Caractéristiques</h3>
                                                    <dl class="grid gap-2 text-sm sm:grid-cols-2">
                                                        @foreach ($product->custom_attributes as $attribute)
                                                            <div class="rounded-xl border border-slate-200 px-3 py-2">
                                                                <dt class="text-xs text-slate-500">{{ $attribute['name'] ?? 'Détail' }}</dt>
                                                                <dd class="mt-1 font-semibold text-slate-800">{{ $attribute['value'] ?? '' }}</dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                </section>
                                            @endif

                                            @if ($product->hasComponentStock())
                                                <section class="grid gap-2">
                                                    <h3 class="text-sm font-bold text-slate-900">Composition du lot</h3>
                                                    <ul class="grid gap-2 text-sm text-slate-600">
                                                        @foreach ($product->components as $component)
                                                            <li class="flex justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2">
                                                                <span>{{ $component->name }}</span>
                                                                <span class="shrink-0 font-semibold">{{ $component->pivot->quantity }} {{ $component->unit }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </section>
                                            @endif

                                            @if ($product->variants->contains(fn (\App\Models\ProductVariant $variant): bool => filled($variant->size) || filled($variant->color)))
                                                <section class="grid gap-3">
                                                    <h3 class="text-sm font-bold text-slate-900">Variantes proposées</h3>
                                                    <ul class="flex flex-wrap gap-2">
                                                        @foreach ($product->variants as $variant)
                                                            @if (filled($variant->size) || filled($variant->color))
                                                                <li class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                                                    @if (filled($variant->size))
                                                                        Taille {{ $variant->size }}
                                                                    @endif
                                                                    @if (filled($variant->size) && filled($variant->color))
                                                                        ·
                                                                    @endif
                                                                    @if (filled($variant->color))
                                                                        Couleur {{ $variant->color }}
                                                                    @endif
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                    <p class="text-xs text-slate-500">Les variantes sont présentées à titre informatif.</p>
                                                </section>
                                            @endif

                                            <button type="button" class="add-to-cart shop-primary-bg inline-flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-slate-200 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600" data-id="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->unit_price }}" data-stock="{{ $availableStock }}" @disabled($availableStock < 1)>
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg>
                                                Ajouter au panier
                                            </button>
                                        </div>
                                    </div>
                                </dialog>
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 xl:col-span-3">
                                <p class="text-lg font-bold text-slate-800">Le catalogue se prépare</p>
                                <p class="mt-2 text-sm text-slate-500">Les produits de cette boutique seront bientôt disponibles.</p>
                            </div>
                        @endforelse
                    </div>
                    <div id="empty-filter" class="mt-2 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <p class="font-bold text-slate-800">Aucun produit trouvé</p>
                        <p class="mt-1 text-sm text-slate-500">Essayez une autre recherche, catégorie ou collection.</p>
                    </div>
                </div>

                <aside id="panier" class="scroll-mt-24 h-fit rounded-2xl border border-slate-200 bg-white shadow-lg shadow-slate-200/50 lg:sticky lg:top-24">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5">
                        <div>
                            <p class="shop-primary-text text-[11px] font-bold uppercase tracking-[0.16em]">Votre sélection</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-950">Mon panier</h2>
                        </div>
                        <span id="cart-count" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700" aria-live="polite">0 article</span>
                    </div>
                    <div class="p-5">
                        <div id="cart-items" class="grid max-h-72 gap-3 overflow-y-auto">
                            <div id="empty-cart" class="rounded-xl bg-slate-50 px-4 py-8 text-center">
                                <svg class="mx-auto h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                                <p class="mt-3 text-sm font-semibold text-slate-700">Votre panier est vide</p>
                                <p class="mt-1 text-xs text-slate-500">Ajoutez un article pour commencer.</p>
                            </div>
                        </div>
                        <div class="mt-5 flex items-center justify-between border-t border-slate-200 pt-4">
                            <span class="text-sm font-semibold text-slate-700">Sous-total</span>
                            <strong id="cart-total" class="text-xl font-extrabold text-slate-950">0 {{ $currencyLabel }}</strong>
                        </div>
                        <p class="mt-1 text-right text-[11px] text-slate-500">Les frais éventuels sont confirmés par la boutique.</p>

                        @if (! $customer)
                            <div class="mt-5 border-t border-slate-100 pt-5">
                                <h3 class="text-sm font-bold text-slate-900">Connectez-vous pour commander</h3>
                                <p class="mt-2 text-xs leading-5 text-slate-500">La commande est réservée aux clients inscrits auprès de cette boutique.</p>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <a href="{{ route('ecommerce.customer.login', $store) }}" class="rounded-xl border border-slate-300 px-3 py-3 text-center text-xs font-bold text-slate-700 transition hover:bg-slate-50">Se connecter</a>
                                    <a href="{{ route('ecommerce.customer.register', $store) }}" class="shop-primary-bg rounded-xl px-3 py-3 text-center text-xs font-bold text-white transition hover:brightness-110">Créer un compte</a>
                                </div>
                            </div>
                        @elseif ($hasPaymentMethods)
                            <form id="checkout-form" method="POST" action="{{ route('ecommerce.checkout', $store) }}" class="mt-5 hidden border-t border-slate-100 pt-5">
                                @csrf
                                <input id="items-input" type="hidden" name="items">
                                <h3 class="text-sm font-bold text-slate-900">Informations de livraison</h3>
                                <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                                    Commande pour <span class="font-bold text-slate-900">{{ $customer->name }}</span> · {{ $customer->phone }}
                                </p>
                                <div class="mt-3 grid gap-3">
                                    <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                        Adresse de livraison
                                        <textarea name="delivery_address" required autocomplete="street-address" rows="2" placeholder="Commune, quartier, repère..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">{{ old('delivery_address', $customer->address) }}</textarea>
                                    </label>
                                    <label class="grid gap-1 text-xs font-semibold text-slate-600">
                                        Mode de paiement
                                        <select name="payment_method" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
                                            @foreach ($paymentMethods as $method)
                                                <option value="{{ $method }}" @selected(old('payment_method', $paymentMethods[0] ?? '') === $method)>{{ $paymentLabels[$method] ?? $method }}</option>
                                            @endforeach
                                            @if ($store->cash_on_delivery)
                                                <option value="cash_on_delivery" @selected(old('payment_method') === 'cash_on_delivery')>Paiement à la livraison</option>
                                            @endif
                                        </select>
                                    </label>
                                </div>
                                <button id="checkout-submit" class="shop-primary-bg mt-4 flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-slate-200">
                                    Confirmer la commande <span aria-hidden="true">→</span>
                                </button>
                                <p class="mt-3 text-center text-[11px] leading-5 text-slate-500">La boutique vous recontactera pour confirmer votre commande et sa livraison.</p>
                            </form>
                        @elseif (! $hasPaymentMethods)
                            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">La commande en ligne est temporairement indisponible. Contactez directement la boutique pour commander.</p>
                        @endif
                    </div>
                </aside>
            </div>
        </section>
    </main>

    <footer id="contact" class="mt-16 border-t border-slate-200 bg-slate-950 text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-3 lg:px-8">
            <div>
                <p class="text-lg font-bold">{{ $store->name }}</p>
                <p class="mt-2 max-w-sm text-sm leading-6 text-slate-400">{{ $store->shop_tagline ?: 'Merci de faire vos achats auprès de notre boutique.' }}</p>
            </div>
            <div>
                <p class="text-sm font-bold">Contact boutique</p>
                @if ($store->phone)
                    <a href="tel:{{ $store->phone }}" class="mt-2 block text-sm text-slate-300 transition hover:text-white">{{ $store->phone }}</a>
                @endif
                @if ($store->email)
                    <a href="mailto:{{ $store->email }}" class="mt-1 block break-all text-sm text-slate-300 transition hover:text-white">{{ $store->email }}</a>
                @endif
                @if ($store->address)
                    <p class="mt-2 text-sm text-slate-400">{{ $store->address }}</p>
                @endif
                @if (! $store->phone && ! $store->email && ! $store->address)
                    <p class="mt-2 text-sm text-slate-400">Les coordonnées de la boutique seront communiquées lors de la confirmation de commande.</p>
                @endif
            </div>
            <div class="md:text-right">
                <p class="text-sm font-bold">Une question sur un produit ?</p>
                <p class="mt-2 text-sm leading-6 text-slate-400">Ajoutez-le à votre panier et laissez vos coordonnées. La boutique pourra vous recontacter pour confirmer les détails.</p>
            </div>
        </div>
        <div class="border-t border-white/10 px-4 py-4 text-center text-xs text-slate-500">
            © {{ now()->year }} {{ $store->name }} · Tous droits réservés
        </div>
    </footer>

    <script>
        const cart = new Map();
        const cartStorageKey = @js('storefront-cart-'.$store->id);
        if ({{ session('clear_cart') ? 'true' : 'false' }}) {
            sessionStorage.removeItem(cartStorageKey);
        }
        const currencyLabel = @js($currencyLabel);
        const cartItems = document.getElementById('cart-items');
        const checkoutForm = document.getElementById('checkout-form');
        const paymentMethodsAvailable = {{ $hasPaymentMethods ? 'true' : 'false' }};
        const formatPrice = (price) => `${new Intl.NumberFormat('fr-FR').format(price)} ${currencyLabel}`;
        const availableProducts = new Map(
            [...document.querySelectorAll('.add-to-cart')].map((button) => [
                Number(button.dataset.id),
                {
                    id: Number(button.dataset.id),
                    name: button.dataset.name,
                    price: Number(button.dataset.price),
                    stock: Number(button.dataset.stock),
                },
            ]),
        );

        function createCartButton(label, action, productId, disabled = false) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.action = action;
            button.dataset.id = String(productId);
            button.textContent = label;
            button.disabled = disabled;
            button.setAttribute('aria-label', label === '−' ? 'Diminuer la quantité' : 'Augmenter la quantité');
            button.className = 'flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40';

            return button;
        }

        function renderCart() {
            const items = [...cart.values()];
            const count = items.reduce((total, item) => total + item.quantity, 0);
            const total = items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const countLabel = `${count} article${count > 1 ? 's' : ''}`;

            document.getElementById('cart-count').textContent = countLabel;
            document.getElementById('header-cart-count').textContent = new Intl.NumberFormat('fr-FR').format(count);
            document.getElementById('cart-total').textContent = formatPrice(total);
            const serializedCart = items.map((item) => ({
                product_id: item.id,
                quantity: item.quantity,
            }));
            const itemsInput = document.getElementById('items-input');
            if (itemsInput) {
                itemsInput.value = JSON.stringify(serializedCart);
            }
            sessionStorage.setItem(cartStorageKey, JSON.stringify(serializedCart));
            document.getElementById('checkout-hint')?.classList.toggle('hidden', items.length > 0);
            checkoutForm?.classList.toggle('hidden', items.length === 0 || !paymentMethodsAvailable);

            cartItems.replaceChildren();
            if (items.length === 0) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'rounded-xl bg-slate-50 px-4 py-8 text-center';
                emptyMessage.innerHTML = '<p class="text-sm font-semibold text-slate-700">Votre panier est vide</p><p class="mt-1 text-xs text-slate-500">Ajoutez un article pour commencer.</p>';
                cartItems.append(emptyMessage);
                return;
            }

            items.forEach((item) => {
                const row = document.createElement('article');
                row.className = 'flex items-center gap-3 rounded-xl border border-slate-100 p-3';
                const details = document.createElement('div');
                details.className = 'min-w-0 flex-1';
                const name = document.createElement('p');
                name.className = 'truncate text-sm font-semibold text-slate-900';
                name.textContent = item.name;
                const price = document.createElement('p');
                price.className = 'mt-1 text-xs text-slate-500';
                price.textContent = `${formatPrice(item.price)} · ${item.quantity}`;
                details.append(name, price);

                const quantityControls = document.createElement('div');
                quantityControls.className = 'flex shrink-0 items-center gap-1';
                quantityControls.append(
                    createCartButton('−', 'decrease', item.id),
                    createCartButton('+', 'increase', item.id, item.quantity >= item.stock),
                );
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.dataset.action = 'remove';
                removeButton.dataset.id = String(item.id);
                removeButton.textContent = 'Retirer';
                removeButton.className = 'ml-1 text-[11px] font-semibold text-slate-500 underline underline-offset-2 hover:text-rose-700';
                quantityControls.append(removeButton);
                row.append(details, quantityControls);
                cartItems.append(row);
            });
        }

        document.querySelectorAll('.add-to-cart').forEach((button) => button.addEventListener('click', () => {
            const product = availableProducts.get(Number(button.dataset.id));
            const existing = cart.get(product.id);

            if (existing) {
                existing.quantity = Math.min(existing.quantity + 1, product.stock);
            } else {
                cart.set(product.id, { ...product, quantity: 1 });
            }

            renderCart();
        }));

        cartItems.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const button = event.target.closest('button[data-action]');
            if (!button) {
                return;
            }

            const item = cart.get(Number(button.dataset.id));
            if (!item) {
                return;
            }

            if (button.dataset.action === 'increase') {
                item.quantity = Math.min(item.quantity + 1, item.stock);
            } else if (button.dataset.action === 'decrease') {
                item.quantity -= 1;
                if (item.quantity < 1) {
                    cart.delete(item.id);
                }
            } else if (button.dataset.action === 'remove') {
                cart.delete(item.id);
            }

            renderCart();
        });

        const searchInput = document.getElementById('product-search');
        const categoryFilter = document.getElementById('category-filter');
        const categoryShortcuts = [...document.querySelectorAll('.category-shortcut')];
        const clearFilters = document.getElementById('clear-filters');
        let activeCollection = '';

        function filterProducts() {
            const search = searchInput.value.trim().toLocaleLowerCase();
            const category = categoryFilter.value;
            const hasProducts = document.querySelector('.product-card') !== null;
            let visible = 0;

            categoryShortcuts.forEach((button) => {
                const isSelected = button.dataset.categoryShortcut === category;
                button.setAttribute('aria-pressed', String(isSelected));
                button.classList.toggle('font-bold', isSelected);
                button.classList.toggle('shop-primary-text', isSelected);
            });

            document.querySelectorAll('.product-card').forEach((card) => {
                const matches = card.dataset.name.includes(search)
                    && (!category || card.dataset.category === category)
                    && (!activeCollection || card.dataset.collection === activeCollection);
                card.classList.toggle('hidden', !matches);
                visible += Number(matches);
            });

            document.getElementById('empty-filter').classList.toggle('hidden', visible > 0 || !hasProducts);
            document.getElementById('visible-product-count').textContent = new Intl.NumberFormat('fr-FR').format(visible);
            document.getElementById('storefront-product-count').textContent = new Intl.NumberFormat('fr-FR').format(visible);
            clearFilters.classList.toggle('hidden', !search && !category && !activeCollection);
        }

        searchInput.addEventListener('input', filterProducts);
        categoryFilter.addEventListener('change', filterProducts);
        categoryShortcuts.forEach((button) => button.addEventListener('click', () => {
            categoryFilter.value = button.dataset.categoryShortcut;
            filterProducts();
        }));
        clearFilters.addEventListener('click', () => {
            searchInput.value = '';
            categoryFilter.value = '';
            activeCollection = '';
            document.querySelectorAll('.collection-filter').forEach((button) => {
                const isSelected = button.dataset.collection === '';
                button.setAttribute('aria-pressed', String(isSelected));
                button.classList.toggle('shop-primary-bg', isSelected);
                button.classList.toggle('text-white', isSelected);
                button.classList.toggle('border', !isSelected);
                button.classList.toggle('border-slate-200', !isSelected);
                button.classList.toggle('bg-white', !isSelected);
                button.classList.toggle('text-slate-600', !isSelected);
            });
            filterProducts();
        });
        document.querySelectorAll('.collection-filter').forEach((button) => button.addEventListener('click', () => {
            activeCollection = button.dataset.collection;
            document.querySelectorAll('.collection-filter').forEach((filterButton) => {
                const isSelected = filterButton === button;
                filterButton.setAttribute('aria-pressed', String(isSelected));
                filterButton.classList.toggle('shop-primary-bg', isSelected);
                filterButton.classList.toggle('text-white', isSelected);
                filterButton.classList.toggle('border', !isSelected);
                filterButton.classList.toggle('border-slate-200', !isSelected);
                filterButton.classList.toggle('bg-white', !isSelected);
                filterButton.classList.toggle('text-slate-600', !isSelected);
            });
            filterProducts();
        }));

        const restoredItems = @json(old('items', []));
        const storedItems = JSON.parse(sessionStorage.getItem(cartStorageKey) ?? '[]');
        const itemsToRestore = Array.isArray(restoredItems) && restoredItems.length > 0
            ? restoredItems
            : storedItems;
        if (Array.isArray(itemsToRestore)) {
            itemsToRestore.forEach((savedItem) => {
                const product = availableProducts.get(Number(savedItem.product_id));
                const quantity = Number(savedItem.quantity);
                if (product && Number.isInteger(quantity) && quantity > 0) {
                    cart.set(product.id, { ...product, quantity: Math.min(quantity, product.stock) });
                }
            });
        }
        renderCart();
    </script>
</body>
</html>
