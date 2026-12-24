@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $dir = $isRtl ? 'rtl' : 'ltr';
    $textAlign = $isRtl ? 'text-right' : 'text-left';

    $pageTitle = match($locale) {
        'ar' => 'الخدمات الرقمية وباقات نمو قطاع زيت الزيتون | منصة زين توب',
        'fr' => 'Services Numériques & Croissance Oléicole | ZinToop',
        default => 'Digital Services & Olive Oil Growth Solutions | ZinToop',
    };
    $pageDesc = match($locale) {
        'ar' => 'حلول رقمية وتسويقية وتقنية متكاملة لمنتجي ومصدري ومعاصر زيت الزيتون في تونس: تصميم مواقع، متاجر تصدير، تطبيقات، تسويق رقمي واستشارات.',
        'fr' => 'Solutions digitales, marketing et techniques pour les producteurs, moulins et exportateurs d\'huile d\'olive en Tunisie.',
        default => 'Comprehensive digital, marketing, software, and export solutions for olive oil producers, mills, and exporters.',
    };

    // Quick appointment presets formatted in server timezone
    $slotTomorrowMorning = now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
    $slotTomorrowAfternoon = now()->addDay()->setTime(15, 0)->format('Y-m-d\TH:i');
    $slotTwoDaysMorning = now()->addDays(2)->setTime(10, 0)->format('Y-m-d\TH:i');

    $authUser = auth()->user();
@endphp

@section('title', $pageTitle)
@section('description', $pageDesc)

@section('content')

