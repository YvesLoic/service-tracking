<p>Bonjour,</p>

<p>Veuillez trouver ci-joint la facture <strong>{{ $invoice->invoice_number }}</strong> d'un montant de <strong>{{ number_format($invoice->total_ttc, 2, ',', ' ') }} EUR</strong>.</p>

<p>Date d'émission : {{ $invoice->issued_at?->format('d/m/Y') }}<br>
Date d'échéance : {{ $invoice->due_at?->format('d/m/Y') }}</p>

<p>Cordialement,<br>
ServiceTrack</p>
