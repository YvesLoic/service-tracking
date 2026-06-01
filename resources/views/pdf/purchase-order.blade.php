<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $purchaseOrder->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; margin: 0; padding: 30px; }
        .company { font-size: 14px; font-weight: bold; color: #1a1a2e; }
        .company-details { font-size: 10px; color: #666; margin-top: 5px; }
        .po-title h1 { font-size: 24px; color: #1e40af; margin: 0; }
        .po-title p { color: #666; margin: 2px 0; }
        .client-box { background: #f8f9fa; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px; margin-bottom: 20px; }
        .client-box h3 { margin: 0 0 5px; font-size: 11px; text-transform: uppercase; color: #999; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.items th { background: #1e40af; color: white; padding: 8px 10px; text-align: left; font-size: 10px; text-transform: uppercase; }
        table.items td { padding: 8px 10px; border-bottom: 1px solid #eee; }
        table.items tr:nth-child(even) { background: #fafafa; }
        .totals { width: 280px; margin-left: auto; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 5px 10px; }
        .totals .label { color: #666; text-align: right; }
        .totals .value { text-align: right; font-weight: bold; }
        .totals .grand-total { border-top: 2px solid #1e40af; font-size: 14px; color: #1e40af; }
        .footer { margin-top: 40px; padding-top: 15px; border-top: 1px solid #eee; text-align: center; font-size: 9px; color: #999; }
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; background: #dbeafe; color: #1e40af; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table width="100%" style="margin-bottom: 30px;">
        <tr>
            <td width="50%">
                <div class="company">ServiceTrack</div>
                <div class="company-details">
                    Systeme de Suivi des Prestations<br>
                    Douala, Cameroun
                </div>
            </td>
            <td width="50%" style="text-align: right;">
                <div class="po-title">
                    <h1>BON DE COMMANDE</h1>
                    <p><strong>{{ $purchaseOrder->reference }}</strong></p>
                    <p>Date : {{ $purchaseOrder->created_at->format('d/m/Y') }}</p>
                    <p>Statut : <span class="status-badge">{{ $purchaseOrder->status->label() }}</span></p>
                </div>
            </td>
        </tr>
    </table>

    <div class="client-box">
        <h3>Client</h3>
        <strong>{{ $purchaseOrder->client->raison_sociale }}</strong><br>
        @if($purchaseOrder->client->adresse){{ $purchaseOrder->client->adresse }}<br>@endif
        @if($purchaseOrder->client->ville){{ $purchaseOrder->client->ville }}<br>@endif
        @if($purchaseOrder->client->email){{ $purchaseOrder->client->email }}<br>@endif
        @if($purchaseOrder->client->telephone){{ $purchaseOrder->client->telephone }}@endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Désignation</th>
                <th style="text-align: center;">Qté</th>
                <th style="text-align: right;">Prix unit. HT</th>
                <th style="text-align: right;">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchaseOrder->items as $item)
            <tr>
                <td>
                    {{ $item->designation }}
                    @if($item->product)<br><small style="color: #999;">Réf: {{ $item->product->reference }}</small>@endif
                </td>
                <td style="text-align: center;">{{ $item->quantity }}</td>
                <td style="text-align: right;">{{ number_format($item->unit_price, 0, ',', ' ') }} XAF</td>
                <td style="text-align: right;">{{ number_format($item->total_price, 0, ',', ' ') }} XAF</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr>
                <td class="label">Total HT</td>
                <td class="value">{{ number_format($purchaseOrder->total_ht, 0, ',', ' ') }} XAF</td>
            </tr>
            <tr>
                <td class="label">TVA (19,25%)</td>
                <td class="value">{{ number_format($purchaseOrder->total_tva, 0, ',', ' ') }} XAF</td>
            </tr>
            <tr class="grand-total">
                <td class="label" style="padding-top: 8px;">Total TTC</td>
                <td class="value" style="padding-top: 8px;">{{ number_format($purchaseOrder->total_ttc, 0, ',', ' ') }} XAF</td>
            </tr>
        </table>
    </div>

    @if($purchaseOrder->notes)
    <div style="margin-top: 30px; padding: 10px; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 6px;">
        <strong style="font-size: 10px; color: #92400e;">Notes :</strong><br>
        {{ $purchaseOrder->notes }}
    </div>
    @endif

    @if($purchaseOrder->validated_at)
    <div style="margin-top: 20px; padding: 10px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px;">
        <strong style="font-size: 10px; color: #166534;">Validé le {{ $purchaseOrder->validated_at->format('d/m/Y') }}
        @if($purchaseOrder->validator) par {{ $purchaseOrder->validator->name }}@endif</strong>
    </div>
    @endif

    <div class="footer">
        Bon de commande généré automatiquement par ServiceTrack &mdash; {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
