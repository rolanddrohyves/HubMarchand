@extends('ecommerce.customer.layout')

@section('title', 'Mon compte')

@section('content')
    @php
        $orderStatusLabels = [
            'pending' => 'En attente de paiement',
            'paid' => 'Payée',
            'cancelled' => 'Annulée',
        ];
        $fulfillmentStatusLabels = [
            'pending' => 'À préparer',
            'preparing' => 'En préparation',
            'ready' => 'Prête',
            'picked_up' => 'Ramassée',
            'in_transit' => 'En cours de livraison',
            'delivered' => 'Livrée',
            'failed' => 'Échec de livraison',
            'returned' => 'Retournée',
        ];
        $currencyLabel = $store->currency === 'XOF' ? 'F CFA' : ($store->currency ?: 'F CFA');
    @endphp
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.16em]">Espace client</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">Bonjour {{ $customer->name }}</h1>
                    <p class="mt-2 text-sm text-slate-600">Retrouvez ici les commandes passées chez {{ $store->name }}.</p>
                </div>
                <form method="POST" action="{{ route('ecommerce.customer.logout', $store) }}">
                    @csrf
                    <button class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Déconnexion</button>
                </form>
            </div>

            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-bold">Mes commandes</h2>
                </div>
                @forelse ($orders as $order)
                    <article class="border-b border-slate-100 p-5 last:border-b-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold">{{ $order->reference }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $order->ordered_at?->format('d/m/Y à H:i') ?? 'Date indisponible' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-extrabold">{{ number_format($order->total_amount, 0, ',', ' ') }} {{ $currencyLabel }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">{{ $orderStatusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $fulfillmentStatusLabels[$order->fulfillment_status] ?? ucfirst(str_replace('_', ' ', $order->fulfillment_status)) }}</p>
                            </div>
                        </div>
                        <ul class="mt-3 grid gap-1 text-sm text-slate-600">
                            @foreach ($order->items as $item)
                                <li>{{ $item->quantity }} × {{ $item->product?->name ?? 'Produit indisponible' }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-3 text-xs text-slate-500">Livraison : {{ $order->delivery_address }}</p>
                    </article>
                @empty
                    <div class="px-5 py-12 text-center">
                        <p class="font-semibold text-slate-800">Vous n’avez pas encore de commande.</p>
                        <p class="mt-1 text-sm text-slate-500">Parcourez la boutique pour découvrir les produits.</p>
                        <a href="{{ route('ecommerce.shop', $store) }}" class="shop-primary-bg mt-5 inline-flex rounded-xl px-4 py-2.5 text-sm font-bold text-white">Voir les produits</a>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">{{ $orders->links() }}</div>
        </section>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Mes coordonnées</h2>
            <dl class="mt-4 grid gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">E-mail</dt>
                    <dd class="mt-1 break-all font-medium">{{ $customer->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Téléphone</dt>
                    <dd class="mt-1 font-medium">{{ $customer->phone }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Adresse enregistrée</dt>
                    <dd class="mt-1 font-medium">{{ $customer->address ?: 'À renseigner lors de la commande' }}</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
