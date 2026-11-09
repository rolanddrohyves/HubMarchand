@extends('ecommerce.customer.layout')

@section('title', 'Connexion client')

@section('content')
    <section class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="shop-primary-text text-xs font-bold uppercase tracking-[0.16em]">Espace client</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Connectez-vous</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Connectez-vous à votre compte chez {{ $store->name }} pour commander et consulter vos achats.</p>

        <form method="POST" action="{{ route('ecommerce.customer.login.store', $store) }}" class="mt-7 grid gap-4">
            @csrf
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Adresse e-mail
                <input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                Mot de passe
                <input name="password" type="password" required autocomplete="current-password" class="rounded-xl border border-slate-300 px-3 py-3 text-sm font-normal text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-4 focus:ring-slate-100">
            </label>
            <button class="shop-primary-bg mt-2 rounded-xl px-4 py-3.5 text-sm font-bold text-white transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-slate-200">Se connecter</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Pas encore de compte ?
            <a href="{{ route('ecommerce.customer.register', $store) }}" class="shop-primary-text font-bold hover:underline">Créer un compte client</a>
        </p>
    </section>
@endsection
