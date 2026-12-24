@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl p-6">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-black">{{ __('mill_prices.admin.title') }}</h1><p class="mt-1 text-sm text-gray-500">{{ __('mill_prices.admin.description') }}</p></div><a href="{{ route('prices.index') }}" class="font-bold text-emerald-700">{{ __('mill_prices.admin.open_prices') }} →</a></div>
    @if(session('status'))<div class="mb-4 rounded-xl bg-green-100 p-3 text-green-900">{{ session('status') }}</div>@endif
    <div class="overflow-x-auto rounded-2xl bg-white shadow"><table class="w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">{{ __('mill_prices.admin.mill_contact') }}</th><th class="p-3">{{ __('mill_prices.admin.phone') }}</th><th class="p-3">{{ __('mill_prices.admin.location') }}</th><th class="p-3">{{ __('mill_prices.admin.variety') }}</th><th class="p-3">{{ __('mill_prices.admin.price') }}</th><th class="p-3">{{ __('mill_prices.admin.name_visible') }}</th><th class="p-3">{{ __('mill_prices.admin.status_expiry') }}</th><th class="p-3">{{ __('mill_prices.admin.review') }}</th></tr></thead><tbody>
    @forelse($offers as $offer)
        @php($regionKey = 'mill_prices.locations.regions.' . $offer->governorate)
        @php($delegation = data_get(config('mill_markets.delegations'), $offer->governorate . '.' . $offer->souk_name))
        @php($locality = is_array($delegation) ? (app()->getLocale() === 'ar' ? $delegation[0] : $delegation[1]) : $offer->souk_name)
        @php($qualityKey = 'mill_prices.locations.qualities.' . $offer->quality)
        <tr class="border-b align-top"><td class="p-3 font-bold">{{ $offer->mill_name }}<br><span class="font-normal text-gray-500">{{ $offer->contact_name }}</span></td><td class="p-3"><a href="tel:{{ $offer->phone }}">{{ $offer->phone }}</a><br><a class="text-green-700 underline" href="https://wa.me/{{ preg_replace('/\D+/', '', $offer->phone) }}" target="_blank" rel="noopener">{{ __('mill_prices.admin.whatsapp') }}</a></td><td class="p-3">{{ trans()->has($regionKey) ? __($regionKey) : $offer->governorate }}<br>{{ $locality }}</td><td class="p-3">{{ $offer->variety }}<br>{{ $offer->quality && trans()->has($qualityKey) ? __($qualityKey) : $offer->quality }}</td><td class="p-3 font-black">{{ number_format((float)$offer->price, 3) }} TND / {{ $offer->unit === 'kg' ? __('mill_prices.form.kg') : __('mill_prices.form.ton') }}</td><td class="p-3">{{ $offer->display_mill_name ? __('mill_prices.admin.yes') : __('mill_prices.admin.no') }}</td><td class="p-3">{{ __('mill_prices.admin.' . $offer->status) }}<br>{{ $offer->expires_at?->format('Y-m-d') ?? '—' }}</td><td class="p-3"><form method="POST" action="{{ route('admin.mill-price-offers.update', $offer) }}" class="flex gap-2">@csrf @method('PATCH')<button name="status" value="approved" class="rounded-lg bg-emerald-700 px-3 py-2 font-bold text-white">{{ __('mill_prices.admin.verify_publish') }}</button><button name="status" value="rejected" class="rounded-lg bg-gray-200 px-3 py-2 font-bold">{{ __('mill_prices.admin.reject') }}</button></form></td></tr>
    @empty<tr><td colspan="8" class="p-10 text-center text-gray-500">{{ __('mill_prices.admin.empty') }}</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $offers->links() }}</div>
</div>
@endsection
