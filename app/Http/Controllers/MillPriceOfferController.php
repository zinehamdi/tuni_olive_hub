<?php

namespace App\Http\Controllers;

use App\Models\MillPriceOffer;
use App\Mail\MillPriceOfferSubmittedMail;
use App\Services\Bot\WhatsAppCloudApiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MillPriceOfferController extends Controller
{
    public function create()
    {
        $markets = config('mill_markets.delegations');
        $regions = [];
        $souks = [];
        foreach ($markets as $region => $marketCodes) {
            $regions[$region] = __('mill_prices.locations.regions.' . $region);
            foreach ($marketCodes as $marketCode => $labels) {
                $souks[$region][$marketCode] = app()->getLocale() === 'ar' ? $labels[0] : $labels[1];
            }
        }
        $qualities = __('mill_prices.locations.qualities');
        $heroBackground = \App\Models\HeroSlide::where('is_active', true)->orderBy('order')->first()?->image_url
            ?? asset('images/hero_slide_1.png');

        return view('prices.mill-offer', compact('regions', 'souks', 'qualities', 'heroBackground'));
    }

    public function store(Request $request)
    {
        $markets = config('mill_markets.delegations');
        $data = $request->validate([
            'mill_name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'governorate' => ['required', 'string', Rule::in(array_keys($markets))],
            'souk_name' => ['required', 'string', Rule::in(array_keys($markets[$request->input('governorate')] ?? []))],
            'variety' => ['required', 'string', 'max:80'],
            'quality' => ['nullable', Rule::in(array_keys(__('mill_prices.locations.qualities')))],
            'price' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'unit' => ['required', 'in:kg,ton'],
            'display_mill_name' => ['nullable', 'boolean'],
        ]);

        $data['display_mill_name'] = $request->boolean('display_mill_name');
        $offer = MillPriceOffer::create($data);

        try {
            Mail::to('zinehamdi8@gmail.com')->send(new MillPriceOfferSubmittedMail($offer));
        } catch (\Throwable $exception) {
            Log::error('Could not send mill baz price email alert', [
                'offer_id' => $offer->id,
                'error' => $exception->getMessage(),
            ]);
        }

        $adminPhone = config('services.admin_phone');
        if ($adminPhone) {
            $delegation = data_get(config('mill_markets.delegations'), $offer->governorate . '.' . $offer->souk_name, []);
            $delegationName = app()->getLocale() === 'ar' ? ($delegation[0] ?? $offer->souk_name) : ($delegation[1] ?? $offer->souk_name);
            $regionName = __('mill_prices.locations.regions.' . $offer->governorate);
            $adminUrl = route('admin.mill-price-offers.index');
            $message = "🫒 عرض سعر بازي جديد للمراجعة\n"
                . "المعصرة: {$offer->mill_name}\n"
                . "المسؤول: {$offer->contact_name}\n"
                . "الهاتف: {$offer->phone}\n"
                . "المكان: {$regionName}، {$delegationName}\n"
                . "الصنف: {$offer->variety}" . ($offer->quality ? ' — ' . __('mill_prices.locations.qualities.' . $offer->quality) : '') . "\n"
                . 'السعر: ' . number_format((float) $offer->price, 3) . ' د.ت / ' . ($offer->unit === 'kg' ? 'كغ' : 'طن') . "\n"
                . "الحالة: في انتظار التثبّت\n{$adminUrl}";

            try {
                $result = app(WhatsAppCloudApiService::class)->sendTextMessage($adminPhone, $message);
                if (!($result['success'] ?? false)) {
                    Log::warning('Could not send mill baz price WhatsApp alert', ['offer_id' => $offer->id]);
                }
            } catch (\Throwable $exception) {
                Log::error('Could not send mill baz price WhatsApp alert', [
                    'offer_id' => $offer->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()->route('prices.mill-offer.create')
            ->with('status', __('mill_prices.form.submitted'));
    }
}
