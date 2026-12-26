<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caisse - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@include('partials.module-navbar')
<main class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('accueil') }}" class="text-sm font-medium text-cyan-700 hover:text-cyan-800">Retour à l’accueil</a>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Caisse</h1>
            <p class="mt-1 text-slate-600">{{ $store->name }} · sélectionnez une vente ou un troc, puis suivez clairement le solde à régler.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @include('partials.export-actions', ['resource' => 'orders'])
        </div>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-semibold">La commande n’a pas été enregistrée. Vérifiez les informations ci-dessous.</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('pos.orders.store') }}" id="pos-form" enctype="multipart/form-data">
        @csrf
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_26rem]">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p id="catalogue-eyebrow" class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Produits disponibles</p>
                        <h2 id="catalogue-title" class="mt-1 text-xl font-bold text-slate-950">Ajouter des articles</h2>
                        <p class="mt-1 text-sm text-slate-500">Touchez un produit pour l’ajouter au panier.</p>
                    </div>
                    <span id="catalogue-count" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $products->where('is_trade_item', false)->count() }} article(s)</span>
                </div>

                <label class="relative mt-5 block">
                    <span class="sr-only">Rechercher un produit</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
                    <input type="search" id="product-search" placeholder="Rechercher par nom ou référence…" class="w-full rounded-xl border border-slate-300 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100">
                </label>

                <p id="catalogue-help" class="mt-3 text-xs text-slate-500">Les articles en rupture de stock ne peuvent pas être ajoutés.</p>
                <div id="product-catalog" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4">
                    @forelse ($products as $product)
                        @php($availableStock = $product->availableStock())
                        <button type="button" aria-label="Ajouter {{ $product->name }} au panier" data-product-card data-product-id="{{ $product->id }}" data-stock="{{ $availableStock }}" data-trade-item="{{ $product->is_trade_item ? 'true' : 'false' }}" data-search="{{ mb_strtolower($product->name.' '.$product->sku.' '.$product->barcode) }}" @disabled($availableStock < 1) class="group relative flex min-h-56 min-w-0 flex-col items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 text-center transition hover:border-cyan-300 hover:bg-cyan-50/40 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-cyan-100 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60">
                            <span class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100">
                                @if ($product->image_path)
                                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="" class="h-full w-full object-cover">
                                @else
                                    <svg class="h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></svg>
                                @endif
                            </span>
                            <span class="w-full min-w-0">
                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $product->name }}</span>
                                <span class="mt-1 block truncate text-xs text-slate-500">{{ $product->sku }}</span>
                            </span>
                            <span class="inline-flex rounded-full {{ $product->is_trade_item ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} px-2 py-0.5 text-[11px] font-semibold">{{ $product->is_trade_item ? 'Article de troc' : 'Vente simple' }}</span>
                            <span class="mt-auto flex w-full items-center justify-between gap-2 border-t border-slate-100 pt-2">
                                <span class="truncate text-xs {{ $availableStock > 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $availableStock > 0 ? $availableStock.' en stock' : 'Rupture' }}</span>
                                <span class="shrink-0 text-sm font-bold text-slate-900">{{ number_format($product->unit_price, 0, ',', ' ') }} F</span>
                            </span>
                            <span class="absolute right-2 top-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 transition group-hover:bg-cyan-100" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg>
                            </span>
                        </button>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500 sm:col-span-2 2xl:col-span-3">Aucun produit actif dans le catalogue.</div>
                    @endforelse
                </div>
                <p id="empty-search-results" class="mt-4 hidden rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">Aucun article ne correspond à cette recherche.</p>
            </section>

            <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 xl:sticky xl:top-4 xl:max-h-[calc(100vh-2rem)] xl:overflow-y-auto">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p id="transaction-cart-label" class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Vente en cours</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Panier <span id="cart-count" class="text-sm font-medium text-slate-500">(0)</span></h2>
                    </div>
                    <button type="button" id="add-empty-line" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ajouter un produit manuellement</button>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <fieldset class="grid gap-1.5 text-xs font-semibold text-slate-600 sm:col-span-2 xl:col-span-1">
                        <legend class="mb-1">Type de transaction</legend>
                        <input type="hidden" name="transaction_type" id="transaction-type" value="{{ old('transaction_type', 'sale') }}">
                        <div class="grid grid-cols-2 gap-2" role="group" aria-label="Type de transaction">
                            <button type="button" data-transaction-type="sale" aria-pressed="{{ old('transaction_type', 'sale') === 'sale' ? 'true' : 'false' }}" class="transaction-type-button rounded-xl border px-3 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-cyan-100">
                                Vente simple <span class="ml-1 text-xs font-medium opacity-80">({{ $products->where('is_trade_item', false)->count() }})</span>
                            </button>
                            <button type="button" data-transaction-type="trade" aria-pressed="{{ old('transaction_type') === 'trade' ? 'true' : 'false' }}" class="transaction-type-button rounded-xl border px-3 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-amber-100">
                                Troc <span class="ml-1 text-xs font-medium opacity-80">({{ $products->where('is_trade_item', true)->count() }})</span>
                            </button>
                        </div>
                    </fieldset>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Canal de la vente ou du troc
                        <select name="source" id="order-source" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            <option value="pos" @selected(old('source', 'pos') === 'pos')>Vente en magasin</option>
                            <option value="ecommerce" @selected(old('source') === 'ecommerce')>Commande en ligne</option>
                            <option value="social" @selected(old('source') === 'social')>Réseaux sociaux</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Client
                        <select name="customer_id" id="customer-id" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            <option value="">Client de passage</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}{{ $customer->credit_balance ? ' · Avoir '.number_format($customer->credit_balance, 0, ',', ' ').' F' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600 sm:col-span-2 xl:col-span-1">Nom du client (facultatif)
                        <input name="customer_name" value="{{ old('customer_name') }}" placeholder="Client de passage" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal">
                    </label>
                    <fieldset id="trade-in-fields" @if (old('transaction_type') !== 'trade') hidden @endif class="grid gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:col-span-2 xl:col-span-1">
                        <legend class="px-1 text-xs font-bold text-amber-900">Article apporté par le client · paiement en nature</legend>
                        <label class="grid gap-1.5 text-xs font-semibold text-amber-950">Nom de l’article reçu
                            <input name="trade_in_name" id="trade-in-name" value="{{ old('trade_in_name') }}" maxlength="255" @disabled(old('transaction_type') !== 'trade') class="rounded-lg border border-amber-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-amber-950">Code-barres de l’article reçu (facultatif)
                            <input name="trade_in_barcode" id="trade-in-barcode" value="{{ old('trade_in_barcode') }}" maxlength="100" @disabled(old('transaction_type') !== 'trade') class="rounded-lg border border-amber-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-amber-950">Valeur estimée par le marchand (F CFA)
                            <input name="trade_in_value" id="trade-in-value" type="number" min="1" step="1" value="{{ old('trade_in_value') }}" @disabled(old('transaction_type') !== 'trade') class="rounded-lg border border-amber-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-amber-950">Photo de l’article reçu (facultatif)
                            <input name="trade_in_image" id="trade-in-image" type="file" accept=".jpg,.jpeg,.png,.webp" @disabled(old('transaction_type') !== 'trade') class="rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm font-normal file:mr-2 file:rounded-md file:border-0 file:bg-amber-100 file:px-2 file:py-1 file:text-xs file:font-semibold">
                        </label>
                        <p id="trade-in-error" class="hidden text-xs font-semibold text-red-700" role="alert">La valeur estimée ne peut pas dépasser le montant des articles.</p>
                        <p class="text-xs text-amber-900">La valeur estimée de l’article reçu est imputée au paiement et l’article entre en stock. Seul le solde est à régler avec le mode de paiement choisi ci-dessous.</p>
                    </fieldset>
                </div>

                <div class="mt-5 flex items-center justify-between border-b border-slate-100 pb-2">
                    <h3 class="text-sm font-bold text-slate-800">Articles</h3>
                    <span class="text-xs text-slate-500">Prix modifiable par article</span>
                </div>
                <div id="cart" class="mt-3 grid gap-3">
                    <p id="empty-cart" class="rounded-xl border border-dashed border-slate-300 px-4 py-7 text-center text-sm text-slate-500">Le panier est vide. Sélectionnez un produit pour commencer.</p>
                </div>
                <p id="cart-type-warning" class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                    Le panier contient un article d’un autre type de transaction.
                    <button type="button" id="remove-incompatible-lines" class="ml-1 font-semibold underline underline-offset-2">Retirer les articles incompatibles</button>
                </p>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600"><span id="payment-method-label">{{ old('transaction_type') === 'trade' ? 'Mode de règlement du solde' : 'Mode de paiement' }}</span>
                        <select name="payment_method" id="payment-method" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            @foreach (['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'] as $method => $label)
                                @if (in_array($method, $store->payment_methods ?: ['cash', 'mobile_money', 'card'], true))
                                    <option value="{{ $method }}" @selected(old('payment_method', 'cash') === $method)>{{ $label }}</option>
                                @endif
                            @endforeach
                            <option value="credit" @selected(old('payment_method') === 'credit')>Vente à crédit</option>
                            <option value="store_credit" @selected(old('payment_method') === 'store_credit')>Avoir client</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">État du paiement
                        <select name="payment_status" id="payment-status" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            <option value="paid" @selected(old('payment_status', 'paid') === 'paid')>Encaissé</option>
                            <option value="pending" @selected(old('payment_status') === 'pending')>En attente</option>
                        </select>
                    </label>
                    <label class="{{ old('payment_method') === 'credit' ? 'grid' : 'hidden' }} gap-1.5 text-xs font-semibold text-slate-600 sm:col-span-2 xl:col-span-1" id="due-at-field">Échéance du crédit
                        <input name="due_at" id="due-at" type="date" value="{{ old('due_at') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal">
                    </label>
                </div>

                <details class="mt-4 rounded-xl border border-slate-200">
                    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-700">Informations de livraison (facultatif)</summary>
                    <div class="grid gap-3 border-t border-slate-100 p-4">
                        <input name="delivery_zone" value="{{ old('delivery_zone') }}" placeholder="Zone de livraison" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <input name="delivery_person" value="{{ old('delivery_person') }}" placeholder="Livreur" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <textarea name="delivery_address" rows="2" placeholder="Adresse de livraison" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ old('delivery_address') }}</textarea>
                    </div>
                </details>

                <div class="mt-4 border-t border-slate-200 bg-white pt-4 xl:sticky xl:bottom-0 xl:z-10 xl:-mx-6 xl:mt-auto xl:px-6 xl:pb-1">
                    <dl class="grid gap-2 text-sm">
                        <div class="flex justify-between gap-4 text-slate-600"><dt>Montant des articles</dt><dd id="gross-subtotal" class="font-medium">0 F CFA</dd></div>
                        <div class="flex justify-between gap-4 text-slate-600"><dt>Réductions articles</dt><dd id="item-discounts" class="font-medium">− 0 F CFA</dd></div>
                        <div class="flex justify-between gap-4 text-slate-600"><dt>Sous-total</dt><dd id="net-subtotal" class="font-medium">0 F CFA</dd></div>
                        <div id="trade-in-total-row" class="hidden flex justify-between gap-4 text-amber-800"><dt>Valeur reçue en troc</dt><dd id="trade-in-value-display" class="font-medium">− 0 F CFA</dd></div>
                        <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base font-bold text-slate-950"><dt id="amount-due-label">Total à payer</dt><dd id="amount-due" aria-live="polite">0 F CFA</dd></div>
                    </dl>
                    <button id="submit-sale" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-700 px-4 py-4 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-200 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        Encaisser la vente
                    </button>
                </div>
            </section>
        </div>
    </form>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Historique</p><h2 class="mt-1 text-xl font-bold text-slate-950">Commandes récentes</h2></div>
            <span class="text-sm text-slate-500">{{ $orders->total() }} commande(s)</span>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <a href="{{ route('pos.orders.show', $order) }}" class="grid gap-3 rounded-lg px-3 py-4 transition hover:bg-cyan-50/30 focus:outline-none focus:ring-2 focus:ring-cyan-200 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center">
                    <div class="min-w-0">
                        <p class="truncate font-bold text-slate-900">{{ $order->reference }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $order->customer_name ?: 'Client de passage' }} · {{ $order->ordered_at->format('d/m/Y H:i') }} · {{ $order->items->sum('quantity') }} article(s) · {{ ['pos' => 'Caisse', 'ecommerce' => 'Boutique en ligne', 'social' => 'Réseaux sociaux'][$order->source] }}</p>
                    </div>
                    <span class="w-fit rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->fulfillment_status === 'delivered' ? 'bg-green-100 text-green-700' : ($order->fulfillment_status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">{{ ['pending' => 'À préparer', 'preparing' => 'En préparation', 'ready' => 'Prête', 'picked_up' => 'Ramassée', 'in_transit' => 'En cours de livraison', 'delivered' => 'Livrée', 'failed' => 'Échec de livraison', 'returned' => 'Retournée'][$order->fulfillment_status] ?? ucfirst(str_replace('_', ' ', $order->fulfillment_status)) }}</span>                    <strong class="text-sm text-slate-900 sm:text-right">{{ number_format($order->total_amount, 0, ',', ' ') }} F CFA</strong>
                </a>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-500">Aucune commande enregistrée.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $orders->links() }}</div>
    </section>
