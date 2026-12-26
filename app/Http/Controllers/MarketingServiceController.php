<?php

namespace App\Http\Controllers;

use App\Mail\ServiceAppointmentAlertMail;
use App\Models\MarketingAppointment;
use App\Models\MarketingService;
use App\Models\ServiceAnalytic;
use App\Models\User;
use App\Notifications\AppointmentBooked;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MarketingServiceController extends Controller
{
    /**
     * Admin recipients notified on every service booking or logged-in service click.
     */
    private const ADMIN_ALERT_EMAILS = [
        'contact@zintoop.com',
        'zinehamdi8@gmail.com',
    ];

    public function appointmentForm(MarketingService $service)
    {
        $this->logAnalytic('add_to_cart', $service->id, (float) $service->price_tnd_weekly, $service->currency, $this->localizedServiceTitle($service));

        $cart = [
            $service->id => [
                'name' => $service->title_ar,
                'price' => $service->price_tnd_weekly,
                'quantity' => 1,
                'icon' => $service->icon_url,
                'currency' => $service->currency,
            ],
        ];

        return view('public.services_appointment', compact('cart', 'service'));
    }

    /**
     * Track a click on any digital service card (and notify admins if user is authenticated).
     */
    public function trackClick(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => 'nullable|integer',
            'service_key' => 'nullable|string|max:120',
            'service_name' => 'required|string|max:255',
            'service_category' => 'nullable|string|max:120',
            'service_price' => 'nullable|numeric|min:0',
            'billing_cycle' => 'nullable|string|max:30',
        ]);

        $serviceId = isset($data['service_id']) && $data['service_id'] > 0 ? (int) $data['service_id'] : null;
        $price = (float) ($data['service_price'] ?? 0);

        $this->logAnalytic('add_to_cart', $serviceId, $price, 'TND', $data['service_name']);

        $user = auth()->user();
        if ($user) {
            $cacheKey = 'service_click_mail:' . $user->id . ':' . md5($data['service_name']);
            if (Cache::add($cacheKey, true, now()->addMinutes(30))) {
                $this->sendAdminAlertEmails(new ServiceAppointmentAlertMail([
                    'alert_type' => 'click',
                    'service_title' => $data['service_name'],
                    'service_category' => $data['service_category'] ?? 'Digital Service',
                    'budget' => $price,
                    'currency' => 'TND',
                    'billing_cycle' => $data['billing_cycle'] ?? 'monthly',
                    'client_name' => $user->name,
                    'client_phone' => $user->phone ?? 'غير متوفر',
                    'client_email' => $user->email,
                ]));
            }
        }

        return response()->json(['logged' => true]);
    }

    /**
     * Unified booking endpoint supporting all digital services (Marketing, Consulting, Tech Dev, Custom).
     */
    public function bookUnified(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'service_id' => 'nullable|integer',
            'service_key' => 'nullable|string|max:120',
            'service_name' => 'required|string|max:255',
            'service_category' => 'nullable|string|max:120',
            'service_price' => 'nullable|numeric|min:0',
            'billing_cycle' => 'nullable|string|in:monthly,annual,one_time,custom',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:255',
            'appointment_date' => 'nullable|string|max:60',
            'business_info' => 'nullable|string|max:2000',
        ]);

        $serviceId = isset($data['service_id']) && $data['service_id'] > 0 ? (int) $data['service_id'] : null;
        $service = $serviceId ? MarketingService::find($serviceId) : null;
        $price = $service && empty($data['service_price'])
            ? (float) $service->price_tnd_weekly
            : (float) ($data['service_price'] ?? 0);

        $result = $this->createBookingAndNotify(
            serviceTitle: $data['service_name'],
            serviceCategory: $data['service_category'] ?? 'Digital Service',
            serviceId: $service?->id,
            budget: $price,
            billingCycle: $data['billing_cycle'] ?? 'monthly',
            name: $data['name'],
            phone: $data['phone'],
            email: $data['email'] ?? auth()->user()?->email,
            appointmentDateInput: $data['appointment_date'] ?? null,
            businessInfoInput: $data['business_info'] ?? null,
            icon: $service?->icon_url ?? '🚀'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'appointment_id' => $result['appointment']->id,
                'appointment_date' => $result['appointment']->appointment_date->format('Y-m-d H:i'),
                'whatsapp_url' => $result['whatsapp_url'],
                'service_name' => $data['service_name'],
                'message' => __('Your appointment has been booked successfully! We will contact you soon.'),
            ]);
        }

        return redirect()->away($result['whatsapp_url']);
    }

    /**
     * Legacy/dedicated appointment form submission for a MarketingService model.
     */
    public function submitAppointment(Request $request, MarketingService $service): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:255',
            'business_info' => 'nullable|string|max:2000',
            'appointment_date' => 'nullable|string|max:60',
        ]);

        $packageName = match (app()->getLocale()) {
            'ar' => $service->title_ar,
            'fr' => $service->title_fr ?: $service->title_en,
            default => $service->title_en,
        };

        $result = $this->createBookingAndNotify(
            serviceTitle: $packageName,
            serviceCategory: __('Digital Marketing'),
            serviceId: $service->id,
            budget: (float) $service->price_tnd_weekly,
            billingCycle: 'monthly',
            name: $request->name,
            phone: $request->phone,
            email: $request->input('email', auth()->user()?->email),
            appointmentDateInput: $request->appointment_date,
            businessInfoInput: $request->business_info,
            icon: $service->icon_url ?? '📣'
        );

        return redirect()->away($result['whatsapp_url']);
    }

    /**
     * Shared persistence, analytics logging, admin alerts, and WhatsApp URL builder.
     */
    private function createBookingAndNotify(
        string $serviceTitle,
        string $serviceCategory,
        ?int $serviceId,
        float $budget,
        string $billingCycle,
        string $name,
        string $phone,
        ?string $email,
        ?string $appointmentDateInput,
        ?string $businessInfoInput,
        string $icon = '📦'
    ): array {
        $this->logAnalytic('checkout_initiated', $serviceId, $budget, 'TND', $serviceTitle);

        $parsedDate = $this->parseAppointmentDate($appointmentDateInput);
        $infoParts = ["[{$serviceCategory}] {$serviceTitle}"];
        if ($email) {
            $infoParts[] = "Email: {$email}";
        }
        if ($businessInfoInput && trim($businessInfoInput) !== '') {
            $infoParts[] = trim($businessInfoInput);
        }
        $compiledBusinessInfo = implode(' | ', $infoParts);

        $cart = [
            ($serviceId ?? 'custom') => [
                'name' => $serviceTitle,
                'category' => $serviceCategory,
                'price' => $budget,
                'quantity' => 1,
                'icon' => $icon,
                'currency' => 'TND',
                'billing_cycle' => $billingCycle,
            ],
        ];

        $appointment = MarketingAppointment::create([
            'user_id' => auth()->id(),
            'name' => $name,
            'phone' => $phone,
            'business_info' => $compiledBusinessInfo,
            'appointment_date' => $parsedDate,
            'cart_data' => $cart,
            'total_budget' => $budget,
            'status' => 'pending',
        ]);

        // In-app / broadcast admin notification
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            try {
                $admin->notify(new AppointmentBooked($appointment));
            } catch (\Throwable $e) {
                Log::warning('Admin broadcast notification failed: ' . $e->getMessage());
            }
        }

        // Send immediate HTML alert email to both admin addresses
        $this->sendAdminAlertEmails(
            ServiceAppointmentAlertMail::fromAppointment(
                appointment: $appointment,
                serviceTitle: $serviceTitle,
                serviceCategory: $serviceCategory,
                clientEmail: $email,
                billingCycle: $billingCycle
            )
        );

        $this->logAnalytic('purchase', $serviceId, $budget, 'TND', $serviceTitle);

        $budgetText = $budget > 0 ? "{$budget} TND" : 'عرض مخصص';
        $waMessage = urlencode(
            "مرحباً منصة الزين، قمت بحجز موعد لخدمة: {$serviceTitle} ({$budgetText}).\n"
            . "الاسم: {$name}\n"
            . "الهاتف: {$phone}\n"
            . "الموعد المفضل: {$parsedDate->format('Y-m-d H:i')}"
            . ($email ? "\nالبريد الإلكتروني: {$email}" : '')
        );

        return [
            'appointment' => $appointment,
            'whatsapp_url' => "https://api.whatsapp.com/send/?phone=21625777926&text={$waMessage}",
        ];
    }

    private function parseAppointmentDate(?string $raw): Carbon
    {
        if ($raw && trim($raw) !== '') {
            try {
                return Carbon::parse($raw);
            } catch (\Throwable $e) {
                // Fallback below
            }
        }

        return now()->addDay()->setTime(10, 0);
    }

    private function logAnalytic(string $eventType, ?int $serviceId, float $value, string $currency = 'TND', ?string $serviceName = null): void
    {
        try {
            ServiceAnalytic::create([
                'event_type' => $eventType,
                'service_id' => $serviceId,
                'service_name' => $serviceName,
                'value' => $value,
                'currency' => $currency,
                'session_id' => request()->cookie('zintoop_device_uuid') ?? session()->getId(),
                'user_id' => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ServiceAnalytic logging failed: ' . $e->getMessage());
        }
    }

    private function localizedServiceTitle(MarketingService $service): string
    {
        return match (app()->getLocale()) {
            'ar' => $service->title_ar ?: $service->title_en,
            'fr' => $service->title_fr ?: $service->title_en,
            default => $service->title_en ?: $service->title_ar,
        };
    }

    private function sendAdminAlertEmails(ServiceAppointmentAlertMail $mailable): void
    {
        try {
            Mail::to(self::ADMIN_ALERT_EMAILS)->send($mailable);
        } catch (\Throwable $e) {
            Log::error('Failed to send service appointment alert email: ' . $e->getMessage());
        }
    }
}
