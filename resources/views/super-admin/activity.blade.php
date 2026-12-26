<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activité des boutiques · HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Suivi par boutique</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Activité des boutiques</h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-600">Consultez les connexions et les opérations de l’équipe, puis téléchargez un rapport PDF pour une seule boutique.</p>
        </header>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('super-admin.activity') }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-[minmax(16rem,1.5fr)_1fr_1fr_auto] lg:items-end">
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Boutique
                <select name="store_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal">
                    <option value="">Choisir une boutique</option>
                    @foreach ($stores as $availableStore)
                        <option value="{{ $availableStore->id }}" @selected((string) $store?->id === (string) $availableStore->id)>{{ $availableStore->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Du
                <input type="date" name="from" value="{{ $fromDate }}" required class="rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Au
                <input type="date" name="to" value="{{ $toDate }}" required class="rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
            </label>
            <button class="rounded-xl bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Afficher le rapport</button>
        </form>

        @if ($store !== null)
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Rapport individuel</p>
                    <h2 class="mt-1 text-2xl font-bold text-slate-950">{{ $store->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">Période : {{ \Carbon\CarbonImmutable::parse($fromDate)->format('d/m/Y') }} – {{ \Carbon\CarbonImmutable::parse($toDate)->format('d/m/Y') }} (heure locale de la boutique)</p>
                </div>
                <a href="{{ route('super-admin.activity.pdf', ['store' => $store->id, 'from' => $fromDate, 'to' => $toDate]) }}" class="rounded-xl bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cyan-800">Télécharger le PDF de cette boutique</a>
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="sessions-title">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 id="sessions-title" class="text-lg font-bold text-slate-900">Sessions de l’équipe</h3>
                    <p class="mt-1 text-sm text-slate-500">Les heures sont affichées dans le fuseau de la boutique. Une fin estimée correspond à la durée d’inactivité configurée, pas à une déconnexion confirmée.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[68rem] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Utilisateur</th>
                                <th class="px-5 py-3">Rôle</th>
                                <th class="px-5 py-3">Début de session</th>
                                <th class="px-5 py-3">Dernière activité</th>
                                <th class="px-5 py-3">Fin de session</th>
                                <th class="px-5 py-3">Adresse IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($sessions as $session)
                                @php($sessionEndAt = $session->reportEndAt())
                                <tr>
                                    <td class="px-5 py-3"><span class="block font-semibold text-slate-900">{{ $session->user_name }}</span><span class="text-xs text-slate-500">{{ $session->user_email }}</span></td>
                                    <td class="px-5 py-3 text-slate-700">{{ $session->user_role ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {{ $session->started_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}
                                        @if ($session->start_type === 'observed')
                                            <span class="block text-xs text-amber-700">Session déjà ouverte au début du suivi</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $session->last_activity_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="block text-slate-700">{{ $sessionEndAt?->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}</span>
                                        <span @class([
                                            'text-xs',
                                            'text-emerald-700' => $session->reportEndStatus() === 'Déconnexion explicite',
                                            'text-amber-700' => $session->reportEndStatus() === 'Expiration estimée',
                                            'text-cyan-700' => $session->reportEndStatus() === 'Session active',
                                        ])>{{ $session->reportEndStatus() }}</span>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $session->ip_address ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Aucune session pour cette boutique sur la période.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($sessions->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">{{ $sessions->links() }}</div>
                @endif
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="activity-title">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 id="activity-title" class="text-lg font-bold text-slate-900">Opérations effectuées</h3>
                    <p class="mt-1 text-sm text-slate-500">Les consultations simples de pages ne sont pas journalisées.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[62rem] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Date et heure</th>
                                <th class="px-5 py-3">Utilisateur</th>
                                <th class="px-5 py-3">Rôle</th>
                                <th class="px-5 py-3">Action</th>
                                <th class="px-5 py-3">Adresse IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($activityLogs as $activity)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $activity->occurred_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-5 py-3"><span class="block font-semibold text-slate-900">{{ $activity->user_name }}</span><span class="text-xs text-slate-500">{{ $activity->user_email }}</span></td>
                                    <td class="px-5 py-3 text-slate-700">{{ $activity->user_role ?: '—' }}</td>
                                    <td class="px-5 py-3"><span class="font-semibold text-slate-900">{{ $activity->description }}</span><span class="mt-1 block font-mono text-[11px] text-slate-500">{{ $activity->action }}</span></td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $activity->ip_address ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Aucune opération enregistrée pour cette boutique sur la période.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($activityLogs->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">{{ $activityLogs->links() }}</div>
                @endif
            </section>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                <h2 class="font-bold text-slate-900">Choisissez une boutique</h2>
                <p class="mt-1 text-sm text-slate-500">Chaque consultation et chaque PDF concernent une seule boutique.</p>
            </div>
        @endif
    </main>
</body>
</html>
