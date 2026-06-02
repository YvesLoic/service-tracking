<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PurchaseOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PurchaseOrder $purchaseOrder) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Bon de commande {$this->purchaseOrder->reference}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.purchase-order',
        );
    }

    public function attachments(): array
    {
        $this->purchaseOrder->load([
            'client:id,raison_sociale,adresse,ville,email,telephone',
            'items.product:id,name,reference',
            'validator:id,name',
        ]);

        $pdf = Pdf::loadView('pdf.purchase-order', ['purchaseOrder' => $this->purchaseOrder]);

        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(
                fn () => $pdf->output(),
                "{$this->purchaseOrder->reference}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
