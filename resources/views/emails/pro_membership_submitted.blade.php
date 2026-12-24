<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طلب اشتراك Pro جديد | ZinToop</title>
</head>
<body style="margin:0;background:#f3f5f1;padding:28px;font-family:Tahoma,Arial,sans-serif;color:#18221a">
    <main style="max-width:620px;margin:auto;background:#fff;border:1px solid #e2e9df;border-radius:20px;overflow:hidden">
        <header style="background:#19371f;color:#fff;padding:24px 28px;border-bottom:4px solid #c9a34f">
            <p style="margin:0;color:#e4c875;font-size:13px;font-weight:700">ZinToop · إشعار إداري</p>
            <h1 style="margin:10px 0 0;font-size:23px">طلب اشتراك Pro جديد</h1>
        </header>
        <section style="padding:26px 28px;line-height:1.8">
            <p style="margin-top:0">وصل طلب جديد وينتظر مراجعة وصل التحويل والموافقة من لوحة الأدمن.</p>
            <table style="width:100%;border-collapse:collapse">
                <tr><th style="text-align:right;padding:9px;border-bottom:1px solid #edf0eb">الاسم</th><td style="padding:9px;border-bottom:1px solid #edf0eb">{{ $membershipRequest->user->name }}</td></tr>
                <tr><th style="text-align:right;padding:9px;border-bottom:1px solid #edf0eb">البريد</th><td style="padding:9px;border-bottom:1px solid #edf0eb">{{ $membershipRequest->user->email }}</td></tr>
                <tr><th style="text-align:right;padding:9px;border-bottom:1px solid #edf0eb">هاتف التواصل</th><td style="padding:9px;border-bottom:1px solid #edf0eb">{{ $membershipRequest->contact_phone }}</td></tr>
                <tr><th style="text-align:right;padding:9px;border-bottom:1px solid #edf0eb">الخطة</th><td style="padding:9px;border-bottom:1px solid #edf0eb">{{ __('pro.' . $membershipRequest->plan) }}</td></tr>
                <tr><th style="text-align:right;padding:9px;border-bottom:1px solid #edf0eb">المبلغ</th><td style="padding:9px;border-bottom:1px solid #edf0eb">{{ number_format((float) $membershipRequest->amount_tnd, 0) }} د.ت</td></tr>
                <tr><th style="text-align:right;padding:9px">مرجع التحويل</th><td style="padding:9px">{{ $membershipRequest->bank_reference ?: 'غير مذكور' }}</td></tr>
            </table>
            <p style="margin:22px 0 0">
                <a href="{{ route('admin.pro-memberships.index') }}" style="display:inline-block;background:#648d3a;color:#fff;text-decoration:none;font-weight:700;padding:13px 20px;border-radius:12px">افتح الطلب وراجع الوصل</a>
            </p>
            <p style="font-size:12px;color:#647064;margin:18px 0 0">الوصل محفوظ بأمان ويظهر داخل لوحة الأدمن بعد تسجيل الدخول.</p>
        </section>
    </main>
</body>
</html>