<div x-data="{
    activeCategory: 'all',
    annual: false,
    modalOpen: false,
    proModalOpen: @js($errors->has('receipt') || $errors->has('contact_phone') || $errors->has('bank_reference') || $errors->has('plan')),
    proPlan: @js(old('plan', 'monthly')),
    bookingSuccess: false,
    submitting: false,
    errorMessage: '',
    whatsappUrl: 'https://wa.me/21625777926',
    bookedId: null,
    bookedDate: '',
    activeServiceId: '',
    activeServiceName: '',
    activeServiceCategory: '',
    activeServicePrice: 0,
    activeServiceCycle: 'monthly',
    activeServiceIcon: '📦',
    formName: @js($authUser?->name ?? ''),
    formPhone: @js($authUser?->phone ?? ''),
    formEmail: @js($authUser?->email ?? ''),
    formAppointmentDate: @js($slotTomorrowMorning),
    formBusinessInfo: '',
    selectedSlot: 'tomorrow_morning',

    formatPrice(baseWeeklyPrice, isRecurring = true) {
        const base = Number(baseWeeklyPrice) || 0;
        if (!isRecurring || !this.annual) {
            return Math.round(base);
        }
        return Math.round(base * 0.8);
    },

    selectPreset(preset, value) {
        this.selectedSlot = preset;
        this.formAppointmentDate = value;
    },

    openModal({ id = '', name = '', category = '', price = 0, cycle = 'monthly', icon = '🚀' }) {
        this.activeServiceId = id ? String(id) : '';
        this.activeServiceName = name;
        this.activeServiceCategory = category;
        this.activeServicePrice = Number(price) || 0;
        this.activeServiceCycle = cycle;
        this.activeServiceIcon = icon;
        this.bookingSuccess = false;
        this.errorMessage = '';
        this.modalOpen = true;

        // Track click in backend analytics (+ immediate email if user is signed in)
        fetch('{{ route('services.track_click') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                service_id: id || null,
                service_name: name,
                service_category: category,
                service_price: this.activeServicePrice,
                billing_cycle: cycle
            })
        }).catch(() => {});

        if (typeof fbq !== 'undefined') {
            fbq('track', 'AddToCart', {
                content_name: name,
                content_category: category,
                value: this.activeServicePrice,
                currency: 'TND'
            });
        }
    },

    closeModal() {
        this.modalOpen = false;
    },

    async submitBooking() {
        if (this.submitting) return;
        this.errorMessage = '';
        if (!this.formName.trim() || !this.formPhone.trim()) {
            this.errorMessage = @js($locale === 'ar' ? 'الرجاء إدخال الاسم ورقم الهاتف للتواصل.' : ($locale === 'fr' ? 'Veuillez saisir votre nom et numéro de téléphone.' : 'Please enter your name and phone number.'));
            return;
        }

        this.submitting = true;
        try {
            const response = await fetch('{{ route('services.book') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    service_id: this.activeServiceId || null,
                    service_name: this.activeServiceName,
                    service_category: this.activeServiceCategory,
                    service_price: this.activeServicePrice,
                    billing_cycle: this.activeServiceCycle,
                    name: this.formName.trim(),
                    phone: this.formPhone.trim(),
                    email: this.formEmail.trim() || null,
                    appointment_date: this.formAppointmentDate ? this.formAppointmentDate.replace('T', ' ') : null,
                    business_info: this.formBusinessInfo.trim() || null
                })
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                this.errorMessage = firstErr || data.message || @js(__('An error occurred. Please try again.'));
                return;
            }

            this.bookedId = data.appointment_id;
            this.bookedDate = data.appointment_date || '';
            this.whatsappUrl = data.whatsapp_url || 'https://wa.me/21625777926';
            this.bookingSuccess = true;

            if (typeof fbq !== 'undefined') {
                fbq('track', 'Schedule', { content_name: this.activeServiceName, value: this.activeServicePrice, currency: 'TND' });
                fbq('track', 'Lead', { content_name: this.activeServiceName, value: this.activeServicePrice, currency: 'TND' });
            }
        } catch (err) {
            this.errorMessage = @js($locale === 'ar' ? 'تعذر الاتصال بالخادم، يرجى المحاولة أو مراسلتنا عبر واتساب.' : 'Connection error, please try again or contact us on WhatsApp.');
        } finally {
            this.submitting = false;
        }
    }
}" @keydown.escape.window="closeModal()" dir="{{ $dir }}">
<section class="max-w-7xl mx-auto px-4 py-10 space-y-8">
    <div class="relative isolate overflow-hidden rounded-[2rem] border border-[#d8c078]/40 bg-gradient-to-br from-[#07170d] via-[#123821] to-[#1a432a] p-6 text-white shadow-[0_28px_70px_-35px_rgba(12,26,15,.8)] sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -right-20 -top-24 -z-10 h-72 w-72 rounded-full bg-[#c8a356]/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/4 -z-10 h-80 w-80 rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="grid gap-7 lg:grid-cols-[1.2fr_.8fr] lg:items-center">
        <div class="relative z-10">
        <p class="inline-flex items-center gap-2 rounded-full border border-[#d7b768]/35 bg-white/5 px-3.5 py-2 text-xs font-black uppercase tracking-[.18em] text-[#e9d18d]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.8 14.8 8l5.8.9-4.2 4.1 1 5.8-5.2-2.8L7 18.8l1-5.8-4.2-4.1L9.6 8 12 2.8Z" fill="currentColor"/><path d="M8 21h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>ZinToop Pro</p>
        <h2 class="mt-4 text-2xl font-black leading-tight sm:text-3xl">{{ __('pro.membership_title') }}</h2>
        <p class="mt-3 max-w-2xl text-sm leading-7 text-white/75">{{ __('pro.benefits') }}</p>
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach(['monthly' => 39, 'annual' => 390] as $plan => $amount)
                <button type="button" @click="proPlan = @js($plan); proModalOpen = true" class="group relative overflow-hidden rounded-2xl border border-white/60 bg-gradient-to-br from-white to-[#f5f3e9] p-4 text-start text-gray-900 shadow-lg transition duration-300 hover:-translate-y-1 hover:border-[#d2b45f] hover:shadow-2xl sm:p-5">
                    <div class="absolute -end-5 -top-6 h-24 w-24 rounded-full bg-[#c8a356]/10 transition group-hover:scale-125"></div>
                    <div class="relative flex items-center gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-[#143d26] to-[#2c6a3f] text-[#e8cc78] shadow-md">
                            @if($plan === 'annual')
                                <svg class="h-7 w-7" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 3 19.5 10l7.7 1.1-5.6 5.5 1.3 7.7-6.9-3.6-6.9 3.6 1.3-7.7-5.6-5.5L12.5 10 16 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8 28h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            @else
                                <svg class="h-7 w-7" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect x="5" y="7" width="22" height="21" rx="4" stroke="currentColor" stroke-width="1.8"/><path d="M10 4v6m12-6v6M5 13h22m-16 5h4m4 0h3m-11 5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            @endif
                        </span>
                        <span class="min-w-0"><span class="block text-base font-black">{{ $plan === 'annual' ? __('pro.annual') : __('pro.monthly') }}</span><span class="mt-1 block text-xs font-medium text-gray-500">{{ $plan === 'annual' ? __('pro.per_year') : __('pro.per_month') }} · {{ __('Bank Transfer') }}</span></span>
                    </div>
                    <div class="relative mt-4 flex items-end justify-between gap-3 border-t border-gray-200 pt-3">
                        <span class="text-2xl font-black tracking-tight text-[#173924]">{{ $amount }} <span class="text-xs font-bold text-gray-500">TND</span></span>
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-[#173924] px-3 py-2 text-xs font-black text-white transition group-hover:bg-[#6A8F3B]">{{ __('pro.request') }} <span aria-hidden="true">←</span></span>
                    </div>
                </button>
            @endforeach
        </div>
        </div>
        <div class="relative mx-auto w-full max-w-sm" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-[#d9c276]/20"></div><div class="absolute inset-14 rounded-full border border-dashed border-[#d9c276]/25"></div>
            <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-60" viewBox="0 0 360 280" fill="none" aria-hidden="true">
                <!-- Premium olive oil trademark bottle -->
                <path d="M76 102h26v15l9 12v61c0 8-6 14-14 14H81c-8 0-14-6-14-14v-61l9-12v-15Z" stroke="#e4d18d" stroke-opacity=".42" stroke-width="2.5"/>
                <path d="M82 102h14m-11-8h8m-22 69h38v26H71z" stroke="#e4d18d" stroke-opacity=".42" stroke-width="2"/>
                <path d="M90 169c-12-1-16-8-14-15 9 0 15 5 14 15Zm3 0c11-1 15-8 13-15-9 0-15 5-13 15Z" fill="#a7c779" fill-opacity=".35"/>
                <!-- Export route, globe and small plane -->
                <circle cx="278" cy="173" r="32" stroke="#d7e6c5" stroke-opacity=".3" stroke-width="2"/>
                <path d="M246 173h64m-32-32c-17 16-17 48 0 64m0-64c17 16 17 48 0 64m-22-53h44m-44 42h44" stroke="#d7e6c5" stroke-opacity=".28" stroke-width="1.5"/>
                <path d="M136 206c30 14 54 10 80-3 21-11 31-14 48-16" stroke="#e2cf84" stroke-opacity=".42" stroke-width="2" stroke-dasharray="5 6"/>
                <path d="m221 191 13-5-5 13m25-23 12 11-16 1 4-12Z" stroke="#f1e6be" stroke-opacity=".5" stroke-width="2" stroke-linejoin="round"/>
                <!-- Rising sales / profit signal -->
                <path d="M128 220h102m-91-5v-17h13v17m12 0v-28h13v28m12 0v-41h13v41" stroke="#a6c977" stroke-opacity=".38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="m140 190 22-12 17 3 29-24m-9 1 10-1-1 10" stroke="#d8c078" stroke-opacity=".65" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <!-- Medal and verified mark -->
                <path d="m282 56 13 8 15-2 4 14 12 9-6 13 1 15-15 4-10 11-12-9-15-2-1-15-8-12 9-11 3-15 15 2 10-10Z" fill="#d6b85f" fill-opacity=".25" stroke="#f4df9a" stroke-opacity=".78" stroke-width="2.5" stroke-linejoin="round"/>
                <circle cx="291" cy="91" r="21" fill="#1d5635" stroke="#f4df9a" stroke-width="2.5"/>
                <path d="m280 91 8 8 15-17" stroke="#d9f2c0" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="m278 119-7 24 16-8 13 12 3-27" fill="#d4b65c" fill-opacity=".55" stroke="#f1d58e" stroke-opacity=".7" stroke-width="2" stroke-linejoin="round"/>
            </svg>
            <svg class="relative z-10 mx-auto h-36 w-full drop-shadow-[0_25px_35px_rgba(0,0,0,.28)] sm:h-48 lg:h-64" viewBox="0 0 360 280" fill="none">
                <ellipse cx="181" cy="250" rx="116" ry="16" fill="#07140B" fill-opacity=".55"/>
                <path d="M180 234V112m0 67-52-42m52 72 55-48m-55-41 38-38" stroke="#d2b565" stroke-width="7" stroke-linecap="round"/>
                <path d="M174 119c-48-3-68-30-61-62 39 0 70 20 66 61Zm15 23c47-3 67-31 59-61-39 2-68 22-63 61Zm-12 33c-45-4-61-29-54-57 36 0 62 19 59 57Zm17-66c-5-38 17-62 47-66 7 31-11 57-47 66Z" fill="#73a34b" stroke="#a5c86e" stroke-width="2"/>
                <path d="M72 226h214" stroke="#d4bd78" stroke-opacity=".45" stroke-width="2" stroke-linecap="round"/>
                <path d="m282 75 8 16 18 3-13 12 3 18-16-8-16 8 3-18-13-12 18-3 8-16Z" fill="#d7b768" stroke="#fff0bd" stroke-width="2"/>
                <circle cx="80" cy="97" r="4" fill="#d7b768"/><circle cx="285" cy="166" r="3" fill="#e3d399"/><circle cx="104" cy="177" r="3" fill="#e3d399"/>
                <path d="M111 214c14-11 23-12 37-8m64 8c14-11 23-12 37-8" stroke="#9ac16a" stroke-width="4" stroke-linecap="round"/>
            </svg>
        </div>
        </div>
    </div>

    <div x-show="proModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4" @click.self="proModalOpen = false">
        <div x-transition class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="pro-request-title">
            <button type="button" @click="proModalOpen = false" class="absolute right-4 top-4 rounded-full bg-gray-100 px-3 py-1 text-xl" aria-label="Close">×</button>
            <h3 id="pro-request-title" class="pr-10 text-xl font-black text-gray-900">{{ __('pro.modal_title') }}</h3>
            <p class="mt-1 text-sm text-gray-600">{{ __('pro.modal_intro') }}</p>
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-gray-800">
                <p class="font-black">{{ __('pro.bank_details') }}</p>
                <dl class="mt-2 grid grid-cols-[auto,1fr] gap-x-3 gap-y-1 text-xs sm:text-sm">
                    <dt class="font-bold">{{ __('pro.beneficiary') }}</dt><dd>STE EZZINE TUNISIAN OLIVE OIL PLATF</dd>
                    <dt class="font-bold">{{ __('pro.rib') }}</dt><dd dir="ltr" class="select-all">25058000000161024768</dd>
                    <dt class="font-bold">{{ __('pro.iban') }}</dt><dd dir="ltr" class="select-all">TN5925058000000161024768</dd>
                    <dt class="font-bold">{{ __('pro.bic') }}</dt><dd dir="ltr" class="select-all">BZITTNTT</dd>
                </dl>
            </div>
            @auth
                <form method="POST" action="{{ route('pro-membership.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="plan" :value="proPlan">
                    <p class="rounded-lg bg-gray-50 p-3 text-sm font-bold" x-text="proPlan === 'annual' ? @js(__('pro.annual') . ' · 390 TND') : @js(__('pro.monthly') . ' · 39 TND')"></p>
                    <label class="block text-xs font-bold">{{ __('pro.phone') }}</label>
                    <input required name="contact_phone" type="tel" value="{{ old('contact_phone', $authUser?->phone ?? '') }}" class="w-full rounded-xl border border-gray-300 p-3" autocomplete="tel">
                    @error('contact_phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <label class="block text-xs font-bold">{{ __('pro.reference') }}</label>
                    <input name="bank_reference" value="{{ old('bank_reference') }}" class="w-full rounded-xl border border-gray-300 p-3">
                    @error('bank_reference')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <label class="block text-xs font-bold">{{ __('pro.receipt') }}</label>
                    <input required type="file" name="receipt" accept="image/*,.pdf,application/pdf" class="block w-full rounded-xl border border-gray-300 p-3 text-sm">
                    @error('receipt')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="w-full rounded-xl bg-[#6A8F3B] px-4 py-3 font-bold text-white">{{ __('pro.submit') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="mt-4 block rounded-xl bg-[#6A8F3B] px-4 py-3 text-center font-bold text-white">{{ __('pro.login') }}</a>
            @endauth
        </div>
    </div>

    @if(session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900">{{ session('status') }}</div>@endif

    <div class="grid gap-5 md:grid-cols-3">
        @foreach([
            ['🎥', __('pro.media_filming'), __('pro.media_filming_price')],
            ['✂️', __('pro.media_reel'), __('pro.media_reel_price')],
            ['📱', __('pro.media_management'), __('pro.media_management_price')],
        ] as [$icon, $name, $price])
            <button type="button" @click="openModal({name: @js($name), category: 'Media Services', price: 0, cycle: 'custom', icon: @js($icon)})" class="group overflow-hidden rounded-[1.6rem] border border-gray-200 bg-white text-start shadow-[0_12px_36px_-24px_rgba(12,26,15,.55)] transition duration-300 hover:-translate-y-1 hover:border-[#6A8F3B]/50 hover:shadow-xl">
                <span class="relative flex h-40 items-center justify-center overflow-hidden bg-gradient-to-br from-[#0b1d11] via-[#173a24] to-[#244a2d]">
                    <span class="absolute -left-8 -top-10 h-36 w-36 rounded-full bg-[#c8a356]/15 blur-2xl"></span><span class="absolute -bottom-16 -right-8 h-40 w-40 rounded-full bg-[#6a8f3b]/25 blur-2xl"></span>
                    <svg class="relative h-32 w-40 text-[#e4ca7d] transition duration-500 group-hover:scale-110" viewBox="0 0 160 128" fill="none" aria-hidden="true">
                        @if($loop->index === 0)
                            <rect x="31" y="39" width="83" height="57" rx="12" stroke="currentColor" stroke-width="4"/><path d="m114 55 23-14v43l-23-14V55Z" fill="#6A8F3B" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><circle cx="72" cy="67" r="18" stroke="currentColor" stroke-width="4"/><circle cx="72" cy="67" r="9" fill="#6A8F3B"/><path d="M44 31h23m-39 79h93" stroke="#a6c56e" stroke-width="3" stroke-linecap="round"/>
                        @elseif($loop->index === 1)
                            <rect x="51" y="24" width="58" height="80" rx="9" stroke="currentColor" stroke-width="3"/><path d="M59 42h42v29H59z" fill="#6A8F3B" fill-opacity=".45" stroke="#a6c56e" stroke-width="2"/><path d="m75 48 17 9-17 9V48Z" fill="currentColor"/><path d="M62 83h36m-26 9h16" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M31 51v28m98-28v28" stroke="#a6c56e" stroke-width="3" stroke-linecap="round"/>
                        @else
                            <rect x="55" y="20" width="50" height="88" rx="10" stroke="currentColor" stroke-width="3"/><path d="M66 36h28m-28 56h28" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><rect x="64" y="44" width="32" height="35" rx="6" fill="#6A8F3B" fill-opacity=".45" stroke="#a6c56e" stroke-width="2"/><path d="M71 66v-8l6 4 6-9 7 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="80" cy="99" r="2" fill="currentColor"/><path d="m35 44 6 6 11-14m60 51 6 6 11-14" stroke="#a6c56e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        @endif
                    </svg>
                    <span class="absolute end-4 top-4 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[10px] font-black text-white/90">{{ $locale === 'ar' ? 'خدمات إعلامية' : ($locale === 'fr' ? 'Services média' : 'Media Services') }}</span>
                </span>
                <span class="flex min-h-[164px] flex-col p-5">
                    <span class="flex items-start gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#eef4e8] text-xl">{{ $icon }}</span><span class="pt-1 text-base font-black leading-6 text-[#173924]">{{ $name }}</span></span>
                    <span class="mt-4 text-sm font-bold text-[#6A8F3B]">{{ $price }}</span>
                    <span class="mt-auto inline-flex items-center gap-2 pt-5 text-xs font-black text-gray-600 transition group-hover:text-[#173924]">{{ __('Request a quote') }} <span aria-hidden="true">←</span></span>
                </span>
            </button>
        @endforeach
    </div>
</section>


<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-16 space-y-10">

    {{-- ─── 1. HERO BANNER WITH INSTANT CONSULTATION CTA ─── --}}
    <div class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-[#0C1A0F] via-[#142E18] to-[#0B190E] border border-[#C8A356]/35 shadow-2xl p-6 sm:p-10 {{ $textAlign }}">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(200,163,86,0.22)_0%,transparent_60%)] pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-[#6A8F3B]/20 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#C8A356]/20 text-[#F5E5C0] border border-[#C8A356]/40 backdrop-blur-md mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ $locale === 'ar' ? 'الخدمات الرقمية وحلول النمو من ZinToop' : __('Olive Oil Growth & Tech Solutions') }}
                </span>
                <h1 class="text-2xl sm:text-4xl font-black text-white leading-tight tracking-tight">
                    @if($locale === 'ar')
                        خدمات رقمية احترافية <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#8dc04c] to-[#C8A356]">تضاعف مبيعاتك وصادراتك</span>
                    @elseif($locale === 'fr')
                        Services Numériques pour <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#8dc04c] to-[#C8A356]">Booster Vos Ventes & Exports</span>
                    @else
                        Digital Services to <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#8dc04c] to-[#C8A356]">Scale Your Sales & Exports</span>
                    @endif
                </h1>
                <p class="text-xs sm:text-sm text-gray-300 mt-3 max-w-2xl leading-relaxed">
                    {{ $locale === 'ar'
                        ? 'اختر الخدمة المناسبة لنشاطك (تسويق رقمي، موقع ويب أو متجر إلكتروني، تطبيق جوال، أو استشارات تصدير) واحجز موعدك مباشرة في 15 ثانية.'
                        : __('Increase your profits, expand your customer base, and build a premium local and international presence.') }}
                </p>

                <!-- Value Trust Pills -->
                <div class="flex flex-wrap gap-2 mt-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white/10 text-gray-200 text-[11px] font-semibold border border-white/10">
                        ⚡ {{ $locale === 'ar' ? 'حجز موعد في 15 ثانية' : ($locale === 'fr' ? 'Réservation en 15 sec' : '15-sec Booking') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white/10 text-gray-200 text-[11px] font-semibold border border-white/10">
                        📩 {{ $locale === 'ar' ? 'تواصل فوري عبر البريد وواتساب' : ($locale === 'fr' ? 'Suivi instantané Email & WhatsApp' : 'Instant Email & WhatsApp Follow-up') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white/10 text-gray-200 text-[11px] font-semibold border border-white/10">
                        🫒 {{ $locale === 'ar' ? 'حلول مخصصة لقطاع زيت الزيتون' : ($locale === 'fr' ? '100% Spécialisé Oléiculture' : '100% Olive Sector Focused') }}
                    </span>
                </div>
            </div>

            <!-- Hero Quick Action Card -->
            <div class="shrink-0 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-5 w-full lg:w-80 text-center space-y-3">
                <div class="text-xs font-bold text-[#F5E5C0]">
                    {{ $locale === 'ar' ? 'محتاج استشارة سريعة قبل الاختيار؟' : ($locale === 'fr' ? 'Besoin d’un conseil rapide ?' : 'Need a quick consultation first?') }}
                </div>
                <button type="button"
                        @click="openModal({
                            id: '',
                            name: @js($locale === 'ar' ? 'استشارة رقمية ومشروع مخصص' : ($locale === 'fr' ? 'Consultation Digitale Gratuite' : 'Free Digital Consultation')),
                            category: @js($locale === 'ar' ? 'استشارة سريعة' : 'Quick Consultation'),
                            price: 0,
                            cycle: 'custom',
                            icon: '📞'
                        })"
                        class="w-full py-3 px-4 bg-gradient-to-r from-[#C8A356] to-amber-500 hover:from-amber-400 hover:to-[#C8A356] text-[#0C1A0F] font-black text-sm rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 cursor-pointer flex items-center justify-center gap-2">
                    <span>📅</span>
                    <span>{{ $locale === 'ar' ? 'احجز مكالمة مجانية الآن' : ($locale === 'fr' ? 'Réserver un Appel Gratuit' : 'Book a Free Call Now') }}</span>
                </button>
                <a href="#tabouiz-calculator" class="inline-flex items-center justify-center gap-1.5 text-[11px] text-emerald-300 hover:text-emerald-200 font-semibold transition">
                    <span>🧮</span>
                    <span>{{ $locale === 'ar' ? 'أو جرّب حاسبة أرباح التبويز مجاناً' : __('Tunisian Tabouiz Profit Calculator') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ─── ALERT MESSAGE (NON-AJAX FALLBACK) ─── --}}
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl flex items-center justify-between shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="text-xl">✅</span>
                <span class="font-bold text-sm">{{ session('success') }}</span>
            </div>
            <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-800 p-1">✕</button>
        </div>
    @endif

    {{-- ─── 2. FILTER TABS & BILLING TOGGLE BAR ─── --}}
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white border border-gray-100 rounded-2xl p-3 shadow-sm">
        <!-- Category Pills -->
        <div class="flex flex-wrap items-center justify-center gap-2">
            <button type="button" @click="activeCategory = 'all'"
                :class="activeCategory === 'all' ? 'bg-[#0C1A0F] text-white shadow-md' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                ✨ {{ $locale === 'ar' ? 'كل الخدمات' : ($locale === 'fr' ? 'Tous les services' : 'All Services') }}
            </button>
            <button type="button" @click="activeCategory = 'marketing'"
                :class="activeCategory === 'marketing' ? 'bg-[#6A8F3B] text-white shadow-md' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                📣 {{ __('Digital Marketing') }}
            </button>
            <button type="button" @click="activeCategory = 'development'"
                :class="activeCategory === 'development' ? 'bg-blue-600 text-white shadow-md' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                ⚙️ {{ __('Technical Development') }}
            </button>
            <button type="button" @click="activeCategory = 'agriculture'"
                :class="activeCategory === 'agriculture' ? 'bg-emerald-700 text-white shadow-md' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                🌿 {{ $locale === 'ar' ? 'خدمات فلاحية' : ($locale === 'fr' ? 'Services agricoles' : 'Farm Services') }}
            </button>
            <button type="button" @click="activeCategory = 'consulting'"
                :class="activeCategory === 'consulting' ? 'bg-emerald-600 text-white shadow-md' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                ⚖️ {{ __('Consulting & Export Services') }}
            </button>
        </div>

        <!-- Working Billing Toggle (Controls Marketing Packages Live) -->
        <div class="inline-flex items-center gap-1.5 bg-gray-100 rounded-xl p-1 shrink-0">
            <button type="button" @click="annual = false"
                :class="!annual ? 'bg-[#6A8F3B] text-white shadow' : 'text-gray-600 hover:text-gray-900'"
                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                {{ $locale === 'ar' ? 'دفع دوري' : __('Monthly') }}
            </button>
            <button type="button" @click="annual = true"
                :class="annual ? 'bg-[#6A8F3B] text-white shadow' : 'text-gray-600 hover:text-gray-900'"
                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                {{ __('Annual') }}
                <span class="px-1.5 py-0.5 bg-[#C8A356] text-[#0C1A0F] text-[10px] font-black rounded-full">-20%</span>
            </button>
        </div>
    </div>

    {{-- ─── 3. SECTION 1: DIGITAL MARKETING ─── --}}
    <section x-show="activeCategory === 'all' || activeCategory === 'marketing'" x-transition class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-[#C8A356] to-amber-600 shadow-lg shrink-0">
                <span class="text-xl">📣</span>
            </div>
            <div>
                <h2 class="text-xl font-black text-[#1B2A1B]">{{ __('Digital Marketing') }}</h2>
                <p class="text-gray-500 text-xs">{{ __('Strong online presence') }} — {{ $locale === 'ar' ? 'انقر على أي باقة لحجز موعد فوري' : ($locale === 'fr' ? 'Cliquez pour réserver instantanément' : 'Click any package to book instantly') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            @php
                $marketingServices = \App\Models\MarketingService::all();
            @endphp
            @foreach($marketingServices as $service)
            @php
                $sName = match($locale) {
                    'ar' => $service->title_ar,
                    'fr' => $service->title_fr ?: $service->title_en,
                    default => $service->title_en,
                };
                $sResults = match($locale) {
                    'ar' => $service->results_ar,
                    'fr' => $service->results_fr ?: $service->results_en,
                    default => $service->results_en,
                };
                $basePrice = (float) $service->price_tnd_weekly;
                $isOneTime = ($service->id == 5);
            @endphp
            <div class="group bg-white border border-gray-200 hover:border-[#6A8F3B]/50 shadow-sm hover:shadow-xl rounded-2xl hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden {{ $textAlign }} cursor-pointer"
                 @click="openModal({
                     id: {{ $service->id }},
                     name: @js($sName),
                     category: @js(__('Digital Marketing')),
                     price: formatPrice({{ $basePrice }}, {{ $isOneTime ? 'false' : 'true' }}),
                     cycle: {{ $isOneTime ? "'one_time'" : "(annual ? 'annual' : 'monthly')" }},
                     icon: @js($service->icon_url ?: '📣')
                 })">

                @php
                    $visualKey = in_array((int) $service->id, [1, 2, 3, 4, 5], true) ? 'mkt_' . $service->id : 'mkt_1';
                @endphp
                <div class="bg-[#0C1A0F] text-white px-4 py-2 flex items-center justify-between text-[11px] font-semibold shrink-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[#a8d060] font-black">{{ __('Marketing') }}</span>
                        <span>📣</span>
                    </div>
                    <span class="text-sm">{{ $service->icon_url ?: '📣' }}</span>
                </div>
                <x-service-visual :type="$visualKey" :locale="$locale" />

                <div class="p-4 flex flex-col flex-grow space-y-3">
                    <h3 class="font-bold text-gray-900 text-sm leading-snug line-clamp-2 min-h-[2.5rem]">
                        {{ $sName }}
                    </h3>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex-grow">
                        <p class="text-[10px] text-[#6A8F3B] font-bold mb-1">{{ __('Expected Results:') }}</p>
                        <p class="text-gray-700 text-[11px] leading-relaxed font-medium line-clamp-3">
                            {{ $sResults }}
                        </p>
                    </div>

                    <div class="bg-amber-50/60 border border-amber-200/60 rounded-xl p-3 text-center shrink-0">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-gray-600 mb-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#6A8F3B]"></span>
                            {{ __('Estimated Budget') }}
                        </span>
                        <div class="text-lg font-black text-[#b88b32] tracking-tight flex items-baseline justify-center gap-1">
                            <span x-text="formatPrice({{ $basePrice }}, {{ $isOneTime ? 'false' : 'true' }})">{{ number_format($basePrice, 0) }}</span>
                            <span class="text-[11px] font-semibold text-gray-600">
                                {{ $service->currency }}
                                @if($isOneTime)
                                    /{{ __('service') }}
                                @else
                                    /{{ __('week') }}
                                @endif
                            </span>
                        </div>
                        @if(!$isOneTime)
                        <div x-show="annual" x-cloak class="text-[10px] font-bold text-emerald-700 mt-0.5">
                            {{ $locale === 'ar' ? 'وفر 20% مع الاشتراك السنوي' : '20% Annual Discount Applied' }}
                        </div>
                        @endif
                    </div>

                    <button type="button" class="w-full py-2.5 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] group-hover:from-[#5a7a2f] group-hover:to-[#476123] text-white text-xs font-bold rounded-xl shadow transition-all flex items-center justify-center gap-1.5 shrink-0">
                        <span>📅</span>
                        <span>{{ __('Book Appointment') }}</span>
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    {{-- ─── 4. SECTION 2: TECHNICAL DEVELOPMENT ─── --}}
    <section x-show="activeCategory === 'all' || activeCategory === 'development'" x-transition class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shrink-0">
                <span class="text-xl">⚙️</span>
            </div>
            <div>
                <h2 class="text-xl font-black text-[#1B2A1B]">{{ __('Technical Development') }}</h2>
                <p class="text-gray-500 text-xs">{{ __('Specialized software solutions') }} — {{ $locale === 'ar' ? 'مواقع، متاجر تصدير، تطبيقات موبايل وأنظمة ERP' : 'Websites, E-commerce, Mobile Apps & ERP' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            @php
            $devPlans = [
                [
                    'visual' => 'dev_web',
                    'icon' => '🌐',
                    'price_num' => 1900,
                    'price' => '1,900',
                    'name_ar' => 'واجهة المعصرة الرقمية',
                    'name_en' => 'Digital Mill Storefront',
                    'name_fr' => 'Site Web de Pressoir',
                    'desc_ar' => 'تصميم موقع ويب مخصص للمزارع والمعاصر لعرض قدراتها وإنتاجها.',
                    'desc_fr' => 'Site web sur mesure pour présenter votre moulin, domaine et capacités.',
                    'desc_en' => 'Tailored web page for olive mills & farms to display milling capabilities.',
                    'features_ar' => ['تصميم متجاوب للكمبيوتر والموبايل', 'عرض قدرات العصر والتخزين والتعبئة', 'خريطة الموقع لسهولة الوصول', 'لوحة تحكم لتحديث الصور والأسعار', 'تحسين كامل لمحركات البحث SEO'],
                    'features_fr' => ['Design responsive mobile & desktop', 'Présentation des capacités de triturage', 'Intégration Google Maps', 'Espace admin pour photos & tarifs', 'Optimisation SEO locale & export'],
                    'features_en' => ['Fully responsive web design', 'Showcase milling & storage capabilities', 'Google Maps integration for buyers', 'Simple admin panel to update listings', 'Optimized for local & international SEO'],
                ],
                [
                    'visual' => 'dev_export',
                    'icon' => '🛒',
                    'price_num' => 3500,
                    'price' => '3,500',
                    'name_ar' => 'الباقة الرقمية للتصدير',
                    'name_en' => 'Global Exporter Digital Suite',
                    'name_fr' => 'Pack Export Digital',
                    'desc_ar' => 'متجر إلكتروني متكامل للعلامات التجارية موجه للأسواق العالمية والمشترين الدوليين.',
                    'desc_fr' => 'Boutique e-commerce multilingue pour vendre votre huile à l’international.',
                    'desc_en' => 'Complete e-commerce platform built to drive international bulk & bottle sales.',
                    'features_ar' => ['متجر متعدد اللغات والعملات', 'ربط بوابات الدفع الدولية والمحلية', 'إدراج شهادات التحليل المخبري', 'عرض احترافي لقصة العلامة', 'دعم فني مستمر لمدة 3 أشهر'],
                    'features_fr' => ['E-commerce multilingue & multidevises', 'Paiement en ligne local & international', 'Intégration analyses de laboratoire', 'Storytelling de marque premium', 'Support technique 3 mois inclus'],
                    'features_en' => ['Multi-currency & multi-language e-commerce', 'Secure international payment gateways', 'Laboratory test results & certificate embeds', 'Premium branding & heritage storytelling', '3 months continuous tech support'],
                ],
                [
                    'visual' => 'dev_app',
                    'icon' => '📱',
                    'price_num' => 5900,
                    'price' => '5,900',
                    'name_ar' => 'تطبيق الموبايل الخاص',
                    'name_en' => 'ZinToop VIP Brand Mobile App',
                    'name_fr' => 'App Mobile Privée',
                    'desc_ar' => 'تطبيق جوال مخصص لعلامتك التجارية الفاخرة لزيت الزيتون على iOS و Android.',
                    'desc_fr' => 'Application mobile iOS & Android dédiée à votre marque d’huile d’olive.',
                    'desc_en' => 'Custom mobile application for premium olive oil brands on iOS & Android.',
                    'features_ar' => ['تطبيق مبرمج بالكامل باسم علامتك', 'تتبع شحنات المشتري والعقود', 'إشعارات فورية بالعروض والأسعار', 'لوحة تحكم ويب متكاملة', 'صيانة ودعم فني لمدة 6 أشهر'],
                    'features_fr' => ['App native iOS & Android sur mesure', 'Suivi des commandes & expéditions', 'Notifications push tarifs & promos', 'Dashboard web d’administration', 'Maintenance & support 6 mois'],
                    'features_en' => ['Fully customized mobile app build', 'Real-time order & shipment tracking', 'Direct push notifications for new pricing lists', 'Robust web admin dashboard', '6 months full maintenance & tech support'],
                ],
                [
                    'visual' => 'dev_erp',
                    'icon' => '🤖',
                    'price_num' => 2200,
                    'price' => '2,200',
                    'name_ar' => 'نظام إدارة المعصرة والإنتاج (ERP)',
                    'name_en' => 'Olive Supply Chain & ERP System',
                    'name_fr' => 'ERP Pressoir & Gestion',
                    'desc_ar' => 'برمجيات متكاملة لإدارة معاصر زيت الزيتون، المخازن، والعمليات اللوجستية.',
                    'desc_fr' => 'Logiciel de gestion pour moulins : pesée, rendement, cuves et facturation.',
                    'desc_en' => 'Specialized software system to track harvest weights, extraction rates, and tanks.',
                    'features_ar' => ['حساب استلام الزيتون ونسب الاستخلاص', 'تتبع خزانات الزيت والمخزون', 'نظام الفواتير والتقارير المالية', 'تتبع المبيعات وعقود التصدير', 'ربط حي بأسعار ZinToop'],
                    'features_fr' => ['Suivi pesées & taux d’extraction', 'Gestion des citernes et stocks', 'Facturation & rapports financiers', 'Suivi ventes locales & export', 'Connexion directe aux prix ZinToop'],
                    'features_en' => ['Track olive weights & extraction ratios', 'Detailed oil tank & storage tracking', 'Invoicing, financial & tax reporting modules', 'Local sales & shipping contract logging', 'Live API integrations with market price tickers'],
                ],
            ];
            @endphp

            @foreach($devPlans as $plan)
            @php
                $pName = $locale === 'ar' ? $plan['name_ar'] : ($locale === 'fr' ? $plan['name_fr'] : $plan['name_en']);
                $pDesc = $locale === 'ar' ? $plan['desc_ar'] : ($locale === 'fr' ? $plan['desc_fr'] : $plan['desc_en']);
                $pFeatures = $locale === 'ar' ? $plan['features_ar'] : ($locale === 'fr' ? $plan['features_fr'] : $plan['features_en']);
            @endphp
            <div class="group bg-white border border-gray-200 hover:border-blue-500/50 shadow-sm hover:shadow-xl rounded-2xl hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden {{ $textAlign }} cursor-pointer"
                 @click="openModal({
                     id: '',
                     name: @js($pName),
                     category: @js(__('Technical Development')),
                     price: {{ $plan['price_num'] }},
                     cycle: 'one_time',
                     icon: @js($plan['icon'])
                 })">

                <div class="bg-[#0C1A0F] text-white px-4 py-2 flex items-center justify-between text-[11px] font-semibold shrink-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-blue-400 font-black">{{ $locale === 'ar' ? 'تطوير تقني' : ($locale === 'fr' ? 'Développement' : 'Development') }}</span>
                        <span>⚙️</span>
                    </div>
                    <span class="text-sm">{{ $plan['icon'] }}</span>
                </div>
                <x-service-visual :type="$plan['visual']" :locale="$locale" />

                <div class="p-4 flex flex-col flex-grow space-y-3">
                    <h3 class="font-bold text-gray-900 text-sm leading-snug line-clamp-1">{{ $pName }}</h3>
                    <p class="text-gray-500 text-[11px] leading-relaxed line-clamp-2">{{ $pDesc }}</p>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex-grow">
                        <ul class="space-y-1.5 text-[10.5px] text-gray-700 font-medium">
                            @foreach($pFeatures as $f)
                            <li class="flex items-start gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                <span>{{ $f }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-blue-50/50 border border-blue-100 rounded-xl p-3 text-center shrink-0">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-gray-600 mb-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            {{ $locale === 'ar' ? 'سعر المشروع' : ($locale === 'fr' ? 'Prix du Projet' : 'Project Price') }}
                        </span>
                        <div class="text-lg font-black text-[#b88b32] tracking-tight">
                            {{ $plan['price'] }} <span class="text-[11px] font-semibold text-gray-600">TND</span>
                        </div>
                    </div>

                    <button type="button" class="w-full py-2.5 bg-gradient-to-r from-blue-600 to-indigo-700 group-hover:from-blue-700 group-hover:to-indigo-800 text-white text-xs font-bold rounded-xl shadow transition-all flex items-center justify-center gap-1.5 shrink-0">
                        <span>📅</span>
                        <span>{{ $locale === 'ar' ? 'احجز موعد المشروع' : ($locale === 'fr' ? 'Réserver une Consultation' : 'Book Project Call') }}</span>
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    {{-- ─── AGRICULTURAL SERVICES ─── --}}
    <section id="agri-services" x-show="activeCategory === 'all' || activeCategory === 'agriculture'" x-transition class="relative isolate overflow-hidden rounded-[2rem] border border-emerald-100 bg-[#f5f8ef] p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -left-20 -top-20 -z-10 h-80 w-80 rounded-full bg-[#6A8F3B]/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-10 -z-10 h-72 w-72 rounded-full bg-[#C8A356]/20 blur-3xl"></div>
        <div class="mb-8 flex flex-col gap-5 rounded-[1.6rem] bg-gradient-to-l from-[#123a25] via-[#1d5130] to-[#264629] p-6 text-white shadow-xl sm:flex-row sm:items-end sm:justify-between sm:p-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-[#d7b768]/40 bg-white/10 px-3 py-1.5 text-xs font-black text-[#f5d989]"><span class="h-2 w-2 rounded-full bg-[#d7b768] shadow-[0_0_12px_#d7b768]"></span>{{ $locale === 'ar' ? 'من الغراسة للموسم' : ($locale === 'fr' ? 'De la parcelle à la récolte' : 'From grove to harvest') }}</span>
                <h2 class="mt-3 text-2xl font-black sm:text-3xl">{{ $locale === 'ar' ? 'خدمات فلاحية لغراسات الزيتون' : ($locale === 'fr' ? 'Services agricoles pour vos oliveraies' : 'Agricultural services for olive groves') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-white/75">{{ $locale === 'ar' ? 'خدمات ميدانية تتطوّر مع احتياجات الفلاح: من متابعة الأشجار إلى التحضير للموسم.' : ($locale === 'fr' ? 'Des services de terrain qui évoluent avec vos besoins, de l’entretien des arbres à la préparation de la récolte.' : 'Practical field services shaped around your needs, from tree care to harvest preparation.') }}</p>
            </div>
            <span class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-xs font-bold text-white"><svg class="h-5 w-5 text-[#f1d58e]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="9" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>{{ $locale === 'ar' ? 'خدمة حسب موقع غراستك' : ($locale === 'fr' ? 'Selon votre parcelle' : 'Matched to your grove') }}</span>
        </div>

        @php
            $agriculturalServices = [
                ['art' => 'grove', 'icon' => '🌱', 'name' => ['ar' => 'دعم ومتابعة الغراسات', 'fr' => 'Suivi et accompagnement des cultures', 'en' => 'Crop and orchard support'], 'desc' => ['ar' => 'مرافقة فلاحية حسب حالة الأرض والغراسة والموسم.', 'fr' => 'Un accompagnement adapté à votre parcelle et à la saison.', 'en' => 'Practical support tailored to your grove, land, and season.']],
                ['art' => 'harvest', 'icon' => '🫒', 'name' => ['ar' => 'جني الزيتون بالآلات', 'fr' => 'Récolte mécanisée des olives', 'en' => 'Mechanized olive harvesting'], 'desc' => ['ar' => 'تنسيق خدمة الجني بالآلات حسب موقع الغراسة وموعد الموسم.', 'fr' => 'Organisation de la récolte mécanique selon la parcelle et la saison.', 'en' => 'Arrange mechanical harvesting to suit your grove and harvest window.']],
                ['art' => 'prune', 'icon' => '✂️', 'name' => ['ar' => 'تقليم أشجار الزيتون', 'fr' => 'Taille des oliviers', 'en' => 'Olive tree pruning'], 'desc' => ['ar' => 'العناية بشكل الأشجار وتنظيم الغراسة بما يناسب حالتها.', 'fr' => 'Taille et entretien adaptés à l’état et à la densité des arbres.', 'en' => 'Tree care and pruning suited to the condition and density of your grove.']],
                ['art' => 'yield', 'coming_soon' => true, 'icon' => '📊', 'name' => ['ar' => 'تقدير إنتاجية الغراسة', 'fr' => 'Estimation de la production', 'en' => 'Orchard yield estimates'], 'desc' => ['ar' => 'قريبًا: تقييم ميداني يساعدك على تكوين فكرة على الإنتاج قبل الجني.', 'fr' => 'Bientôt : une évaluation de terrain pour mieux anticiper la récolte.', 'en' => 'Coming soon: a field assessment to help estimate your crop before harvest.']],
                ['art' => 'drone', 'coming_soon' => true, 'icon' => '🚁', 'name' => ['ar' => 'إحصاء الأشجار بالدرون', 'fr' => 'Comptage des arbres par drone', 'en' => 'Drone tree counting'], 'desc' => ['ar' => 'قريبًا: مسح الغراسة بالدرون لإحصاء الأشجار وتوثيق توزيعها.', 'fr' => 'Bientôt : cartographie par drone pour compter et localiser les arbres.', 'en' => 'Coming soon: drone mapping to count trees and document their distribution.']],
            ];
        @endphp
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($agriculturalServices as $service)
                @php
                    $serviceName = $service['name'][$locale] ?? $service['name']['en'];
                    $serviceDesc = $service['desc'][$locale] ?? $service['desc']['en'];
                @endphp
                <article class="group flex h-full flex-col overflow-hidden rounded-[1.5rem] border border-[#dce7d4] bg-white text-start shadow-[0_12px_36px_-24px_rgba(21,58,37,.55)] transition duration-300 hover:-translate-y-1 hover:border-[#6A8F3B] hover:shadow-xl">
                    <div class="relative h-40 overflow-hidden bg-gradient-to-br from-[#e4efdc] via-[#f6f1d9] to-[#d4e5d5]">
                        <div class="absolute inset-0 opacity-40" style="background-image:radial-gradient(#6a8f3b 0.8px,transparent 0.8px);background-size:14px 14px"></div>
                        <svg class="absolute -bottom-1 left-0 h-28 w-full text-[#58794b]/35" viewBox="0 0 360 120" fill="none" preserveAspectRatio="none" aria-hidden="true"><path d="M0 70c55-35 100 16 160-10s123-42 200-4v64H0V70Z" fill="currentColor"/><path d="M0 91c70-32 110 22 180-3s117-29 180-4v36H0V91Z" fill="#315a3b" opacity=".35"/></svg>
                        <svg class="absolute inset-0 m-auto h-28 w-32 text-[#1c5433] transition duration-500 group-hover:scale-110" viewBox="0 0 128 112" fill="none" aria-hidden="true">
                            @if($service['art'] === 'grove')
                                <path d="M64 94V45m0 20L40 48m24 31 25-29" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><path d="M62 48C36 47 28 31 31 17c20 0 33 10 31 31Zm5 15c22-1 31-14 29-28-17 0-29 10-29 28Zm-9-15C39 36 41 21 49 11c15 8 18 22 9 37Z" fill="#6a8f3b"/><path d="M44 96h40" stroke="#c8a356" stroke-width="4" stroke-linecap="round"/>
                            @elseif($service['art'] === 'harvest')
                                <path d="M26 80h72l-8 12H34l-8-12Z" fill="#c8a356"/><path d="M39 79V53h40l14 26H39Z" fill="#1c5433"/><path d="M49 57h23v17H49z" fill="#d9eee0"/><circle cx="45" cy="90" r="9" fill="#173924"/><circle cx="84" cy="90" r="9" fill="#173924"/><path d="m91 42 8 10m-3-18 8 10m-20 1 8 10" stroke="#6a8f3b" stroke-width="3" stroke-linecap="round"/>
                            @elseif($service['art'] === 'prune')
                                <path d="M63 94V48m0 22L39 51m24 30 25-30" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><path d="M61 50C34 48 29 31 33 18c20 1 32 12 28 32Zm7 15c22 0 30-15 26-28-18 0-29 11-26 28Z" fill="#6a8f3b"/><path d="m78 25 21 21m0-21L78 46" stroke="#c38e46" stroke-width="4" stroke-linecap="round"/><circle cx="78" cy="25" r="4" fill="#f8f1de"/><circle cx="99" cy="46" r="4" fill="#f8f1de"/>
                            @elseif($service['art'] === 'yield')
                                <path d="M29 91V57h14v34m10 0V43h14v48m10 0V30h14v61m10 0V18h14v73" stroke="#1c5433" stroke-width="5" stroke-linejoin="round"/><path d="M28 35 53 26l16 6 32-17" stroke="#c8a356" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><path d="m91 15 10 0 0 10" stroke="#c8a356" stroke-width="4"/>
                            @else
                                <path d="M64 50V35m0 15L35 29m29 21 29-21M35 29l-13-8m13 8-4 14m70-14 13-8m-13 8 4 14" stroke="#1c5433" stroke-width="4" stroke-linecap="round"/><rect x="51" y="49" width="26" height="18" rx="7" fill="#c8a356"/><path d="M64 67v11m-20 8 20-6 20 6m-40-1v7m40-7v7" stroke="#1c5433" stroke-width="4" stroke-linecap="round"/><circle cx="64" cy="58" r="4" fill="#fff7df"/>
                            @endif
                        </svg>
                        <span class="absolute end-4 top-4 grid h-10 w-10 place-items-center rounded-2xl border border-white/70 bg-white/85 text-xl shadow-sm">{{ $service['icon'] }}</span>
                        @if($service['coming_soon'] ?? false)<span class="absolute start-4 top-4 rounded-full border border-white/40 bg-[#173924]/90 px-3 py-1.5 text-[10px] font-black tracking-wide text-white">{{ $locale === 'ar' ? 'قريبًا' : ($locale === 'fr' ? 'Bientôt' : 'Coming soon') }}</span>@endif
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                    <h3 class="text-base font-black leading-6 text-[#173924]">{{ $serviceName }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-gray-600">{{ $serviceDesc }}</p>
                    @if(!($service['coming_soon'] ?? false))
                        <button type="button" @click="openModal({name: @js($serviceName), category: @js($locale === 'ar' ? 'خدمات فلاحية' : ($locale === 'fr' ? 'Services agricoles' : 'Agricultural Services')), price: 0, cycle: 'custom', icon: @js($service['icon'])})" class="mt-4 inline-flex items-center gap-1 text-xs font-black text-emerald-800">{{ $locale === 'ar' ? 'اطلب عرض سعر' : ($locale === 'fr' ? 'Demander un devis' : 'Request a quote') }} <span aria-hidden="true">←</span></button>
                    @else
                        <span class="mt-4 inline-flex w-fit items-center gap-2 text-xs font-bold text-gray-500"><span class="h-2 w-2 rounded-full bg-[#c8a356]"></span>{{ $locale === 'ar' ? 'نعلموك كي تتوفر الخدمة' : ($locale === 'fr' ? 'Disponible prochainement' : 'Launching soon') }}</span>
                    @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ─── 5. SECTION 3: CONSULTING & TRADE ─── --}}
    <section x-show="activeCategory === 'all' || activeCategory === 'consulting'" x-transition class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-green-600 shadow-lg shrink-0">
                <span class="text-xl">⚖️</span>
            </div>
            <div>
                <h2 class="text-xl font-black text-[#1B2A1B]">{{ __('Consulting & Export Services') }}</h2>
                <p class="text-gray-500 text-xs">{{ __('Professional guidance for global markets') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @php
            $consultingPlans = [
                [
                    'visual' => 'cons_legal',
                    'icon' => '🌍',
                    'price_num' => 150,
                    'price' => '150',
                    'name_ar' => 'استشارات التصدير والقوانين',
                    'name_en' => 'Export Legal Consultation',
                    'name_fr' => 'Consultation Juridique Export',
                    'desc_ar' => 'مرافقة خطوة بخطوة في قوانين التصدير والشروط الجمركية للأسواق المستهدفة.',
                    'desc_fr' => 'Accompagnement pas à pas sur les lois d’export et formalités douanières.',
                    'desc_en' => 'Step-by-step guidance on export laws and customs requirements for target markets.',
                    'features_ar' => ['توجيه حول التراخيص والشهادات المطلوبة', 'تحليل التعريفات الجمركية', 'خارطة طريق عملية للتصدير'],
                    'features_fr' => ['Licences & certificats obligatoires', 'Analyse des droits de douane', 'Feuille de route export claire'],
                    'features_en' => ['Guidance on required licenses & certificates', 'Customs tariffs analysis', 'Step-by-step export roadmap'],
                ],
                [
                    'visual' => 'cons_contract',
                    'icon' => '✍️',
                    'price_num' => 250,
                    'price' => '250',
                    'name_ar' => 'صياغة العقود التجارية الدولية',
                    'name_en' => 'International Trade Contracts',
                    'name_fr' => 'Contrats de Commerce International',
                    'desc_ar' => 'إعداد ومراجعة العقود التجارية لضمان حقوقك وتسهيل عمليات الشحن والدفع.',
                    'desc_fr' => 'Rédaction et révision de contrats sécurisés (Incoterms, paiements).',
                    'desc_en' => 'Drafting and reviewing commercial contracts to secure your rights and facilitate shipping.',
                    'features_ar' => ['عقود الشحن والتسليم (Incoterms)', 'شروط الدفع البنكي الآمنة', 'مراجعة بنود الجودة والضمان'],
                    'features_fr' => ['Clauses Incoterms & livraison', 'Conditions bancaires sécurisées', 'Garanties qualité & conformité'],
                    'features_en' => ['Shipping & Delivery contracts (Incoterms)', 'Secure bank payment terms', 'Review of quality and warranty clauses'],
                ],
                [
                    'visual' => 'cons_market',
                    'icon' => '📊',
                    'price_num' => 300,
                    'price' => '300',
                    'name_ar' => 'دراسة الأسواق والتحليل الاحترافي',
                    'name_en' => 'Market Study & Price Analysis',
                    'name_fr' => 'Étude de Marché & Analyse de Prix',
                    'desc_ar' => 'تقارير احترافية دقيقة حول الأسعار العالمية والفرص المتاحة لزيت الزيتون.',
                    'desc_fr' => 'Rapports d’analyse sur les prix mondiaux et les marchés porteurs.',
                    'desc_en' => 'Accurate professional reports on global prices and opportunities for olive oil.',
                    'features_ar' => ['تحليل الأسعار المنافسة في السوق', 'تحديد أكثر الأسواق ربحية', 'توقعات العرض والطلب الموسمية'],
                    'features_fr' => ['Benchmark prix des marchés cibles', 'Ciblage des marchés rentables', 'Prévisions offre & demande'],
                    'features_en' => ['Analysis of competitive market prices', 'Identifying the most profitable target markets', 'Price forecasting and supply/demand trends'],
                ],
            ];
            @endphp

            @foreach($consultingPlans as $plan)
            @php
                $pName = $locale === 'ar' ? $plan['name_ar'] : ($locale === 'fr' ? $plan['name_fr'] : $plan['name_en']);
                $pDesc = $locale === 'ar' ? $plan['desc_ar'] : ($locale === 'fr' ? $plan['desc_fr'] : $plan['desc_en']);
                $pFeatures = $locale === 'ar' ? $plan['features_ar'] : ($locale === 'fr' ? $plan['features_fr'] : $plan['features_en']);
            @endphp
            <div class="group bg-white border border-gray-200 hover:border-emerald-500/50 shadow-sm hover:shadow-xl rounded-2xl hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden {{ $textAlign }} cursor-pointer"
                 @click="openModal({
                     id: '',
                     name: @js($pName),
                     category: @js(__('Consulting & Export Services')),
                     price: {{ $plan['price_num'] }},
                     cycle: 'one_time',
                     icon: @js($plan['icon'])
                 })">

                <div class="bg-[#0C1A0F] text-white px-4 py-2 flex items-center justify-between text-[11px] font-semibold shrink-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-emerald-300 font-black">{{ $locale === 'ar' ? 'استشارات وتصدير' : ($locale === 'fr' ? 'Conseil & Export' : 'Consulting') }}</span>
                        <span>⚖️</span>
                    </div>
                    <span class="text-sm">{{ $plan['icon'] }}</span>
                </div>
                <x-service-visual :type="$plan['visual']" :locale="$locale" />

                <div class="p-4 flex flex-col flex-grow space-y-3">
                    <h3 class="font-bold text-gray-900 text-sm leading-snug line-clamp-1">{{ $pName }}</h3>
                    <p class="text-gray-500 text-[11px] leading-relaxed line-clamp-2">{{ $pDesc }}</p>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex-grow">
                        <ul class="space-y-1.5 text-[10.5px] text-gray-700 font-medium">
                            @foreach($pFeatures as $f)
                            <li class="flex items-start gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                <span>{{ $f }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-emerald-50/50 border border-emerald-100 rounded-xl p-3 text-center shrink-0">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-gray-600 mb-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ $locale === 'ar' ? 'سعر الاستشارة' : ($locale === 'fr' ? 'Tarif Conseil' : 'Service Price') }}
                        </span>
                        <div class="text-lg font-black text-[#b88b32] tracking-tight">
                            {{ $plan['price'] }} <span class="text-[11px] font-semibold text-gray-600">TND</span>
                        </div>
                    </div>

                    <button type="button" class="w-full py-2.5 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] group-hover:from-[#5a7a2f] group-hover:to-[#476123] text-white text-xs font-bold rounded-xl shadow transition-all flex items-center justify-center gap-1.5 shrink-0">
                        <span>📅</span>
                        <span>{{ $locale === 'ar' ? 'احجز موعد الخدمة' : ($locale === 'fr' ? 'Réserver Maintenant' : 'Book Service Now') }}</span>
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    {{-- ─── 6. CUSTOM QUOTE BANNER ─── --}}
    <div class="relative overflow-hidden rounded-3xl p-[1px] bg-gradient-to-r from-[#6A8F3B] via-[#C8A356] to-[#6A8F3B] shadow-xl">
        <div class="relative bg-gradient-to-r from-[#0f2010] to-[#1a3310] rounded-3xl px-6 py-10 text-center">
            <span class="text-4xl mb-3 block">💬</span>
            <h3 class="text-2xl font-black text-white mb-2">
                {{ $locale === 'ar' ? 'عندك مشروع رقمي أو طلب مخصص؟' : ($locale === 'fr' ? 'Besoin d’un projet sur mesure ?' : 'Need a Custom Quote?') }}
            </h3>
            <p class="text-gray-300 mb-6 max-w-xl mx-auto text-sm leading-relaxed">
                {{ $locale === 'ar'
                    ? 'سواء تحتاج منصة متكاملة، حملة تسويقية مستهدفة، أو مرافقة تصدير خاصة — احجز موعداً وسنبني لك الحل الأنسب لميزانيتك.'
                    : 'Have specific requirements? Book a quick session and we will tailor a digital solution that fits your budget.' }}
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <button type="button"
                    @click="openModal({
                        id: '',
                        name: @js($locale === 'ar' ? 'عرض سعر ومشروع رقمي مخصص' : 'Custom Digital Quote'),
                        category: @js($locale === 'ar' ? 'مشروع مخصص' : 'Custom Project'),
                        price: 0,
                        cycle: 'custom',
                        icon: '💬'
                    })"
                    class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] text-white font-bold rounded-xl hover:scale-[1.02] transition-all duration-200 shadow-lg shadow-[#6A8F3B]/30 text-sm cursor-pointer">
                    📅 {{ $locale === 'ar' ? 'اطلب عرض سعر واحجز موعداً' : ($locale === 'fr' ? 'Demander un Devis & RDV' : 'Request Quote & Book Call') }}
                </button>
                <a href="https://wa.me/21625777926" target="_blank" rel="noopener noreferrer"
                   class="w-full sm:w-auto px-8 py-3.5 bg-green-600/20 border border-green-500/40 text-green-300 font-bold rounded-xl hover:bg-green-600/30 transition-all duration-200 text-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    <span>WhatsApp</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ─── 7. TABOUIZ CALCULATOR (FREE VALUE TOOL AT BOTTOM) ─── --}}
    <div id="tabouiz-calculator" class="pt-4">
        <div class="relative overflow-hidden rounded-3xl p-[1px] bg-gradient-to-r from-[#6A8F3B] via-[#C8A356] to-[#6A8F3B] shadow-2xl">
            <div class="bg-gradient-to-br from-[#0c180d] to-[#122413] rounded-3xl p-6 md:p-10 relative">
                <div class="absolute right-0 top-0 w-80 h-80 bg-[#6A8F3B]/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 max-w-4xl mx-auto">
                    <div class="text-center mb-8">
                        <span class="text-4xl">🧮</span>
                        <h2 class="text-2xl md:text-3xl font-black text-white mt-2">
                            {{ __('Tunisian Tabouiz Profit Calculator') }}
                        </h2>
                        <p class="text-gray-300 text-xs md:text-sm mt-2 max-w-xl mx-auto">
                            {{ __('Estimate your oil yield in kg/liters and your projected tabouiz profit based on standard milling parameters.') }}
                        </p>
                    </div>

                    <div x-data="{
                        oliveWeight: 2000,
                        yieldPct: 18,
                        oilPrice: 15,
                        olivePricePerKg: 1.5,
                        millingCostPerKg: 0.250,
                        get oilKg() { return (this.oliveWeight * (this.yieldPct / 100)).toFixed(0); },
                        get oilLiters() { return (this.oilKg / 0.916).toFixed(0); },
                        get totalValue() { return (this.oilKg * this.oilPrice).toFixed(0); },
                        get totalMilling() { return (this.oliveWeight * this.millingCostPerKg).toFixed(0); },
                        get totalOliveCost() { return (this.oliveWeight * this.olivePricePerKg).toFixed(0); },
                        get netProfit() { return (this.totalValue - this.totalMilling - this.totalOliveCost).toFixed(0); }
                    }" class="grid grid-cols-1 lg:grid-cols-2 gap-8">

                        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-6">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-white text-xs font-semibold">{{ __('Olive Weight (kg):') }}</label>
                                    <span class="text-[#a8d060] font-black text-sm" x-text="oliveWeight + ' كجم'"></span>
                                </div>
                                <input type="range" min="100" max="20000" step="100" x-model="oliveWeight" class="w-full accent-[#6A8F3B] bg-white/10 rounded-lg h-2 cursor-pointer">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-white text-xs font-semibold">{{ __('Oil Extraction Yield (%):') }}</label>
                                    <span class="text-[#a8d060] font-black text-sm" x-text="yieldPct + ' %'"></span>
                                </div>
                                <input type="range" min="10" max="30" step="1" x-model="yieldPct" class="w-full accent-[#6A8F3B] bg-white/10 rounded-lg h-2 cursor-pointer">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-white text-xs font-semibold">{{ __('Oil Price per kg (TND):') }}</label>
                                    <span class="text-[#a8d060] font-black text-sm" x-text="oilPrice + ' د.ت'"></span>
                                </div>
                                <input type="range" min="10" max="30" step="0.5" x-model="oilPrice" class="w-full accent-[#6A8F3B] bg-white/10 rounded-lg h-2 cursor-pointer">
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-white text-xs font-semibold">{{ __('Olive Purchase Price per kg (TND):') }}</label>
                                    <span class="text-[#a8d060] font-black text-sm" x-text="olivePricePerKg + ' د.ت'"></span>
                                </div>
                                <input type="range" min="0" max="5" step="0.1" x-model="olivePricePerKg" class="w-full accent-[#6A8F3B] bg-white/10 rounded-lg h-2 cursor-pointer">
                                <p class="text-white/40 text-[10px] mt-1">{{ __('Set to 0 if you grow your own olives') }}</p>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-white text-xs font-semibold">{{ __('Milling Cost per kg (TND):') }}</label>
                                    <span class="text-[#a8d060] font-black text-sm" x-text="parseFloat(millingCostPerKg).toFixed(3) + ' د.ت'"></span>
                                </div>
                                <input type="range" min="0.100" max="0.500" step="0.010" x-model="millingCostPerKg" class="w-full accent-[#6A8F3B] bg-white/10 rounded-lg h-2 cursor-pointer">
                            </div>
                        </div>

                        <div class="bg-[#172d19] border border-[#6A8F3B]/30 rounded-2xl p-6 flex flex-col justify-between">
                            <div class="space-y-4">
                                <div class="flex justify-between items-center border-b border-white/5 pb-3">
                                    <span class="text-gray-200 text-sm font-semibold">{{ __('Estimated Oil Yield (Weight):') }}</span>
                                    <span class="text-[#a8d060] font-black text-xl md:text-2xl" x-text="oilKg + ' كجم'"></span>
                                </div>
                                <div class="flex justify-between items-center border-b border-white/5 pb-3">
                                    <span class="text-gray-200 text-sm font-semibold">{{ __('Equivalent Volume (Density 0.916):') }}</span>
                                    <span class="text-white font-black text-lg md:text-xl" x-text="oilLiters + ' لتر'"></span>
                                </div>
                                <div class="flex justify-between items-center border-b border-white/5 pb-3">
                                    <span class="text-gray-200 text-sm font-semibold">{{ __('Total Gross Value:') }}</span>
                                    <span class="text-[#C8A356] font-black text-xl md:text-2xl" x-text="totalValue + ' د.ت'"></span>
                                </div>
                                <div class="flex justify-between items-center border-b border-white/5 pb-3" x-show="olivePricePerKg > 0">
                                    <span class="text-gray-200 text-sm font-semibold">{{ __('Total Olive Purchase Cost:') }}</span>
                                    <span class="text-red-400 font-black text-base md:text-lg" x-text="'- ' + totalOliveCost + ' د.ت'"></span>
                                </div>
                                <div class="flex justify-between items-center border-b border-white/5 pb-3">
                                    <span class="text-gray-200 text-sm font-semibold">{{ __('Total Milling Cost:') }}</span>
                                    <span class="text-red-400 font-black text-base md:text-lg" x-text="'- ' + totalMilling + ' د.ت'"></span>
                                </div>
                                <div class="flex justify-between items-center bg-[#C8A356]/15 p-4 rounded-xl border border-[#C8A356]/30 mt-2">
                                    <span class="text-[#C8A356] font-extrabold text-base">{{ __('Net Projected Profit:') }}</span>
                                    <span class="text-emerald-400 font-black text-2xl md:text-3xl" x-text="netProfit + ' د.ت'"></span>
                                </div>
                            </div>

                            <div class="mt-6">
                                <button type="button" @click="
                                    const msg = encodeURIComponent('{{ __('Calculated my tabouiz profit using ZinToop Calculator! Olives: ') }}' + oliveWeight + ' kg | {{ __('Yield: ') }}' + oilKg + ' kg (approx. ' + oilLiters + ' Liters) | {{ __('Net profit: ') }}' + netProfit + ' TND. {{ __('Calculate yours free: ') }}' + window.location.href);
                                    window.open('https://wa.me/?text=' + msg, '_blank');
                                " class="w-full py-3.5 bg-green-600 hover:bg-green-500 text-white font-bold rounded-xl transition-all duration-200 flex items-center justify-center gap-3 text-sm shadow-lg shadow-green-600/30 cursor-pointer">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                    {{ __('Share Results via WhatsApp') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ─── INSTANT UNIFIED BOOKING MODAL ─── --}}
<div x-show="modalOpen"
     role="dialog"
     aria-modal="true"
     aria-labelledby="booking-modal-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     x-cloak>

    <div class="fixed inset-0 bg-black/75 backdrop-blur-sm" @click="closeModal()"></div>

    <div class="relative w-full max-w-lg bg-white border border-gray-100 rounded-3xl shadow-2xl p-6 sm:p-7 overflow-hidden z-10 my-8"
         x-transition:enter="transition ease-out duration-200 transform"
         x-transition:enter-start="opacity-0 scale-95 translate-y-4"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0">

        <!-- Header -->
        <div class="flex items-start justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-2xl shrink-0" x-text="activeServiceIcon">📦</div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wide text-[#6A8F3B]" x-text="activeServiceCategory"></span>
                    <h3 id="booking-modal-title" class="text-lg font-black text-gray-900 leading-snug" x-text="activeServiceName"></h3>
                </div>
            </div>
            <button type="button" @click="closeModal()" aria-label="{{ __('Close') }}" class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:bg-gray-200 hover:text-gray-800 transition shrink-0 cursor-pointer">
                ✕
            </button>
        </div>

        <!-- Price Summary -->
        <div x-show="!bookingSuccess" class="bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 mb-5 flex items-center justify-between">
            <span class="text-xs font-bold text-gray-600">{{ __('Estimated Budget') }}</span>
            <div class="text-xl font-black text-[#b88b32]">
                <template x-if="activeServicePrice > 0">
                    <span><span x-text="activeServicePrice"></span> <span class="text-xs font-semibold text-gray-500">TND</span></span>
                </template>
                <template x-if="activeServicePrice <= 0">
                    <span class="text-sm text-[#6A8F3B]">{{ $locale === 'ar' ? 'مجاني / حسب المشروع' : ($locale === 'fr' ? 'Gratuit / Sur devis' : 'Free / Custom Quote') }}</span>
                </template>
            </div>
        </div>

        <!-- BOOKING FORM -->
        <form x-show="!bookingSuccess" @submit.prevent="submitBooking()" class="space-y-4">
            <div x-show="errorMessage" x-cloak class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold" x-text="errorMessage"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="booking_name" class="block text-xs font-bold text-gray-700 mb-1.5">{{ __('Full Name / Business Name') }} <span class="text-red-500">*</span></label>
                    <input id="booking_name" type="text" x-model="formName" required autocomplete="name"
                           placeholder="{{ $locale === 'ar' ? 'مثال: معصرة النور' : __('e.g. Olive Oil Mill Co.') }}"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20">
                </div>
                <div>
                    <label for="booking_phone" class="block text-xs font-bold text-gray-700 mb-1.5">{{ __('Phone / WhatsApp Number') }} <span class="text-red-500">*</span></label>
                    <input id="booking_phone" type="tel" x-model="formPhone" required autocomplete="tel" dir="ltr"
                           placeholder="+216 XX XXX XXX"
                           class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20">
                </div>
            </div>

            <div>
                <label for="booking_email" class="block text-xs font-bold text-gray-700 mb-1.5">{{ $locale === 'ar' ? 'البريد الإلكتروني (اختياري للتأكيد)' : ($locale === 'fr' ? 'E-mail (optionnel)' : 'Email (optional)') }}</label>
                <input id="booking_email" type="email" x-model="formEmail" autocomplete="email" dir="ltr"
                       placeholder="name@example.com"
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20">
            </div>

            <!-- Quick Appointment Date & Time Picker -->
            <div>
                <label for="booking_date" class="block text-xs font-bold text-gray-700 mb-1.5">{{ $locale === 'ar' ? 'اختر الموعد المناسب للمكالمة' : __('Preferred Appointment Date & Time') }}</label>
                <div class="grid grid-cols-3 gap-2 mb-2">
                    <button type="button" @click="selectPreset('tomorrow_morning', @js($slotTomorrowMorning))"
                        :class="selectedSlot === 'tomorrow_morning' ? 'bg-[#6A8F3B] text-white border-[#6A8F3B]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                        class="py-2 px-2 rounded-xl border text-[11px] font-bold transition cursor-pointer">
                        ☀️ {{ $locale === 'ar' ? 'غداً 10:00' : 'Tomorrow 10:00' }}
                    </button>
                    <button type="button" @click="selectPreset('tomorrow_afternoon', @js($slotTomorrowAfternoon))"
                        :class="selectedSlot === 'tomorrow_afternoon' ? 'bg-[#6A8F3B] text-white border-[#6A8F3B]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                        class="py-2 px-2 rounded-xl border text-[11px] font-bold transition cursor-pointer">
                        🌤️ {{ $locale === 'ar' ? 'غداً 15:00' : 'Tomorrow 15:00' }}
                    </button>
                    <button type="button" @click="selectPreset('two_days', @js($slotTwoDaysMorning))"
                        :class="selectedSlot === 'two_days' ? 'bg-[#6A8F3B] text-white border-[#6A8F3B]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                        class="py-2 px-2 rounded-xl border text-[11px] font-bold transition cursor-pointer">
                        📅 {{ $locale === 'ar' ? 'بعد غد 10:00' : '+2 Days 10:00' }}
                    </button>
                </div>
                <input id="booking_date" type="datetime-local" x-model="formAppointmentDate" @input="selectedSlot = 'custom'"
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-xs text-gray-800 focus:outline-none focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20">
            </div>

            <div>
                <label for="booking_notes" class="block text-xs font-bold text-gray-700 mb-1.5">{{ __('Additional Info (Optional)') }}</label>
                <textarea id="booking_notes" x-model="formBusinessInfo" rows="2"
                          placeholder="{{ $locale === 'ar' ? 'رابط صفحتك، نوع المنتج، أو أي ملاحظة...' : __('e.g. Facebook page link or product details...') }}"
                          class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20"></textarea>
            </div>

            <button type="submit" :disabled="submitting"
                    class="w-full bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] hover:from-[#5a7a2f] hover:to-[#476123] disabled:opacity-60 text-white font-bold py-3.5 px-6 rounded-xl shadow-lg transition-all text-sm flex items-center justify-center gap-2 cursor-pointer">
                <span x-show="!submitting">📅 {{ $locale === 'ar' ? 'تأكيد الموعد وإرسال الطلب' : __('Book Appointment') }}</span>
                <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    {{ $locale === 'ar' ? 'جاري التسجيل...' : 'Submitting...' }}
                </span>
            </button>
        </form>

        <!-- INSTANT CONFIRMATION STATE -->
        <div x-show="bookingSuccess" x-cloak class="text-center py-4 space-y-4">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-3xl shadow-inner">✅</div>
            <div>
                <h4 class="text-xl font-black text-gray-900">
                    {{ $locale === 'ar' ? 'تم حجز موعدك بنجاح!' : ($locale === 'fr' ? 'Rendez-vous confirmé !' : 'Appointment Confirmed!') }}
                </h4>
                <p class="text-xs text-gray-600 mt-1.5 leading-relaxed">
                    {{ $locale === 'ar'
                        ? 'وصل إشعار فوري لفريق ZinToop بتفاصيل طلبك وسنتصل بك في الموعد المحدد.'
                        : 'Our team received an instant email alert with your request and will contact you shortly.' }}
                </p>
            </div>
            <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4 text-xs text-gray-700 space-y-1">
                <div><strong>{{ $locale === 'ar' ? 'رقم الطلب:' : 'Ref:' }}</strong> #<span x-text="bookedId"></span></div>
                <div x-show="bookedDate"><strong>{{ $locale === 'ar' ? 'الموعد:' : 'Date:' }}</strong> <span dir="ltr" x-text="bookedDate"></span></div>
            </div>
            <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer"
                   class="flex-1 py-3 px-4 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl text-xs shadow-lg flex items-center justify-center gap-2 transition">
                    <span>💬</span>
                    <span>{{ $locale === 'ar' ? 'متابعة فورية على واتساب' : ($locale === 'fr' ? 'Discuter sur WhatsApp' : 'Chat on WhatsApp') }}</span>
                </a>
                <button type="button" @click="closeModal()" class="py-3 px-5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    {{ $locale === 'ar' ? 'إغلاق' : __('Close') }}
                </button>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
