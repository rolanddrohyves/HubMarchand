<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $reportTitle) - {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7">
            <a href="{{ route('analytics.index', ['period' => $period === 'custom' ? 'month' : $period]) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cyan-700 hover:text-cyan-900">
                <span aria-hidden="true">←</span> Retour à la vue d’ensemble
            </a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-cyan-700">{{ $store->name }} <span class="px-1 text-slate-300">/</span> Rapport détaillé</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ $reportTitle }}</h1>
                    <p class="mt-2 max-w-3xl text-sm text-slate-500">{{ $reportDescription }}</p>
                </div>
                @yield('actions')
            </div>
        </header>

        @include('analytics.reports.partials.filters')

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
