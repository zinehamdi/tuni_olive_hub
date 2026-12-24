@extends('layouts.app')

@section('title', __('prices_admin.page_title'))

@section('content')
<main class="mx-auto max-w-4xl px-4 py-8 sm:px-6" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold text-emerald-800 hover:underline">← {{ __('prices_admin.back_dashboard') }}</a>
    <div class="mt-4 overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-xl">
        <header class="bg-gradient-to-l from-[#102719] to-[#28613b] p-6 text-white sm:p-8">
            <span class="text-3xl">🧮</span>
            <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ __('prices_admin.page_title') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-white/80">{{ __('prices_admin.page_description') }}</p>
        </header>

        <form action="{{ route('admin.prices.calculator-settings.update') }}" method="POST" class="space-y-6 p-5 sm:p-8">
            @csrf
            @method('PUT')
            @if(session('success'))
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-900">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">{{ __('prices_admin.fix_errors') }}</div>
            @endif

            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                <input type="checkbox" name="enabled" value="1" @checked($settings['enabled']) class="mt-1 h-5 w-5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                <span><strong class="block text-gray-900">{{ __('prices_admin.enabled_label') }}</strong><small class="mt-1 block text-gray-600">{{ __('prices_admin.enabled_help') }}</small></span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach([
                    'galba_kg' => ['min' => '1', 'max' => '50', 'step' => '0.1'],
                    'crop_galba' => ['min' => '1', 'max' => '100000', 'step' => '1'],
                    'baz_price' => ['min' => '0', 'max' => '1000', 'step' => '0.001'],
                    'yield_galba' => ['min' => '0', 'max' => '14', 'step' => '0.01'],
                    'harvest_galba' => ['min' => '0', 'max' => '1000', 'step' => '0.001'],
                    'millimes_per_kg' => ['min' => '0', 'max' => '100000', 'step' => '1'],
                ] as $field => $limits)
                    <label class="block rounded-2xl border border-gray-200 p-4">
                        <span class="mb-2 block text-sm font-black text-gray-800">{{ __('prices_admin.fields.' . $field) }}</span>
                        <input type="number" name="{{ $field }}" value="{{ old($field, $settings[$field]) }}" min="{{ $limits['min'] }}" max="{{ $limits['max'] }}" step="{{ $limits['step'] }}" required class="w-full rounded-xl border-gray-300 text-lg font-bold focus:border-emerald-700 focus:ring-emerald-700">
                        @error($field)<small class="mt-2 block text-red-700">{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </div>

            <p class="rounded-xl bg-gray-50 p-4 text-sm leading-6 text-gray-600">{{ __('prices_admin.baz_help') }}</p>
            <button class="w-full rounded-xl bg-emerald-800 px-6 py-3 font-black text-white shadow-lg transition hover:bg-emerald-700 sm:w-auto">{{ __('prices_admin.save') }}</button>
        </form>
    </div>
</main>
@endsection