</main>

<template id="line-template">
    <article class="cart-line rounded-xl border border-slate-200 bg-white p-3">
        <div class="flex items-start gap-2">
            <label class="min-w-0 flex-1">
                <span class="sr-only">Produit</span>
                <select name="items[__INDEX__][product_id]" required class="product-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Choisir un article</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-stock="{{ $product->availableStock() }}" data-price="{{ $product->unit_price }}" data-trade-item="{{ $product->is_trade_item ? 'true' : 'false' }}" @disabled($product->availableStock() < 1)>{{ $product->name }} · {{ $product->availableStock() }} en stock · {{ number_format($product->unit_price, 0, ',', ' ') }} F</option>
                    @endforeach
                </select>
            </label>
            <button type="button" class="remove-line inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-red-200 text-red-600 transition hover:bg-red-50" aria-label="Retirer cet article">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <label class="grid gap-1 text-[11px] font-semibold text-slate-500">Quantité
                <input name="items[__INDEX__][quantity]" type="number" min="1" value="1" required class="line-quantity rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-900">
            </label>
            <label class="grid gap-1 text-[11px] font-semibold text-slate-500">Prix négocié / unité
                <input name="items[__INDEX__][unit_price]" type="number" min="0" step="1" value="0" required class="unit-price rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-900">
            </label>
            <label class="grid gap-1 text-[11px] font-semibold text-slate-500">Réduction article
                <select name="items[__INDEX__][discount_type]" class="line-discount-type rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs font-semibold text-slate-800">
                    <option value="none">Aucune</option>
                    <option value="fixed">Montant fixe / unité</option>
                    <option value="percentage">Pourcentage</option>
                </select>
            </label>
            <label class="grid gap-1 text-[11px] font-semibold text-slate-500">Valeur de la réduction
                <input name="items[__INDEX__][discount_value]" type="number" min="0" step="1" value="0" disabled class="line-discount-value rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-900 disabled:bg-slate-100 disabled:text-slate-400">
            </label>
        </div>
        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2 text-xs">
            <span class="text-slate-500">Réduction : <strong class="line-discount-total font-semibold text-slate-700">0 F</strong></span>
            <span class="font-semibold text-slate-700">Ligne : <strong class="line-total text-sm text-slate-950">0 F CFA</strong></span>
        </div>
    </article>
