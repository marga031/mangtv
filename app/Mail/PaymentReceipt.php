<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $receipt) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment receipt · '.$this->receipt->reference_number);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-receipt');
    }
}
