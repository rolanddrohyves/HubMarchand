<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conversation · {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-4xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-cyan-700">Conversation marchand</p>
                <h1 class="mt-2 text-3xl font-bold">{{ $store->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $store->user?->name }} · {{ $store->user?->email }}</p>
            </div>
            <a href="{{ route('super-admin.messages') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Toutes les conversations</a>
        </header>
    </main>
</body>
</html>
