<!doctype html>
<html lang="ar" dir="rtl">
<body style="margin:0;background:#f3f6f1;color:#17251a;font-family:Arial,Tahoma,sans-serif">
    @php
        $regionKey = 'mill_prices.locations.regions.' . $offer->governorate;
        $region = trans()->has($regionKey) ? __($regionKey) : $offer->governorate;
        $delegation = data_get(config('mill_markets.delegations'), $offer->governorate . '.' . $offer->souk_name, []);
        $locality = $delegation[0] ?? $offer->souk_name;
        $qualityKey = 'mill_prices.locations.qualities.' . $offer->quality;
        $quality = $offer->quality && trans()->has($qualityKey) ? __($qualityKey) : $offer->quality;
        $phone = preg_replace('/[^0-9+]/', '', $offer->phone);
    @endphp
    <div style="max-width:640px;margin:32px auto;padding:0 16px">
        <div style="overflow:hidden;border-radius:20px;background:#fff;box-shadow:0 12px 36px rgba(20,50,28,.10)">
            <div style="padding:28px;background:linear-gradient(125deg,#0d2a19,#28603c);color:#fff">
                <div style="font-size:13px;font-weight:bold;color:#d8edc8">ZinToop · أسعار الباز</div>
                <h1 style="margin:12px 0 8px;font-size:25px">عرض جديد يلزمو تثبّت</h1>
                <p style="margin:0;color:#e1ebe2;line-height:1.8">اتصل بالمعصرة وتأكد من السعر قبل الموافقة على نشره.</p>
            </div>
            <div style="padding:24px 28px">
                <table role="presentation" style="width:100%;border-collapse:collapse;font-size:15px;line-height:1.8">
                    <tr><td style="padding:9px 0;color:#66736a">المعصرة</td><td style="padding:9px 0;font-weight:bold">{{ $offer->mill_name }}</td></tr>
                    <tr><td style="padding:9px 0;color:#66736a">المسؤول</td><td style="padding:9px 0">{{ $offer->contact_name }}</td></tr>
                    <tr><td style="padding:9px 0;color:#66736a">الهاتف</td><td style="padding:9px 0;direction:ltr;text-align:right">{{ $offer->phone }}</td></tr>
                    <tr><td style="padding:9px 0;color:#66736a">المكان</td><td style="padding:9px 0">{{ $region }} · {{ $locality }}</td></tr>
                    <tr><td style="padding:9px 0;color:#66736a">الصنف / الجودة</td><td style="padding:9px 0">{{ $offer->variety }}{{ $quality ? ' · ' . $quality : '' }}</td></tr>
                    <tr><td style="padding:12px 0;color:#66736a">سعر الباز</td><td style="padding:12px 0;color:#155b36;font-size:22px;font-weight:bold">{{ number_format((float) $offer->price, 3) }} د.ت / {{ $offer->unit === 'kg' ? 'كغ' : 'طن' }}</td></tr>
                </table>
                <div style="margin-top:22px;text-align:center">
                    <a href="tel:{{ $phone }}" style="display:inline-block;margin:5px;padding:13px 22px;border-radius:12px;background:#13814d;color:#fff;text-decoration:none;font-weight:bold">اتصل بالمعصرة وتثبّت</a>
                    <a href="{{ route('admin.mill-price-offers.index') }}" style="display:inline-block;margin:5px;padding:13px 22px;border-radius:12px;background:#e8efe7;color:#183d25;text-decoration:none;font-weight:bold">افتح لوحة مراجعة العروض</a>
                </div>
                <p style="margin:22px 0 0;color:#6b756d;font-size:12px;line-height:1.8">العرض مازال في انتظار المراجعة. بعد التثبّت من الهاتف، وافق عليه من لوحة الإدارة باش يظهر للفلاحين.</p>
            </div>
        </div>
    </div>
</body>
</html>
