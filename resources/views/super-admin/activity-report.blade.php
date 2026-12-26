<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport d’activité - {{ $store->name }}</title>
    <style>
        @page { margin: 28px 24px; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        h1 { color: #0f172a; font-size: 20px; margin: 0 0 5px; }
        h2 { border-bottom: 1px solid #cbd5e1; color: #0f172a; font-size: 13px; margin: 22px 0 8px; padding-bottom: 5px; }
        p { color: #475569; margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 8px; width: 100%; }
        th { background: #e2e8f0; color: #334155; font-size: 8px; text-align: left; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; vertical-align: top; }
        .muted { color: #64748b; font-size: 8px; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <header>
        <p class="muted">HubMarchand · Rapport individuel</p>
        <h1>Rapport d’activité — {{ $store->name }}</h1>
        <p>Période : {{ \Carbon\CarbonImmutable::parse($fromDate)->format('d/m/Y') }} au {{ \Carbon\CarbonImmutable::parse($toDate)->format('d/m/Y') }} ({{ $timezone }})</p>
        <p>Généré le {{ $generatedAt->format('d/m/Y H:i:s') }}</p>
        <p class="muted">Ce rapport concerne uniquement la boutique indiquée. Les fins de session estimées correspondent à une expiration après inactivité et ne prouvent pas une fermeture du navigateur.</p>
    </header>

    <section>
        <h2>Sessions utilisateurs</h2>
        <table>
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Rôle</th>
                    <th>Début</th>
                    <th>Dernière activité</th>
                    <th>Fin</th>
                    <th>État de fin</th>
                    <th>Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $session)
                    @php($sessionEndAt = $session->reportEndAt())
                    <tr>
                        <td>{{ $session->user_name }}<br><span class="muted">{{ $session->user_email }}</span></td>
                        <td>{{ $session->user_role ?: '—' }}</td>
                        <td class="nowrap">{{ $session->started_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}@if ($session->start_type === 'observed')<br><span class="muted">Session déjà ouverte au début du suivi</span>@endif</td>
                        <td class="nowrap">{{ $session->last_activity_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}</td>
                        <td class="nowrap">{{ $sessionEndAt?->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}</td>
                        <td>{{ $session->reportEndStatus() }}</td>
                        <td>{{ $session->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Aucune session sur cette période.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section>
        <h2>Opérations effectuées</h2>
        <table>
            <thead>
                <tr>
                    <th>Date et heure</th>
                    <th>Utilisateur</th>
                    <th>Rôle</th>
                    <th>Action</th>
                    <th>Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activityLogs as $activity)
                    <tr>
                        <td class="nowrap">{{ $activity->occurred_at->copy()->setTimezone($timezone)->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $activity->user_name }}<br><span class="muted">{{ $activity->user_email }}</span></td>
                        <td>{{ $activity->user_role ?: '—' }}</td>
                        <td>{{ $activity->description }}<br><span class="muted">{{ $activity->action }}</span></td>
                        <td>{{ $activity->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Aucune opération enregistrée sur cette période.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</body>
</html>
