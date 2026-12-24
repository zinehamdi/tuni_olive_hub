<?php

namespace App\Mail;

use App\Models\ProMembershipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProMembershipSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProMembershipRequest $membershipRequest)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'طلب اشتراك Pro جديد — ' . $this->membershipRequest->user->name . ' | ZinToop',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pro_membership_submitted',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
