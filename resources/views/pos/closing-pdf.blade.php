<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport de clôture de caisse</title>
    <style>
        body { color: #0f172a; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { color: #0e7490; font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 13px; margin: 24px 0 8px; }
        p { margin: 5px 0; }
        table { border-collapse: collapse; margin-top: 20px; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: right; }
        th { background: #e2e8f0; color: #334155; }
        th:first-child, td:first-child { text-align: left; }
        .note { background: #f8fafc; margin-top: 20px; padding: 12px; }
    </style>
</head>
<body>
    <h1>Rapport de clôture de caisse</h1>
    <p><strong>{{ $cashClosing->store->name }}</strong></p>
    <p>Date de clôture : {{ $cashClosing->closed_on->format('d/m/Y') }}</p>
    <p>Période : {{ $period['start']->format('d/m/Y à H:i') }} – {{ $period['end']->format('d/m/Y à H:i') }}</p>
    <p>Enregistrée par {{ $cashClosing->closer->name }} le {{ $cashClosing->created_at->setTimezone($cashClosing->store->timezone ?: config('app.timezone'))->format('d/m/Y à H:i') }}.</p>

    <h2>Récapitulatif des paiements</h2>
    <table>
        <thead>
            <tr>
                <th>Mode de paiement</th>
                <th>Fond initial</th>
                <th>Montant attendu</th>
                <th>Remboursements</th>
                <th>Attendu net</th>
                <th>Montant compté</th>
                <th>Écart</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire'] as $method => $label)
                @php($line = $cashClosing->lines->firstWhere('payment_method', $method))
                @php($opening = $line?->opening_amount ?? 0)
                @php($expected = $line?->expected_amount ?? 0)
                @php($refund = $line?->refund_amount ?? 0)
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ number_format($opening, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                    <td>{{ number_format($expected, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                    <td>{{ number_format($refund, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                    <td>{{ number_format($opening + $expected - $refund, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                    <td>{{ number_format($line?->counted_amount ?? 0, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                    <td>{{ ($line?->variance_amount ?? 0) > 0 ? '+' : '' }}{{ number_format($line?->variance_amount ?? 0, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($cashClosing->note)
        <div class="note"><strong>Note :</strong> {{ $cashClosing->note }}</div>
    @endif
</body>
</html>
