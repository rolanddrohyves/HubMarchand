<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des stocks - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')

    @php
        $sections = [
            'products' => 'Catalogue',
            'movements' => 'Mouvements',
            'suppliers' => 'Fournisseurs',
            'replenishment' => 'Réapprovisionnements',
        ];
    @endphp

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7">
            <a href="{{ route('accueil') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 transition hover:text-cyan-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h12"/></svg>
                Retour aux modules
            </a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Gestion des stocks</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Gérez votre catalogue, les mouvements, les fournisseurs et les réapprovisionnements depuis un espace organisé.</p>
                </div>
                @if ($section === 'products')
                    @include('partials.export-actions', ['resource' => 'products'])
                @endif
            </div>
        </header>

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <nav class="mb-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm" aria-label="Sections de gestion du stock">
            <div class="flex min-w-max gap-1">
                @foreach ($sections as $key => $label)
                    <a href="{{ route('inventory.index', ['section' => $key]) }}" @class([
                        'rounded-xl px-4 py-2.5 text-sm font-semibold transition',
                        'bg-cyan-700 text-white shadow-sm' => $section === $key,
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => $section !== $key,
                    ]) @if ($section === $key) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>

        @if ($section === 'products')
            @include('inventory.sections.products')
        @elseif ($section === 'movements')
            @include('inventory.sections.movements')
        @elseif ($section === 'suppliers')
            @include('inventory.sections.suppliers')
        @elseif ($section === 'replenishment')
            @include('inventory.sections.replenishment')
        @endif
    </main>
</body>
</html>
