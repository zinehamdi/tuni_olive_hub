<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <title>{{ $alertType === 'click' ? 'اهتمام بخدمة رقمية' : 'حجز موعد خدمة جديد' }} | ZinToop</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        table { border-collapse: collapse !important; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #F3F4F6 !important; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        @media screen and (max-width: 600px) {
            .email-container { width: 100% !important; }
            .padding-mobile { padding-left: 18px !important; padding-right: 18px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #F3F4F6;">
@php
    $cleanPhone = preg_replace('/\D+/', '', (string) $clientPhone);
    if (strlen($cleanPhone) === 8) {
        $cleanPhone = '216' . $cleanPhone;
    }
    $waReplyText = urlencode("مرحباً {$clientName}، وصلنا طلبك بخصوص خدمة ({$serviceTitle}) على منصة ZinToop. نحن جاهزون لمساعدتك!");
    $waReplyUrl = $cleanPhone ? "https://wa.me/{$cleanPhone}?text={$waReplyText}" : null;
    $adminUrl = $appointmentId ? route('admin.marketing.edit', $appointmentId) : route('admin.marketing.index');
    $cycleLabel = match($billingCycle) {
        'annual' => 'سنوي (-20%)',
        'one_time' => 'سعر المشروع / الخدمة',
        'custom' => 'حسب الاتفاق',
        default => 'أسبوعي / شهري',
    };
@endphp

<table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F3F4F6; padding: 28px 0;">
    <tr>
        <td align="center">
            <table border="0" cellpadding="0" cellspacing="0" width="600" class="email-container" style="background-color: #FFFFFF; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.06); border: 1px solid #E5E7EB;">
                <!-- HEADER -->
                <tr>
                    <td align="center" style="background: linear-gradient(135deg, #0C1A0F 0%, #142E18 100%); padding: 28px 24px; border-bottom: 3px solid #C8A356;">
                        <img src="https://zintoop.com/images/zintoop-logo.png" alt="ZinToop" width="56" height="56" style="display: block; width: 56px; height: 56px; border-radius: 14px; border: 2px solid rgba(255,255,255,0.2); margin: 0 auto 10px auto;">
                        <h1 style="color: #FFFFFF; font-size: 20px; font-weight: 800; margin: 0 0 4px 0;">إشعار خدمات ZinToop الرقمية</h1>
                        <p style="color: #D1FAE5; font-size: 12px; font-weight: 600; margin: 0;">ZinToop Digital Growth &amp; Tech Solutions</p>
                    </td>
                </tr>

                <!-- INTRO -->
                <tr>
                    <td class="padding-mobile" style="padding: 28px 28px 16px 28px; text-align: right;" dir="rtl">
                        @if($alertType === 'click')
                            <span style="display: inline-block; background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 50px; margin-bottom: 12px;">
                                👀 مستخدم مسجل نقر على خدمة
                            </span>
                            <h2 style="color: #111827; font-size: 20px; font-weight: 900; margin: 0 0 8px 0;">
                                اهتمام جديد بخدمة: {{ $serviceTitle }}
                            </h2>
                            <p style="color: #4B5563; font-size: 14px; line-height: 1.6; margin: 0;">
                                قام المستخدم <strong>{{ $clientName }}</strong> بالنقر على هذه الخدمة في صفحة الأسعار والخدمات الرقمية.
                            </p>
                        @else
                            <span style="display: inline-block; background-color: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 50px; margin-bottom: 12px;">
                                📅 طلب موعد جديد (Lead مؤكد)
                            </span>
                            <h2 style="color: #111827; font-size: 20px; font-weight: 900; margin: 0 0 8px 0;">
                                حجز جديد لخدمة: {{ $serviceTitle }}
                            </h2>
                            <p style="color: #4B5563; font-size: 14px; line-height: 1.6; margin: 0;">
                                تم تسجيل طلب موعد جديد عبر صفحة الخدمات الرقمية. إليك كل التفاصيل للتواصل الفوري مع الحريف:
                            </p>
                        @endif
                    </td>
                </tr>

                <!-- DETAILS CARD -->
                <tr>
                    <td class="padding-mobile" style="padding: 0 28px 20px 28px;" dir="rtl">
                        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1.5px solid #6A8F3B; border-radius: 16px;">
                            <tr>
                                <td style="padding: 20px;">
                                    <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563; width: 38%;">الخدمة المطلوبة:</td>
                                            <td style="padding: 6px 0; font-size: 14px; font-weight: 800; color: #14532D; text-align: left;">{{ $serviceTitle }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">القسم:</td>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #111827; text-align: left;">{{ $serviceCategory }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">الميزانية التقديرية:</td>
                                            <td style="padding: 6px 0; font-size: 14px; font-weight: 900; color: #B45309; text-align: left;">
                                                {{ $budget > 0 ? number_format($budget, 0) . ' ' . $currency : 'عرض مخصص' }}
                                                <span style="font-size: 11px; color: #6B7280; font-weight: 600;">({{ $cycleLabel }})</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" style="border-top: 1px solid #E2E8F0; padding-top: 8px; margin-top: 6px;"></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">الاسم / المؤسسة:</td>
                                            <td style="padding: 6px 0; font-size: 14px; font-weight: 800; color: #111827; text-align: left;">{{ $clientName }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">الهاتف / واتساب:</td>
                                            <td style="padding: 6px 0; font-size: 14px; font-weight: 800; color: #047857; text-align: left;" dir="ltr">
                                                @if($cleanPhone)
                                                    <a href="tel:+{{ $cleanPhone }}" style="color: #047857; text-decoration: none;">{{ $clientPhone }}</a>
                                                @else
                                                    {{ $clientPhone }}
                                                @endif
                                            </td>
                                        </tr>
                                        @if($clientEmail)
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">البريد الإلكتروني:</td>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #1D4ED8; text-align: left;" dir="ltr">
                                                <a href="mailto:{{ $clientEmail }}" style="color: #1D4ED8; text-decoration: none;">{{ $clientEmail }}</a>
                                            </td>
                                        </tr>
                                        @endif
                                        @if($appointmentDate)
                                        <tr>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #4B5563;">توقيت الموعد المطلوب:</td>
                                            <td style="padding: 6px 0; font-size: 13px; font-weight: 800; color: #111827; text-align: left;" dir="ltr">📅 {{ $appointmentDate }}</td>
                                        </tr>
                                        @endif
                                        @if($businessInfo)
                                        <tr>
                                            <td colspan="2" style="padding: 10px 0 0 0; font-size: 13px; color: #374151;">
                                                <strong>تفاصيل إضافية:</strong><br>
                                                <div style="margin-top: 4px; background: #FFFFFF; padding: 10px; border-radius: 8px; border: 1px solid #E5E7EB; color: #1F2937;">{{ $businessInfo }}</div>
                                            </td>
                                        </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- ACTIONS -->
                <tr>
                    <td class="padding-mobile" style="padding: 0 28px 28px 28px; text-align: center;" dir="rtl">
                        @if($waReplyUrl)
                        <a href="{{ $waReplyUrl }}" target="_blank" style="display: inline-block; background-color: #16A34A; color: #FFFFFF; font-size: 14px; font-weight: 700; text-decoration: none; padding: 12px 24px; border-radius: 12px; margin: 4px;">
                            💬 مراسلة الحريف عبر واتساب
                        </a>
                        @endif
                        <a href="{{ $adminUrl }}" target="_blank" style="display: inline-block; background-color: #0C1A0F; color: #FFFFFF; font-size: 14px; font-weight: 700; text-decoration: none; padding: 12px 24px; border-radius: 12px; margin: 4px;">
                            ⚙️ إدارة الطلب في لوحة التحكم
                        </a>
                    </td>
                </tr>

                <!-- FOOTER -->
                <tr>
                    <td align="center" style="background-color: #F9FAFB; padding: 16px; border-top: 1px solid #E5E7EB; font-size: 12px; color: #6B7280;">
                        © {{ date('Y') }} ZinToop — منصة زيت الزيتون التونسي
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
