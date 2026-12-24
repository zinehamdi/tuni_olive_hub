<?php

namespace App\Mail;

use App\Models\MarketingAppointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceAppointmentAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $alertType;
    public string $serviceTitle;
    public string $serviceCategory;
    public float $budget;
    public string $currency;
    public string $billingCycle;
    public string $clientName;
    public string $clientPhone;
    public ?string $clientEmail;
    public ?string $businessInfo;
    public ?string $appointmentDate;
    public ?int $appointmentId;

    /**
     * Create a new service alert email instance.
     */
    public function __construct(array $details)
    {
        $this->alertType = $details['alert_type'] ?? 'booking';
        $this->serviceTitle = $details['service_title'] ?? 'خدمة رقمية';
        $this->serviceCategory = $details['service_category'] ?? 'Digital Service';
        $this->budget = (float) ($details['budget'] ?? 0);
        $this->currency = $details['currency'] ?? 'TND';
        $this->billingCycle = $details['billing_cycle'] ?? 'monthly';
        $this->clientName = $details['client_name'] ?? 'زائر';
        $this->clientPhone = $details['client_phone'] ?? 'غير متوفر';
        $this->clientEmail = $details['client_email'] ?? null;
        $this->businessInfo = $details['business_info'] ?? null;
        $this->appointmentDate = $details['appointment_date'] ?? null;
        $this->appointmentId = isset($details['appointment_id']) ? (int) $details['appointment_id'] : null;
    }

    /**
     * Build from an existing MarketingAppointment record.
     */
    public static function fromAppointment(
        MarketingAppointment $appointment,
        string $serviceTitle,
        string $serviceCategory = 'Digital Service',
        ?string $clientEmail = null,
        string $billingCycle = 'monthly'
    ): self {
        return new self([
            'alert_type' => 'booking',
            'service_title' => $serviceTitle,
            'service_category' => $serviceCategory,
            'budget' => (float) $appointment->total_budget,
            'currency' => 'TND',
            'billing_cycle' => $billingCycle,
            'client_name' => $appointment->name,
            'client_phone' => $appointment->phone,
            'client_email' => $clientEmail ?? $appointment->user?->email,
            'business_info' => $appointment->business_info,
            'appointment_date' => $appointment->appointment_date?->format('Y-m-d H:i'),
            'appointment_id' => $appointment->id,
        ]);
    }

    public function envelope(): Envelope
    {
        $prefix = $this->alertType === 'click'
            ? '👀 اهتمام بخدمة'
            : '📅 حجز موعد جديد';

        return new Envelope(
            from: new Address(config('mail.from.address', 'contact@zintoop.com'), config('mail.from.name', 'ZinToop')),
            subject: "{$prefix}: {$this->serviceTitle} — {$this->clientName} | ZinToop",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.service_appointment_alert',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
