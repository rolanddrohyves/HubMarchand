<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie · {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @include('partials.module-navbar')
    <main class="mx-auto max-w-4xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Messagerie</h1>
            <p class="mt-2 text-sm text-slate-600">Échangez avec le super administrateur grâce à la bulle en bas à droite. Les rappels d’échéance apparaissent dans cette conversation.</p>
            <a href="{{ route('subscription.index') }}" class="mt-3 inline-flex text-sm font-semibold text-cyan-800 hover:text-cyan-950">Retour aux forfaits et à l’abonnement</a>
        </header>
    </main>
</body>
</html>