</template>

<script>
    const form = document.getElementById('pos-form');
    const cart = document.getElementById('cart');
    const lineTemplate = document.getElementById('line-template');
    const productSearch = document.getElementById('product-search');
    const productCards = [...document.querySelectorAll('[data-product-card]')];
    const transactionTypeButtons = [...document.querySelectorAll('[data-transaction-type]')];
    const emptyCart = document.getElementById('empty-cart');
    const transactionType = document.getElementById('transaction-type');
    const tradeInFields = document.getElementById('trade-in-fields');
    const tradeInName = document.getElementById('trade-in-name');
    const tradeInBarcode = document.getElementById('trade-in-barcode');
    const tradeInValue = document.getElementById('trade-in-value');
    const tradeInImage = document.getElementById('trade-in-image');
    const paymentMethod = document.getElementById('payment-method');
    const paymentStatus = document.getElementById('payment-status');
    const dueAtField = document.getElementById('due-at-field');
    const dueAt = document.getElementById('due-at');
    const money = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
    const previousItems = @js(old('items', []));
    let lineIndex = 0;

    const formatMoney = (amount) => `${money.format(Math.max(0, Math.round(amount)))} F CFA`;
    const isTradeOrder = () => transactionType.value === 'trade';
    const calculateDiscount = (amount, type, value) => {
        if (type === 'fixed') {
            return Math.max(0, Math.round(value));
        }
        if (type === 'percentage') {
            return Math.max(0, Math.round(amount * value / 100));
        }
        return 0;
    };

    const updateLine = (line) => {
        const unitPrice = Number(line.querySelector('.unit-price').value) || 0;
        const quantity = Number(line.querySelector('.line-quantity').value) || 0;
        const discountType = line.querySelector('.line-discount-type').value;
        const discountInput = line.querySelector('.line-discount-value');
        const discountValue = Number(discountInput.value) || 0;
        const discountAmount = calculateDiscount(unitPrice, discountType, discountValue);
        const total = Math.max(0, unitPrice - discountAmount) * quantity;
        const enabled = discountType !== 'none';

        discountInput.disabled = !enabled;
        discountInput.required = enabled;
        discountInput.step = discountType === 'percentage' ? '0.01' : '1';
        discountInput.max = discountType === 'percentage' ? '100' : String(unitPrice);
        line.querySelector('.line-discount-total').textContent = `${formatMoney(discountAmount * quantity)}`;
        line.querySelector('.line-total').textContent = formatMoney(total);
        line.dataset.lineSubtotal = String(total);
        line.dataset.grossSubtotal = String(unitPrice * quantity);
        line.dataset.lineDiscount = String(discountAmount * quantity);
    };

    const updateTotals = () => {
        const lines = [...cart.querySelectorAll('.cart-line')];
        const grossSubtotal = lines.reduce((sum, line) => sum + Number(line.dataset.grossSubtotal || 0), 0);
        const itemDiscounts = lines.reduce((sum, line) => sum + Number(line.dataset.lineDiscount || 0), 0);
        const subtotal = lines.reduce((sum, line) => sum + Number(line.dataset.lineSubtotal || 0), 0);
        const tradeValue = isTradeOrder() ? Number(tradeInValue.value) || 0 : 0;
        const hasIncompatibleLine = lines.some((line) => {
            const option = line.querySelector('.product-select').selectedOptions[0];
            return option?.value && option.dataset.tradeItem !== String(isTradeOrder());
        });
        const hasInvalidTradeValue = isTradeOrder() && tradeValue > subtotal;
        document.getElementById('gross-subtotal').textContent = formatMoney(grossSubtotal);
        document.getElementById('item-discounts').textContent = `− ${formatMoney(itemDiscounts)}`;
        document.getElementById('net-subtotal').textContent = formatMoney(subtotal);
        document.getElementById('trade-in-total-row').classList.toggle('hidden', !isTradeOrder());
        document.getElementById('trade-in-value-display').textContent = `− ${formatMoney(tradeValue)}`;
        document.getElementById('amount-due-label').textContent = isTradeOrder() ? 'Reste à payer' : 'Total à payer';
        document.getElementById('amount-due').textContent = formatMoney(Math.max(0, subtotal - tradeValue));
        document.getElementById('trade-in-error').classList.toggle('hidden', !hasInvalidTradeValue);
        document.getElementById('submit-sale').textContent = isTradeOrder() ? 'Valider le troc' : 'Encaisser la vente';
        document.getElementById('submit-sale').disabled = lines.length === 0 || hasIncompatibleLine || hasInvalidTradeValue;
        document.getElementById('cart-type-warning').classList.toggle('hidden', !hasIncompatibleLine);
        document.getElementById('payment-method-label').textContent = isTradeOrder() ? 'Mode de règlement du solde' : 'Mode de paiement';
        tradeInValue.max = String(subtotal);
        document.getElementById('cart-count').textContent = `(${lines.reduce((count, line) => count + (Number(line.querySelector('.line-quantity').value) || 0), 0)})`;
        emptyCart.classList.toggle('hidden', lines.length > 0);
    };

    const updateCatalog = () => {
        const term = productSearch.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        productCards.forEach((card) => {
            card.hidden = card.dataset.tradeItem !== String(isTradeOrder()) || !card.dataset.search.includes(term);
            visibleCount += card.hidden ? 0 : 1;
        });
        document.getElementById('catalogue-eyebrow').textContent = isTradeOrder() ? 'Articles disponibles en troc' : 'Produits disponibles';
        document.getElementById('catalogue-title').textContent = isTradeOrder() ? 'Articles à céder' : 'Ajouter des articles';
        document.getElementById('catalogue-count').textContent = `${visibleCount} article(s)`;
        transactionTypeButtons.forEach((button) => {
            const isSelected = button.dataset.transactionType === transactionType.value;
            button.setAttribute('aria-pressed', String(isSelected));
            button.classList.toggle('bg-cyan-700', isSelected && !isTradeOrder());
            button.classList.toggle('border-cyan-700', isSelected && !isTradeOrder());
            button.classList.toggle('bg-amber-600', isSelected && isTradeOrder());
            button.classList.toggle('border-amber-600', isSelected && isTradeOrder());
            button.classList.toggle('text-white', isSelected);
            button.classList.toggle('border-slate-200', !isSelected);
            button.classList.toggle('text-slate-700', !isSelected);
            button.classList.toggle('hover:bg-slate-50', !isSelected);
            button.classList.toggle('hover:bg-cyan-800', isSelected && !isTradeOrder());
            button.classList.toggle('hover:bg-amber-700', isSelected && isTradeOrder());
        });
        document.getElementById('transaction-cart-label').textContent = isTradeOrder() ? 'Troc en cours' : 'Vente en cours';
        document.getElementById('empty-search-results').textContent = term
            ? 'Aucun article ne correspond à cette recherche et à ce type de commande.'
            : 'Aucun article n’est disponible pour ce type de commande.';
        document.getElementById('empty-search-results').classList.toggle('hidden', visibleCount > 0);
        [...document.querySelectorAll('.product-select option[data-trade-item]'), ...lineTemplate.content.querySelectorAll('option[data-trade-item]')].forEach((option) => {
            option.disabled = Number(option.dataset.stock) < 1 || option.dataset.tradeItem !== String(isTradeOrder());
        });
        tradeInFields.hidden = !isTradeOrder();
        [tradeInName, tradeInValue].forEach((input) => {
            input.required = isTradeOrder();
            input.disabled = !isTradeOrder();
        });
        [tradeInBarcode, tradeInImage].forEach((input) => {
            input.disabled = !isTradeOrder();
        });
        updateTotals();
    };

    const addLine = (productId = null, previousLine = null) => {
        if (productId) {
            const existingLine = [...cart.querySelectorAll('.cart-line')].find((line) => line.querySelector('.product-select').value === String(productId));
            if (existingLine && !previousLine) {
                const quantityInput = existingLine.querySelector('.line-quantity');
                quantityInput.value = String((Number(quantityInput.value) || 0) + 1);
                updateLine(existingLine);
                updateTotals();
                return existingLine;
            }
        }

        cart.insertAdjacentHTML('beforeend', lineTemplate.innerHTML.replaceAll('__INDEX__', lineIndex++));
        const line = cart.querySelector('.cart-line:last-child');
        const productSelect = line.querySelector('.product-select');
        const selectedProductId = previousLine?.product_id ?? productId;
        if (selectedProductId) {
            productSelect.value = String(selectedProductId);
        }
        const selectedOption = productSelect.selectedOptions[0];
        line.querySelector('.unit-price').value = previousLine?.unit_price ?? selectedOption?.dataset.price ?? 0;
        line.querySelector('.line-quantity').value = previousLine?.quantity ?? 1;
        line.querySelector('.line-discount-type').value = previousLine?.discount_type ?? 'none';
        line.querySelector('.line-discount-value').value = previousLine?.discount_value ?? 0;
        updateLine(line);
        updateTotals();

        return line;
    };

    productCards.forEach((card) => {
        card.addEventListener('click', () => addLine(card.dataset.productId));
    });
    productSearch.addEventListener('input', updateCatalog);
    transactionTypeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            transactionType.value = button.dataset.transactionType;
            updateCatalog();
        });
    });
    tradeInValue.addEventListener('input', updateTotals);
    document.getElementById('add-empty-line').addEventListener('click', () => addLine());
    paymentMethod.addEventListener('change', () => {
        const isCreditSale = paymentMethod.value === 'credit';
        const isStoreCredit = paymentMethod.value === 'store_credit';
        dueAtField.classList.toggle('hidden', !isCreditSale);
        dueAt.required = isCreditSale;
        document.getElementById('customer-id').required = isCreditSale || isStoreCredit;
        if (isCreditSale) {
            paymentStatus.value = 'pending';
        } else if (isStoreCredit) {
            paymentStatus.value = 'paid';
        }
    });
    cart.addEventListener('input', (event) => {
        const line = event.target.closest('.cart-line');
        if (line) {
            updateLine(line);
            updateTotals();
        }
    });
    cart.addEventListener('change', (event) => {
        const line = event.target.closest('.cart-line');
        if (!line) {
            return;
        }
        if (event.target.matches('.product-select')) {
            line.querySelector('.unit-price').value = event.target.selectedOptions[0]?.dataset.price ?? 0;
        }
        updateLine(line);
        updateTotals();
    });
    cart.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-line');
        if (removeButton) {
            removeButton.closest('.cart-line').remove();
            updateTotals();
        }
    });
    document.getElementById('remove-incompatible-lines').addEventListener('click', () => {
        cart.querySelectorAll('.cart-line').forEach((line) => {
            const option = line.querySelector('.product-select').selectedOptions[0];
            if (option?.value && option.dataset.tradeItem !== String(isTradeOrder())) {
                line.remove();
            }
        });
        updateTotals();
    });

    if (Array.isArray(previousItems) && previousItems.length > 0) {
        previousItems.forEach((line) => addLine(line.product_id, line));
    }
    updateCatalog();
    updateTotals();
    paymentMethod.dispatchEvent(new Event('change'));
</script>
</body>
</html>
