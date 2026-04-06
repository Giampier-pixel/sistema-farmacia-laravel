<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SaleSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $billNum;
    public string $customerName;
    public string $totalAmount;
    public string $saleDate;

    public function __construct(string $billNum, string $customerName, string $totalAmount)
    {
        $this->billNum      = $billNum;
        $this->customerName = $customerName;
        $this->totalAmount  = $totalAmount;
        $this->saleDate     = now()->format('d/m/Y H:i');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Resumen de Venta - Factura #{$this->billNum}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sale-summary',
        );
    }
}
