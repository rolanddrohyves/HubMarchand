<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche · {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-system-brand data-brand-primary="{{ $systemSettings->primary_color }}" data-brand-secondary="{{ $systemSettings->secondary_color }}" data-brand-accent="{{ $systemSettings->accent_color }}">
    @include('partials.module-navbar')

    <main class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">{{ $store->name }}</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Résultats de recherche</h1>
            <p class="mt-2 text-sm text-slate-600">
                Résultats pour <span class="font-semibold text-slate-900">« {{ $query }} »</span>
                <span class="mt-1 block text-xs text-slate-500">Jusqu’à 5 résultats par catégorie accessible.</span>
            </p>
        </header>

        @if ($resultSections === [])
            <section class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-100 text-lg font-bold text-cyan-800" aria-hidden="true">?</span>
                @if ($searchableCategories === [])
                    <h2 class="mt-4 text-lg font-bold text-slate-900">Recherche indisponible</h2>
                    <p class="mt-1 text-sm text-slate-600">Aucune catégorie de recherche n’est accessible avec votre rôle.</p>
                @else
                    <h2 class="mt-4 text-lg font-bold text-slate-900">Aucun résultat trouvé</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Essayez un autre terme dans {{ implode(', ', $searchableCategories) }}.
                    </p>
                @endif
            </section>
        @else
            <div class="grid gap-5">
                @foreach ($resultSections as $section)
                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span @class([
                                    'flex h-9 w-9 items-center justify-center rounded-xl text-sm font-bold',
                                    'bg-cyan-100 text-cyan-800' => $section['key'] === 'products',
                                    'bg-violet-100 text-violet-800' => $section['key'] === 'customers',
                                    'bg-emerald-100 text-emerald-800' => $section['key'] === 'sales',
                                    'bg-amber-100 text-amber-800' => $section['key'] === 'billing',
                                ]) aria-hidden="true">{{ match ($section['key']) { 'products' => 'P', 'customers' => 'C', 'sales' => 'V', default => 'F' } }}</span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">{{ $section['label'] }}</h2>
                                    <p class="text-xs text-slate-500">{{ $section['items']->count() }} résultat(s) affiché(s)</p>
                                </div>
                            </div>
                        </header>
                        <div class="divide-y divide-slate-100">
                            @foreach ($section['items'] as $item)
                                <a href="{{ $item['url'] }}" class="group flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold text-slate-800 group-hover:text-cyan-800">{{ $item['title'] }}</span>
                                        @if ($item['subtitle'] !== '')
                                            <span class="mt-1 block truncate text-xs text-slate-500">{{ $item['subtitle'] }}</span>
                                        @endif
                                    </span>
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-cyan-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h16M13 5l7 7-7 7"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>
