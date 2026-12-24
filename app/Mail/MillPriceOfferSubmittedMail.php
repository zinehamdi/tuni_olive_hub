<?php

namespace App\Mail;

use App\Models\MillPriceOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MillPriceOfferSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MillPriceOffer $offer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🫒 عرض سعر باز جديد يلزمو تثبّت — ' . $this->offer->mill_name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.mill_price_offer_submitted');
    }
}
