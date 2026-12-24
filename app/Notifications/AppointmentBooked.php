<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;

class AppointmentBooked extends Notification
{
    use Queueable;

    protected $appointment;

    public function __construct($appointment)
    {
        $this->appointment = $appointment;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        $url = route('admin.marketing.index');
        try {
            if ($this->appointment->id) {
                $url = route('admin.marketing.edit', $this->appointment->id);
            }
        } catch (\Throwable $e) {
            // fallback to dashboard if route unavailable
        }

        return [
            'appointment_id' => $this->appointment->id,
            'body' => __('New service appointment from :name (:phone) — :budget TND', [
                'name' => $this->appointment->name,
                'phone' => $this->appointment->phone,
                'budget' => number_format((float) $this->appointment->total_budget, 0),
            ]),
            'type' => 'appointment',
            'url' => $url,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
