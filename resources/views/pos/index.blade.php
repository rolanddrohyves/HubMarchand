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
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('accueil') }}" class="text-sm font-medium text-cyan-700 hover:text-cyan-800">Retour aux modules</a>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Point de vente</h1>
            <p class="mt-1 text-slate-600">{{ $store->name }} · sélection, négociation et encaissement.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pos.closings.show') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-cyan-200 hover:text-cyan-800">Clôture de caisse</a>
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

    <form method="POST" action="{{ route('pos.orders.store') }}" id="pos-form">
        @csrf
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_26rem]">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Catalogue</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Ajouter des articles</h2>
                        <p class="mt-1 text-sm text-slate-500">Touchez un produit pour l’ajouter au panier.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $products->count() }} produit(s)</span>
                </div>

                <label class="relative mt-5 block">
                    <span class="sr-only">Rechercher un produit</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
                    <input type="search" id="product-search" placeholder="Rechercher par nom ou référence…" class="w-full rounded-xl border border-slate-300 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100">
                </label>

                <p id="catalogue-help" class="mt-3 text-xs text-slate-500">Les articles en rupture de stock ne peuvent pas être ajoutés.</p>
                <div id="product-catalog" class="mt-4 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                    @forelse ($products as $product)
                        @php($availableStock = $product->availableStock())
                        <button type="button" data-product-card data-product-id="{{ $product->id }}" data-stock="{{ $availableStock }}" data-search="{{ mb_strtolower($product->name.' '.$product->sku) }}" @disabled($availableStock < 1) class="group grid min-h-32 gap-2 rounded-xl border border-slate-200 bg-white p-4 text-left transition hover:border-cyan-300 hover:bg-cyan-50/40 focus:outline-none focus:ring-4 focus:ring-cyan-100 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60">
                            <span class="flex w-full items-start justify-between gap-3">
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-slate-900">{{ $product->name }}</span>
                                    <span class="mt-1 block truncate text-xs text-slate-500">{{ $product->sku }}</span>
                                </span>
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 transition group-hover:bg-cyan-100">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg>
                                </span>
                            </span>
                            <span class="flex items-end justify-between gap-2">
                                <span class="text-xs {{ $availableStock > 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $availableStock > 0 ? $availableStock.' en stock' : 'Rupture de stock' }}</span>
                                <span class="text-sm font-bold text-slate-900">{{ number_format($product->unit_price, 0, ',', ' ') }} F</span>
                            </span>
                        </button>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500 sm:col-span-2 2xl:col-span-3">Aucun produit actif dans le catalogue.</div>
                    @endforelse
                </div>
                <p id="empty-search-results" class="mt-4 hidden rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">Aucun produit ne correspond à cette recherche.</p>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 xl:sticky xl:top-24">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Vente en cours</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-950">Panier <span id="cart-count" class="text-sm font-medium text-slate-500">(0)</span></h2>
                    </div>
                    <button type="button" id="add-empty-line" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Saisie manuelle</button>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Origine de la vente
                        <select name="source" id="order-source" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            <option value="pos" @selected(old('source', 'pos') === 'pos')>Vente en magasin</option>
                            <option value="ecommerce" @selected(old('source') === 'ecommerce')>Commande en ligne</option>
                            <option value="social" @selected(old('source') === 'social')>Réseaux sociaux</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Client
                        <select name="customer_id" id="customer-id" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                            <option value="">Client comptoir</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}{{ $customer->credit_balance ? ' · Avoir '.number_format($customer->credit_balance, 0, ',', ' ').' F' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600 sm:col-span-2 xl:col-span-1">Nom du client (facultatif)
                        <input name="customer_name" value="{{ old('customer_name') }}" placeholder="Client comptoir" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-normal">
                    </label>
                </div>

                <div class="mt-5 flex items-center justify-between border-b border-slate-100 pb-2">
                    <h3 class="text-sm font-bold text-slate-800">Articles</h3>
                    <span class="text-xs text-slate-500">Prix modifiable par article</span>
                </div>
                <div id="cart" class="mt-3 grid gap-3">
                    <p id="empty-cart" class="rounded-xl border border-dashed border-slate-300 px-4 py-7 text-center text-sm text-slate-500">Le panier est vide. Sélectionnez un produit pour commencer.</p>
                </div>

                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <label for="discount-type" class="text-sm font-semibold text-slate-800">Réduction sur le panier</label>
                        <select id="discount-type" name="discount_type" class="max-w-40 rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold">
                            <option value="none" @selected(old('discount_type', 'none') === 'none')>Aucune</option>
                            <option value="fixed" @selected(old('discount_type') === 'fixed')>Montant fixe</option>
                            <option value="percentage" @selected(old('discount_type') === 'percentage')>Pourcentage</option>
                        </select>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <input name="discount_value" id="discount-value" type="number" min="0" step="1" value="{{ old('discount_value', 0) }}" disabled class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-right text-sm font-semibold disabled:bg-slate-100 disabled:text-slate-400">
                        <span id="discount-unit" class="w-14 shrink-0 text-xs font-semibold text-slate-500">F CFA</span>
                    </div>
                    <p id="discount-hint" class="mt-2 text-xs text-slate-500">Choisissez une réduction fixe ou en pourcentage.</p>
                </div>

                <dl class="mt-5 grid gap-2 text-sm">
                    <div class="flex justify-between gap-4 text-slate-600"><dt>Montant des articles</dt><dd id="gross-subtotal" class="font-medium">0 F CFA</dd></div>
                    <div class="flex justify-between gap-4 text-slate-600"><dt>Réductions articles</dt><dd id="item-discounts" class="font-medium">− 0 F CFA</dd></div>
                    <div class="flex justify-between gap-4 text-slate-600"><dt>Sous-total</dt><dd id="net-subtotal" class="font-medium">0 F CFA</dd></div>
                    <div class="flex justify-between gap-4 text-slate-600"><dt>Réduction panier</dt><dd id="order-discount" class="font-medium">− 0 F CFA</dd></div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base font-bold text-slate-950"><dt>Total à payer</dt><dd id="amount-due" aria-live="polite">0 F CFA</dd></div>
                </dl>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Mode de paiement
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

                <button id="submit-sale" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-700 px-4 py-4 text-sm font-bold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-200 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                    Encaisser la vente
                </button>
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
                        <p class="mt-1 text-xs text-slate-500">{{ $order->customer_name ?: 'Client comptoir' }} · {{ $order->ordered_at->format('d/m/Y H:i') }} · {{ $order->items->sum('quantity') }} article(s) · {{ ['pos' => 'Caisse', 'ecommerce' => 'E-commerce', 'social' => 'Réseaux sociaux'][$order->source] }}</p>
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
                        <option value="{{ $product->id }}" data-stock="{{ $product->availableStock() }}" data-price="{{ $product->unit_price }}" @disabled($product->availableStock() < 1)>{{ $product->name }} · {{ $product->availableStock() }} en stock · {{ number_format($product->unit_price, 0, ',', ' ') }} F</option>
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
    const emptyCart = document.getElementById('empty-cart');
    const orderDiscountType = document.getElementById('discount-type');
    const orderDiscountValue = document.getElementById('discount-value');
    const orderDiscountUnit = document.getElementById('discount-unit');
    const paymentMethod = document.getElementById('payment-method');
    const paymentStatus = document.getElementById('payment-status');
    const dueAtField = document.getElementById('due-at-field');
    const dueAt = document.getElementById('due-at');
    const money = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
    const previousItems = @js(old('items', []));
    let lineIndex = 0;

    const formatMoney = (amount) => `${money.format(Math.max(0, Math.round(amount)))} F CFA`;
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
        const discountType = orderDiscountType.value;
        const discountValue = Number(orderDiscountValue.value) || 0;
        const discountAmount = calculateDiscount(subtotal, discountType, discountValue);

        orderDiscountValue.disabled = discountType === 'none';
        orderDiscountValue.required = discountType !== 'none';
        orderDiscountValue.step = discountType === 'percentage' ? '0.01' : '1';
        orderDiscountValue.max = discountType === 'percentage' ? '100' : String(subtotal);
        orderDiscountUnit.textContent = discountType === 'percentage' ? '%' : 'F CFA';
        document.getElementById('gross-subtotal').textContent = formatMoney(grossSubtotal);
        document.getElementById('item-discounts').textContent = `− ${formatMoney(itemDiscounts)}`;
        document.getElementById('net-subtotal').textContent = formatMoney(subtotal);
        document.getElementById('order-discount').textContent = `− ${formatMoney(discountAmount)}`;
        document.getElementById('amount-due').textContent = formatMoney(subtotal - discountAmount);
        document.getElementById('cart-count').textContent = `(${lines.reduce((count, line) => count + (Number(line.querySelector('.line-quantity').value) || 0), 0)})`;
        emptyCart.classList.toggle('hidden', lines.length > 0);
        document.getElementById('submit-sale').disabled = lines.length === 0;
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
    productSearch.addEventListener('input', () => {
        const term = productSearch.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        productCards.forEach((card) => {
            card.hidden = !card.dataset.search.includes(term);
            visibleCount += card.hidden ? 0 : 1;
        });
        document.getElementById('empty-search-results').classList.toggle('hidden', visibleCount > 0);
    });
    document.getElementById('add-empty-line').addEventListener('click', () => addLine());
    orderDiscountType.addEventListener('change', updateTotals);
    orderDiscountValue.addEventListener('input', updateTotals);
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

    if (Array.isArray(previousItems) && previousItems.length > 0) {
        previousItems.forEach((line) => addLine(line.product_id, line));
    }
    updateTotals();
    paymentMethod.dispatchEvent(new Event('change'));
</script>
</body>
</html>
