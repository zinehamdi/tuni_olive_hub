@extends('layouts.app')

@php
    $shareLocale = app()->getLocale();
    $shareImageName = match ($shareLocale) {
        'fr' => 'baz-share-card-fr.jpg',
        'en' => 'baz-share-card-en.jpg',
        default => 'baz-share-card.jpg',
    };
    $shareImageDimensions = match ($shareLocale) {
        'fr' => ['width' => '1734', 'height' => '907'],
        'en' => ['width' => '1734', 'height' => '907'],
        default => ['width' => '1735', 'height' => '907'],
    };
    $shareImage = asset('images/' . $shareImageName) . '?v=20261224-1';
@endphp

@section('title', __('mill_prices.form.page_title'))
@section('og_type', 'website')
@section('og_title', __('mill_prices.form.share_title'))
@section('og_description', __('mill_prices.form.share_description'))
@section('og_image', $shareImage)
@section('og_image_width', $shareImageDimensions['width'])
@section('og_image_height', $shareImageDimensions['height'])
@section('og_image_alt', __('mill_prices.form.share_title'))
@section('twitter_title', __('mill_prices.form.share_title'))
@section('twitter_description', __('mill_prices.form.share_description'))
@section('twitter_image', $shareImage)
@section('content')
<main class="min-h-screen bg-[radial-gradient(ellipse_at_top_right,_#e8f2dc,_#f7f8f4_42%,_#fff_75%)] px-4 py-10 sm:py-16" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('prices.index') }}" class="text-sm font-bold text-emerald-800">← {{ __('mill_prices.form.back') }}</a>
        <div class="mt-5 overflow-hidden rounded-[2rem] border border-emerald-100 bg-white shadow-2xl shadow-emerald-950/10">
            <div class="relative overflow-hidden bg-gradient-to-br from-[#0C1A0F] via-[#183b22] to-[#476b32] p-7 text-white sm:p-10" style="background-image:linear-gradient(125deg,rgba(12,26,15,.96),rgba(24,59,34,.88) 55%,rgba(71,107,50,.78)),url('{{ $heroBackground }}');background-size:cover;background-position:center">
                <div class="absolute -left-10 -top-12 h-48 w-48 rounded-full border-[28px] border-white/5"></div>
                <div class="relative">
                    <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-emerald-100">🫒 {{ __('mill_prices.form.eyebrow') }}</span>
                    <h1 class="mt-4 text-3xl font-black sm:text-4xl">{{ __('mill_prices.form.title') }}</h1>
                    <p class="mt-3 max-w-xl text-sm leading-7 text-white/80">{{ __('mill_prices.form.intro') }}</p>
                    <div class="mt-5 flex flex-wrap gap-2 text-[11px] font-bold"><span class="rounded-full bg-white/10 px-3 py-2">✓ {{ __('mill_prices.form.no_account') }}</span><span class="rounded-full bg-white/10 px-3 py-2">✓ {{ __('mill_prices.form.name_optional') }}</span><span class="rounded-full bg-white/10 px-3 py-2">✓ {{ __('mill_prices.form.review') }}</span></div>
                </div>
            </div>
            <div class="p-6 sm:p-9">
                @if(session('status'))
                    <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-900">{{ session('status') }}</div>
                @endif
                @if($errors->any())<div class="mb-5 rounded-2xl bg-red-50 p-4 text-sm text-red-800">{{ __('mill_prices.form.intro_error') }}</div>@endif
                <form method="POST" action="{{ route('prices.mill-offer.store') }}" class="space-y-6">
                    @csrf
                    <section>
                        <h2 class="mb-3 flex items-center gap-2 font-black text-gray-900"><span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-800">1</span> {{ __('mill_prices.form.contact_section') }}</h2>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="text-sm font-bold">{{ __('mill_prices.form.mill_name') }}<input required name="mill_name" value="{{ old('mill_name') }}" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal" placeholder="{{ __('mill_prices.form.mill_placeholder') }}">@error('mill_name')<small class="text-red-600">{{ $message }}</small>@enderror</label>
                            <label class="text-sm font-bold">{{ __('mill_prices.form.contact_name') }}<input required name="contact_name" value="{{ old('contact_name') }}" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal">@error('contact_name')<small class="text-red-600">{{ $message }}</small>@enderror</label>
                            <label class="text-sm font-bold sm:col-span-2">{{ __('mill_prices.form.phone') }}<input required name="phone" type="tel" value="{{ old('phone') }}" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal" placeholder="{{ __('mill_prices.form.phone_placeholder') }}" autocomplete="tel">@error('phone')<small class="text-red-600">{{ $message }}</small>@enderror</label>
                        </div>
                    </section>
                    <section>
                        <h2 class="mb-3 flex items-center gap-2 font-black text-gray-900"><span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-800">2</span> {{ __('mill_prices.form.market_section') }}</h2>
                        <div class="grid gap-4 sm:grid-cols-2" x-data="{ selectedRegion: @js(old('governorate', '')), selectedSouk: @js(old('souk_name', '')), souks: @js($souks) }">
                            <label class="text-sm font-bold">{{ __('mill_prices.form.governorate') }}
                                <select required name="governorate" x-model="selectedRegion" @change="selectedSouk = ''" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal">
                                    <option value="">{{ __('mill_prices.form.choose_governorate') }}</option>
                                    @foreach($regions as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                                </select>
                                @error('governorate')<small class="text-red-600">{{ $message }}</small>@enderror
                            </label>
                            <label class="text-sm font-bold">{{ __('mill_prices.form.souk') }}
                                <select required name="souk_name" x-model="selectedSouk" :disabled="!selectedRegion" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal disabled:cursor-not-allowed disabled:bg-gray-100">
                                    <option value="">{{ __('mill_prices.form.choose_souk') }}</option>
                                    <template x-for="(label, code) in (souks[selectedRegion] || {})" :key="code"><option :value="code" x-text="label"></option></template>
                                </select>
                                @error('souk_name')<small class="text-red-600">{{ $message }}</small>@enderror
                            </label>
                            <label class="text-sm font-bold">{{ __('mill_prices.form.variety') }}<input required name="variety" value="{{ old('variety') }}" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal" placeholder="{{ __('mill_prices.form.variety_placeholder') }}"></label>
                            <label class="text-sm font-bold">{{ __('mill_prices.form.quality') }}
                                <select name="quality" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 font-normal">
                                    <option value="">{{ __('mill_prices.form.choose_quality') }}</option>
                                    @foreach($qualities as $code => $label)<option value="{{ $code }}" @selected(old('quality') === $code)>{{ $label }}</option>@endforeach
                                </select>
                                @error('quality')<small class="text-red-600">{{ $message }}</small>@enderror
                            </label>
                        </div>
                    </section>
                    <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 sm:p-5">
                        <h2 class="mb-3 flex items-center gap-2 font-black text-gray-900"><span class="grid h-8 w-8 place-items-center rounded-xl bg-amber-100 text-amber-900">3</span> {{ __('mill_prices.form.price_section') }}</h2>
                        <div class="grid items-end gap-4 sm:grid-cols-[1fr,140px]">
                            <label class="text-sm font-bold">{{ __('mill_prices.form.price') }}<input required name="price" type="number" min="0.001" step="0.001" value="{{ old('price') }}" class="mt-1.5 w-full rounded-xl border-gray-300 p-3 text-xl font-black" placeholder="{{ __('mill_prices.form.price_placeholder') }}">@error('price')<small class="text-red-600">{{ $message }}</small>@enderror</label>
                            <label class="text-sm font-bold">{{ __('mill_prices.form.unit') }}
                                <select name="unit" class="mt-1.5 w-full rounded-xl border-gray-300 p-3"><option value="kg" @selected(old('unit','kg') === 'kg')>{{ __('mill_prices.form.kg') }}</option><option value="ton" @selected(old('unit') === 'ton')>{{ __('mill_prices.form.ton') }}</option></select>
                            </label>
                        </div>
                        @error('price')<small class="text-red-600">{{ $message }}</small>@enderror
                    </section>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 text-sm"><input type="checkbox" name="display_mill_name" value="1" @checked(old('display_mill_name')) class="mt-1 rounded border-gray-300 text-emerald-700"><span><strong>{{ __('mill_prices.form.consent') }}</strong><span class="mt-1 block text-xs text-gray-500">{{ __('mill_prices.form.anonymous') }}</span></span></label>
                    <p class="text-xs leading-5 text-gray-500">{{ __('mill_prices.form.verification') }}</p>
                    <button class="w-full rounded-2xl bg-gradient-to-l from-[#0c6b44] to-[#234d29] px-5 py-4 font-black text-white shadow-lg transition hover:brightness-110">{{ __('mill_prices.form.submit') }}</button>
                </form>
            </div>
        </div>
        <p class="mt-4 text-center text-xs text-gray-500">{{ __('mill_prices.form.footer') }}</p>
    </div>
</main>
@endsection
