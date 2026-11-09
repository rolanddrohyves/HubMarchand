@extends('ecommerce.customer.layout')

@section('title', 'Créer un compte client')

@section('content')
    <section class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.16em]">Compte client</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Créer votre compte</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Inscrivez-vous auprès de {{ $store->name }} pour passer commande et retrouver vos achats.</p>

        <form method="POST" action="{{ route('ecommerce.customer.register.store', $store) }}" class="mt-7 grid gap-4">
            @csrf
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Nom complet
                <input name="name" value="{{ old('name') }}" required autocomplete="name" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Adresse e-mail
                <input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Téléphone
                <input name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="Ex. 07 00 00 00 00" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Adresse (facultative)
                <input name="address" value="{{ old('address') }}" autocomplete="street-address" placeholder="Commune, quartier, repère" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Mot de passe
                <input name="password" type="password" required autocomplete="new-password" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Confirmer le mot de passe
                <input name="password_confirmation" type="password" required autocomplete="new-password" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <button class="shop-primary-bg mt-2 rounded-xl px-4 py-3.5 text-sm font-bold text-white transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-slate-200">Créer mon compte</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Vous avez déjà un compte ?
            <a href="{{ route('ecommerce.customer.login', $store) }}" class="shop-primary-text font-bold hover:underline">Se connecter</a>
        </p>
    </section>
@endsection
