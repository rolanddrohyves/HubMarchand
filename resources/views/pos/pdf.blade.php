<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bordereau {{ $order->reference }}</title>
    <style>
        @page {
            margin: 32px;
        }

        body {
            color: #0f172a;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        .header {
            border-bottom: 2px solid #0e7490;
            padding-bottom: 18px;
        }

        .header-table,
        .details-table,
        .items-table,
        .totals-table,
        .status-table {
            border-collapse: collapse;
            width: 100%;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo {
            height: 64px;
            margin-right: 14px;
            max-width: 90px;
            object-fit: contain;
            vertical-align: middle;
        }

        .brand-name {
            color: #0f172a;
            font-size: 21px;
            font-weight: bold;
        }

        .eyebrow {
            color: #0e7490;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .document-label {
            color: #0e7490;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-align: right;
            text-transform: uppercase;
        }

        .reference {
            font-size: 15px;
            font-weight: bold;
            margin-top: 6px;
            text-align: right;
        }

        .date {
            color: #64748b;
            margin-top: 5px;
            text-align: right;
        }

        .details-table {
            margin: 22px 0;
        }

        .details-table td {
            background: #f8fafc;
            border-radius: 6px;
            padding: 12px;
            vertical-align: top;
            width: 50%;
        }

        .details-table td + td {
            padding-left: 18px;
        }

        .label {
            color: #64748b;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .detail-value {
            font-size: 12px;
            font-weight: bold;
            margin-top: 5px;
        }

        .items-table th {
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            color: #475569;
            font-size: 9px;
            padding: 10px 8px;
            text-align: left;
            text-transform: uppercase;
        }

        .items-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 8px;
        }

        .numeric {
            text-align: right !important;
            white-space: nowrap;
        }

        .totals-table {
            margin-top: 14px;
            width: 55%;
            margin-left: auto;
        }

        .totals-table td {
            padding: 5px 8px;
        }

        .total-row td {
            border-top: 2px solid #0e7490;
            font-size: 14px;
            font-weight: bold;
            padding-top: 10px;
        }

        .status-table {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-top: 24px;
        }

        .status-table td {
            padding: 12px;
            vertical-align: top;
            width: 33.33%;
        }

        .thank-you {
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            margin-top: 30px;
            padding-top: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header class="header">
        <table class="header-table">
            <tr>
                <td>
                    @if ($logoPath)
                        <img class="logo" src="{{ $logoPath }}" alt="">
                    @else
                        <span class="logo" style="background:#0e7490;color:#fff;padding:18px 12px;font-weight:bold;">HM</span>
                    @endif
                    <span>
                        <span class="eyebrow">Votre boutique</span><br>
                        <span class="brand-name">{{ $order->store->name }}</span>
                    </span>
                </td>
                <td>
                    <div class="document-label">{{ $order->transaction_type === 'trade' ? 'Bordereau de troc' : 'Bordereau de vente' }}</div>
                    <div class="reference">{{ $order->reference }}</div>
                    <div class="date">Émis le {{ $order->ordered_at->format('d/m/Y à H:i') }}</div>
                </td>
            </tr>
        </table>
    </header>

    <table class="details-table">
        <tr>
            <td>
                <div class="label">Facturé à</div>
                <div class="detail-value">{{ $order->customer_name ?: 'Client de passage' }}</div>
            </td>
            <td>
                <div class="label">Origine de la commande</div>
                <div class="detail-value">{{ ['pos' => 'Vente en caisse', 'ecommerce' => 'Boutique en ligne', 'social' => 'Réseaux sociaux'][$order->source] }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Article</th>
                <th class="numeric">Qté</th>
                <th class="numeric">Prix négocié</th>
                <th class="numeric">Réduction</th>
                <th class="numeric">Total net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td class="numeric">{{ $item->quantity }}</td>
                    <td class="numeric">{{ number_format($item->original_unit_price, 0, ',', ' ') }}</td>
                    <td class="numeric">{{ number_format($item->discount_amount * $item->quantity, 0, ',', ' ') }}</td>
                    <td class="numeric"><strong>{{ number_format($item->line_total, 0, ',', ' ') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td>Montant avant réductions</td>
            <td class="numeric">{{ number_format($order->items->sum(fn ($item) => $item->original_unit_price * $item->quantity), 0, ',', ' ') }} F CFA</td>
        </tr>
        <tr>
            <td>Réductions articles</td>
            <td class="numeric">− {{ number_format($order->items->sum(fn ($item) => $item->discount_amount * $item->quantity), 0, ',', ' ') }} F CFA</td>
        </tr>
        <tr>
            <td>Sous-total</td>
            <td class="numeric">{{ number_format($order->subtotal_amount, 0, ',', ' ') }} F CFA</td>
        </tr>
        @if ($order->discount_amount > 0)
            <tr>
                <td>Réduction sur la commande</td>
                <td class="numeric">− {{ number_format($order->discount_amount, 0, ',', ' ') }} F CFA</td>
            </tr>
        @endif
        <tr class="total-row">
            <td>Total de la vente</td>
            <td class="numeric">{{ number_format($order->total_amount, 0, ',', ' ') }} F CFA</td>
        </tr>
        @if ($order->transaction_type === 'trade')
            <tr>
                <td>Article reçu : {{ $order->trade_in_name }} · valeur estimée</td>
                <td class="numeric">− {{ number_format($order->trade_in_value, 0, ',', ' ') }} F CFA</td>
            </tr>
            <tr class="total-row">
                <td>Reste à payer après troc</td>
                <td class="numeric">{{ number_format(max(0, $order->total_amount - $order->trade_in_value), 0, ',', ' ') }} F CFA</td>
            </tr>
        @endif
    </table>

    <table class="status-table">
        <tr>
            <td>
                <div class="label">Paiement</div>
                <div class="detail-value">{{ $order->status === 'paid' ? 'Payée' : 'En attente' }}</div>
            </td>
            <td>
                <div class="label">Mode de paiement</div>
                <div class="detail-value">{{ ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire', 'credit' => 'Crédit'][$order->payment_method] ?? $order->payment_method }}</div>
            </td>
            <td>
                <div class="label">Livraison</div>
                <div class="detail-value">{{ ['pending' => 'À préparer', 'preparing' => 'En préparation', 'ready' => 'Prête', 'delivered' => 'Livrée'][$order->fulfillment_status] ?? $order->fulfillment_status }}</div>
            </td>
        </tr>
    </table>

    <p class="thank-you">Merci pour votre confiance.</p>
</body>
</html>
