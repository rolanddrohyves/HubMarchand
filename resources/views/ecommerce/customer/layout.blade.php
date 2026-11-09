<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · {{ $store->name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        :root { --shop-primary: {{ $store->primary_color ?: '#0891b2' }}; }
        .shop-primary-bg { background-color: var(--shop-primary); }
        .shop-primary-text { color: var(--shop-primary); }
        .shop-primary-border { border-color: var(--shop-primary); }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('ecommerce.shop', $store) }}" class="flex min-w-0 items-center gap-3">
                @if ($store->logo_path)
                    <img src="{{ asset('storage/'.$store->logo_path) }}" class="h-10 w-10 rounded-xl object-cover" alt="Logo de {{ $store->name }}">
                @else
                    <span class="shop-primary-bg flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg font-bold text-white">{{ mb_substr($store->name, 0, 1) }}</span>
                @endif
                <span class="truncate text-base font-bold">{{ $store->name }}</span>
            </a>
            <a href="{{ route('ecommerce.shop', $store) }}" class="shrink-0 text-sm font-semibold text-slate-600 transition hover:text-slate-950">Retour à la boutique</a>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="grid gap-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
