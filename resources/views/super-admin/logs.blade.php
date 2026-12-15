<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal de sécurité · HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Sécurité et traçabilité</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Journal des actions critiques</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-600">Consultez les opérations sensibles effectuées sur la plateforme.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $logs->total() }} événement(s)</span>
        </header>

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Événements de sécurité">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[58rem] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-4">Date et heure</th>
                            <th scope="col" class="px-5 py-4">Action</th>
                            <th scope="col" class="px-5 py-4">Boutique</th>
                            <th scope="col" class="px-5 py-4">Opérateur</th>
                            <th scope="col" class="px-5 py-4">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i') }}</time>
                                </td>
                                <td class="max-w-md px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $log->description }}</p>
                                    <span class="mt-1 inline-flex rounded-md bg-cyan-50 px-2 py-1 font-mono text-[11px] font-medium text-cyan-800">{{ $log->action }}</span>
                                </td>
                                <td class="px-5 py-4 font-medium text-slate-700">{{ $log->store?->name ?? 'Plateforme' }}</td>
                                <td class="px-5 py-4 text-slate-700">{{ $log->actor?->name ?? 'Système' }}</td>
                                <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <p class="font-semibold text-slate-800">Aucune action enregistrée</p>
                                    <p class="mt-1 text-sm text-slate-500">Les événements de sécurité apparaîtront ici.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $logs->links() }}</div>
            @endif
        </section>
    </main>
</body>
</html>
