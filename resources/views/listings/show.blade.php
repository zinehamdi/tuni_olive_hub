@extends('layouts.app')

@php
    $curLocale = app()->getLocale();
    
    // Governorate translations map
    $govMap = [
        'تونس' => ['en' => 'Tunis', 'fr' => 'Tunis', 'ar' => 'تونس'],
        'أريانة' => ['en' => 'Ariana', 'fr' => 'Ariana', 'ar' => 'أريانة'],
        'بن عروس' => ['en' => 'Ben Arous', 'fr' => 'Ben Arous', 'ar' => 'بن عروس'],
        'منوبة' => ['en' => 'Manouba', 'fr' => 'Manouba', 'ar' => 'منوبة'],
        'نابل' => ['en' => 'Nabeul', 'fr' => 'Nabeul', 'ar' => 'نابل'],
        'زغوان' => ['en' => 'Zaghouan', 'fr' => 'Zaghouan', 'ar' => 'زغوان'],
        'بنزرت' => ['en' => 'Bizerte', 'fr' => 'Bizerte', 'ar' => 'بنزرت'],
        'باجة' => ['en' => 'Beja', 'fr' => 'Béja', 'ar' => 'باجة'],
        'جندوبة' => ['en' => 'Jendouba', 'fr' => 'Jendouba', 'ar' => 'جندوبة'],
        'الكاف' => ['en' => 'El Kef', 'fr' => 'Le Kef', 'ar' => 'الكاف'],
        'سليانة' => ['en' => 'Siliana', 'fr' => 'Siliana', 'ar' => 'سليانة'],
        'سوسة' => ['en' => 'Sousse', 'fr' => 'Sousse', 'ar' => 'سوسة'],
        'المنستير' => ['en' => 'Monastir', 'fr' => 'Monastir', 'ar' => 'المنستير'],
        'المهدية' => ['en' => 'Mahdia', 'fr' => 'Mahdia', 'ar' => 'المهدية'],
        'صفاقس' => ['en' => 'Sfax', 'fr' => 'Sfax', 'ar' => 'صفاقس'],
        'القيروان' => ['en' => 'Kairouan', 'fr' => 'Kairouan', 'ar' => 'القيروان'],
        'القصرين' => ['en' => 'Kasserine', 'fr' => 'Kasserine', 'ar' => 'القصرين'],
        'سيدي بوزيد' => ['en' => 'Sidi Bouzid', 'fr' => 'Sidi Bouzid', 'ar' => 'سيدي بوزيد'],
        'قابس' => ['en' => 'Gabes', 'fr' => 'Gabès', 'ar' => 'قابس'],
        'مدنين' => ['en' => 'Medenine', 'fr' => 'Médenine', 'ar' => 'مدنين'],
        'تطاوين' => ['en' => 'Tataouine', 'fr' => 'Tataouine', 'ar' => 'تطاوين'],
        'قفصة' => ['en' => 'Gafsa', 'fr' => 'Gafsa', 'ar' => 'قفصة'],
        'توزر' => ['en' => 'Tozeur', 'fr' => 'Tozeur', 'ar' => 'توزر'],
        'قبلي' => ['en' => 'Kebili', 'fr' => 'Kébili', 'ar' => 'قبلي'],
    ];
    
    $listingAddress = $listing->address ?? $listing->seller?->addresses?->first();
    $rawGov = $listingAddress?->governorate ?? 'تونس';
    $city = $govMap[$rawGov][$curLocale] ?? ($curLocale === 'ar' ? $rawGov : ($govMap[$rawGov]['en'] ?? 'Tunisia'));
    
    // Quality label
    $qualityRaw = $listing->product?->quality ?? '';
    $qLow = strtolower($qualityRaw);
    if (str_contains($qLow,'evoo')||str_contains($qLow,'ممتاز')||str_contains($qLow,'extra')) {
        $qualityLabel = match($curLocale) { 'fr' => 'Huile d\'Olive Vierge Extra', 'ar' => 'زيت زيتون بكر ممتاز', default => 'Extra Virgin Olive Oil (EVOO)' };
        $qualityEn = 'Extra Virgin Olive Oil (EVOO)';
    } elseif (str_contains($qLow,'virgin')||str_contains($qLow,'بكر')||str_contains($qLow,'vierge')) {
        $qualityLabel = match($curLocale) { 'fr' => 'Huile d\'Olive Vierge', 'ar' => 'زيت زيتون بكر', default => 'Virgin Olive Oil' };
        $qualityEn = 'Virgin Olive Oil';
    } elseif (str_contains($qLow,'bio')||str_contains($qLow,'organic')||str_contains($qLow,'بيولوجي')) {
        $qualityLabel = match($curLocale) { 'fr' => 'Huile d\'Olive Biologique', 'ar' => 'زيت زيتون بيولوجي', default => 'Organic Olive Oil' };
        $qualityEn = 'Organic Olive Oil';
    } elseif (str_contains($qLow,'pomace')||str_contains($qLow,'فيتورة')) {
        $qualityLabel = match($curLocale) { 'fr' => 'Huile de Grignons d\'Olive', 'ar' => 'زيت فيتورة', default => 'Pomace Olive Oil' };
        $qualityEn = 'Pomace Olive Oil';
    } else {
        $qualityLabel = match($curLocale) { 'fr' => 'Huile d\'Olive Tunisienne', 'ar' => 'زيت زيتون تونسي ممتاز', default => 'Premium Tunisian Olive Oil' };
        $qualityEn = 'Premium Tunisian Olive Oil';
    }
    
    $rawVariety = $listing->product?->variety;
    $variety = $rawVariety ?: match($curLocale) { 'fr' => 'Huile d\'Olive Tunisienne', 'ar' => 'زيت زيتون تونسي', default => 'Tunisian Olive Oil' };
    
    $unit = match($listing->unit) {
        'liter' => match($curLocale) { 'fr' => 'litre', 'ar' => 'لتر', default => 'liter' },
        'kg' => match($curLocale) { 'fr' => 'kg', 'ar' => 'كغ', default => 'kg' },
        default => ($listing->unit ?: match($curLocale) { 'fr' => 'kg', 'ar' => 'كغ', default => 'kg' })
    };
    
    $curr = $listing->currency ?? 'TND';
    $priceFormatted = fmod((float)$listing->price, 1.0) == 0.0
        ? number_format($listing->price, 0, '.', '')
        : (($curr === 'TND') ? number_format($listing->price, 3, '.', '') : number_format($listing->price, 2, '.', ''));
    $priceText = $listing->price == 0 
        ? match($curLocale) { 'fr' => 'Prix sur demande', 'ar' => 'السعر عند الطلب', default => 'Price upon request' }
        : "$priceFormatted $curr / $unit";
    
    $sellerName = $listing->seller?->display_name ?: ($listing->seller?->name ?: match($curLocale) { 'fr' => 'Producteur vérifié', 'ar' => 'منتج موثق', default => 'Verified Producer' });
    
    $shareTitle = match($curLocale) {
        'ar' => trim("$variety - $priceText ($city) | زين توب"),
        'fr' => trim("$variety - $priceText ($city) | ZinToop"),
        default => trim("$variety - $priceText ($city) | ZinToop"),
    };
    
    $shareDesc = match($curLocale) {
        'ar' => trim("عرض $variety في $city على منصة زين توب لزيت الزيتون التونسي. تواصل مباشرة مع $sellerName بدون وسطاء."),
        'fr' => trim("Offre de $variety à $city sur ZinToop. Achetez directement auprès de $sellerName sans intermédiaire."),
        default => trim("Buy $variety directly from $sellerName in $city, Tunisia. High quality $qualityEn on ZinToop platform."),
    };
    
    // ── Real product image (for OG + JSON-LD + Google Merchant) ───────────────
    // Priority: listing media → product media → logo fallback
    $realImages = [];
    if (!empty($listing->media) && is_array($listing->media)) {
        foreach ($listing->media as $m) {
            $realImages[] = url('storage/' . ltrim($m, '/'));
        }
    }
    if (empty($realImages) && !empty($listing->product?->media) && is_array($listing->product->media)) {
        foreach ($listing->product->media as $m) {
            $realImages[] = url('storage/' . ltrim($m, '/'));
        }
    }
    $shareImage = route('listings.og_image', $listing);
    if (str_starts_with($shareImage, 'http://')) {
        $shareImage = str_replace('http://', 'https://', $shareImage);
    }

    $schemaName = trim(($listing->product?->variety ?? 'Tunisian') . ' ' . $qualityEn);
    $schemaDesc = 'Buy ' . $qualityEn . ' directly from ' . ($listing->seller?->display_name ?? $listing->seller?->name ?? 'Tunisian producer') . ' in ' . ($govMap[$rawGov]['en'] ?? 'Tunisia') . ', Tunisia. Best olive oil prices. Bulk olive oil direct from producers. ZinToop marketplace.';
@endphp

@section('title', $shareTitle)
@section('description', $shareDesc)
@section('og_type', 'website')
@section('og_title', $shareTitle)
@section('og_description', $shareDesc)
@section('og_image', $shareImage)
@section('twitter_title', $shareTitle)
@section('twitter_description', $shareDesc)
@section('twitter_image', $shareImage)

@section('og_product_tags')
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/jpeg">
    @foreach($realImages as $extraImg)
        <meta property="og:image" content="{{ $extraImg }}">
    @endforeach
@endsection

@push('head')
    <!-- JSON-LD Product Schema for Google Rich Results & Shopping -->
    @php
        $productSchema = [
            '@'.'context' => 'https://schema.org',
            '@'.'type' => 'Product',
            'name' => $schemaName,
            'image' => !empty($realImages) ? array_values($realImages) : [url('images/zintoop-logo.png')],
            'description' => $schemaDesc,
            'brand' => [
                '@'.'type' => 'Brand',
                'name' => 'ZinToop'
            ],
            'category' => 'Cooking Oils',
            'offers' => [
                '@'.'type' => 'Offer',
                'url' => url()->current(),
                'priceCurrency' => $listing->currency ?? 'TND',
                'price' => (string)$listing->price,
                'priceValidUntil' => now()->addDays(30)->format('Y-m-d'),
                'validFrom' => $listing->created_at ? $listing->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => 'https://schema.org/InStock',
                'seller' => [
                    '@'.'type' => 'Organization',
                    'name' => $listing->seller?->display_name ?? $listing->seller?->name ?? 'ZinToop Verified Seller'
                ],
                'shippingDetails' => [
                    '@'.'type' => 'OfferShippingDetails',
                    'shippingDestination' => [
                        '@'.'type' => 'DefinedRegion',
                        'addressCountry' => 'TN'
                    ],
                    'shippingRate' => [
                        '@'.'type' => 'MonetaryAmount',
                        'value' => '0',
                        'currency' => $listing->currency ?? 'TND'
                    ],
                    'deliveryTime' => [
                        '@'.'type' => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@'.'type' => 'QuantitativeValue',
                            'minValue' => 1,
                            'maxValue' => 3,
                            'unitCode' => 'DAY'
                        ],
                        'transitTime' => [
                            '@'.'type' => 'QuantitativeValue',
                            'minValue' => 2,
                            'maxValue' => 7,
                            'unitCode' => 'DAY'
                        ]
                    ]
                ],
                'hasMerchantReturnPolicy' => [
                    '@'.'type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'TN',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
                    'merchantReturnDays' => 0
                ]
            ]
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
@endpush

@push('head')
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

@section('content')
<div dir="rtl" class="min-h-screen bg-gray-50 py-8">
    @php
        $varietyKey = strtolower($listing->product->variety ?? '');
        $varietyName = __($varietyKey);
        if ($varietyName === $varietyKey) {
            $varietyName = __($listing->product->variety);
        }
    @endphp
    <div class="max-w-6xl mx-auto px-4">
        <!-- Back Button with History & Scroll Restoration -->
        <a href="javascript:void(0)" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ url('/') }}#products'; }" class="inline-flex items-center gap-2 text-[#6A8F3B] hover:text-[#5a7a2f] mb-6 font-bold cursor-pointer transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            {{ __('Back to Products') }}
        </a>

        @if($listing->status === 'pending')
            <div class="mb-6 p-4 bg-amber-50 border-2 border-amber-400 rounded-2xl flex items-center justify-between gap-4 text-amber-900 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-200 flex items-center justify-center text-xl flex-shrink-0">
                        ⏳
                    </div>
                    <div>
                        <h4 class="font-black text-sm md:text-base">{{ __('This listing is currently under review') }}</h4>
                        <p class="text-xs md:text-sm text-amber-800">{{ __('It is currently visible only to you and administrators. It will be automatically approved and published publicly in 10 minutes.') }}</p>
                    </div>
                </div>
                <span class="px-3 py-1 bg-amber-500 text-white rounded-full text-xs font-bold whitespace-nowrap shadow-sm">
                    {{ __('Under Review') }} (10 min)
                </span>
            </div>
        @endif

        <div class="grid lg:grid-cols-2 gap-8">
            <!-- Product Image Section -->
            <div class="self-start overflow-hidden rounded-2xl border border-white bg-white shadow-xl lg:sticky lg:top-24">
                @php $fallbackImage = 'https://toop.kairouanhub.com/storage/listings/23/28bc3509-9426-4f36-9e71-fd694f3cbc45.webp'; @endphp
                <div x-data="{ activeImage: 0 }">
                    <!-- Main Image Display -->
                    <div class="relative flex aspect-[4/5] items-center justify-center overflow-hidden bg-gradient-to-br from-[#edf3e6] via-[#faf8ef] to-[#ead8a5] sm:aspect-square">
                        @if($listing->media && count($listing->media) > 0)
                            @foreach($listing->media as $index => $media)
                                  <img x-show="activeImage === {{ $index }}" 
                                      src="{{ asset('storage/' . $media) }}" 
                                      alt="{{ $listing->product->variety }}" 
                                      class="h-full w-full object-contain p-2 sm:p-4"
                                      loading="lazy"
                                      onerror="this.onerror=null;this.src='{{ $fallbackImage }}'"
                                      x-transition:enter="transition ease-out duration-300"
                                      x-transition:enter-start="opacity-0"
                                      x-transition:enter-end="opacity-100">
                            @endforeach
                        @else
                            @php
                                $type = $listing->product->type ?? $listing->category ?? 'oil';
                                $variety = $listing->product->variety ?? $listing->seller->name ?? 'Zintoop';
                                $words = preg_split('/\s+/', trim($variety));
                                $initials = count($words) >= 2 ? mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1) : mb_substr($variety, 0, 2);
                                $initials = mb_strtoupper($initials);
                                $bgStyle = ($type === 'olive') 
                                    ? 'background: linear-gradient(135deg, #143618 0%, #2A5C2E 50%, #47824B 100%);' 
                                    : 'background: linear-gradient(135deg, #7A5A1B 0%, #C8A356 50%, #4F6C28 100%);';
                            @endphp
                            <div class="w-full h-full flex flex-col items-center justify-center p-6 relative overflow-hidden" style="{{ $bgStyle }}">
                                <div class="absolute -right-12 -bottom-12 w-56 h-56 rounded-full bg-white/10 blur-2xl"></div>
                                <div class="absolute -left-12 -top-12 w-56 h-56 rounded-full bg-white/10 blur-2xl"></div>
                                
                                <div class="relative z-10 flex flex-col items-center text-center">
                                    <div class="w-24 h-24 rounded-full bg-white/20 backdrop-blur-md border-2 border-white/40 flex items-center justify-center shadow-2xl mb-3">
                                        <span class="text-white text-3xl font-black tracking-wider uppercase">{{ $initials }}</span>
                                    </div>
                                    <span class="text-white/90 text-xs font-bold px-4 py-1.5 rounded-full bg-black/20 backdrop-blur-sm border border-white/10">
                                        {{ $type === 'olive' ? '🫒 ' . (app()->getLocale() === 'ar' ? 'زيتون' : __('Olives')) : '🫗 ' . (app()->getLocale() === 'ar' ? 'زيت زيتون' : __('Olive Oil')) }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                    
                    <!-- Image Thumbnails -->
                    @if($listing->media && count($listing->media) > 1)
                        <div class="flex gap-3 overflow-x-auto bg-white p-3">
                            @foreach($listing->media as $index => $media)
                                <button @click="activeImage = {{ $index }}" 
                                        class="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden border-2 transition-all"
                                        :class="activeImage === {{ $index }} ? 'border-[#6A8F3B] shadow-lg scale-105' : 'border-gray-300 opacity-70 hover:opacity-100'">
                                     <img src="{{ asset('storage/' . $media) }}" 
                                         alt="{{ __('Image') }} {{ $index + 1 }}" 
                                         class="w-full h-full object-cover"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ $fallbackImage }}'">
                                </button>
                            @endforeach
                        </div>
                    @elseif(!$listing->media || count($listing->media) === 0)
                        <div class="flex gap-3 overflow-x-auto bg-white p-3">
                            <div class="w-20 h-20 rounded-lg overflow-hidden border-2 border-gray-300">
                                <img src="{{ $fallbackImage }}" alt="fallback" class="w-full h-full object-cover">
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Product Details Section -->
            <div>
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <!-- Product Name & Badges -->
                    <div class="mb-6">
                        @php
                            $isAr = app()->getLocale() === 'ar';
                            $isFr = app()->getLocale() === 'fr';

                            $productTypeLabel = $listing->product->type === 'olive' 
                                ? ($isAr ? 'زيتون' : ($isFr ? 'Olives' : __('Olives'))) 
                                : ($isAr ? 'زيت زيتون' : ($isFr ? 'Huile d\'Olive' : __('Olive Oil')));
                            
                            $q = $listing->product->quality;
                            $qualityLabel = '';
                            if($q === 'bio') $qualityLabel = ' - ' . __('بيولوجي (Bio)');
                            elseif($q === 'evoo') $qualityLabel = ' - ' . __('بكر ممتاز (EVOO)');
                            elseif($q === 'virgin') $qualityLabel = ' - ' . __('بكر (Virgin)');
                            elseif($q === 'raffinee') $qualityLabel = ' - ' . __('مكرر (Raffinée)');
                            elseif($q === 'pomace') $qualityLabel = ' - ' . __('زيت فيتورة (Pomace)');
                            elseif($q) $qualityLabel = ' - ' . __($q); // This will map via ar.json / en.json / fr.json

                            $cityLabel = $listingAddress 
                                ? ($isAr ? ' من ' : ($isFr ? ' de ' : ' from ')) . ($listingAddress->governorate ?? '') 
                                : '';
                            
                            $organicLabel = '';
                            if ($listing->product->is_organic && $q !== 'بيولوجي (Organic)' && $q !== 'bio') {
                                $organicLabel = $isAr ? ' عضوي' : ($isFr ? ' Biologique' : ' Organic');
                            }
                        @endphp
                        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4 leading-tight">
                            {{ $productTypeLabel }} {{ $varietyName }}{{ $qualityLabel }}{{ $organicLabel }}{{ $cityLabel }}
                        </h1>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-4 py-2 rounded-full bg-[#6A8F3B] text-white font-bold">
                                {{ $listing->product->type === 'olive' ? (app()->getLocale() === 'ar' ? 'زيتون' : __('Olives')) : (app()->getLocale() === 'ar' ? 'زيت زيتون' : __('Olive Oil')) }}
                            </span>
                            @if($listing->product->quality)
                                <span class="px-4 py-2 rounded-full bg-gradient-to-r from-[#C8A356] to-[#b8954e] shadow-sm text-white font-bold">
                                    {{ __($listing->product->quality) }}
                                </span>
                            @endif
                            @if($listing->packaging)
                                @php
                                    $__ploc = app()->getLocale();
                                    $__pmap = $__ploc === 'fr' ? [
                                        'سانية للتخضير'        => '🌿 Vente sur pied',
                                        'سانية للخضارة'        => '🌿 Vente sur pied',
                                        'زيتون حب'             => '🫒 Olives en grain',
                                        'صبّة (vrac)'          => 'En Vrac',
                                        'معلّب (packaged)'     => 'Emballé',
                                        'جملة (gros)'          => 'En Gros',
                                        'تفصيل (détail)'       => 'Détail',
                                        'جملة / صب (vrac)'     => 'Gros / En Vrac',
                                        'جملة / صب'            => 'Gros / En Vrac',
                                    ] : ($__ploc === 'en' ? [
                                        'سانية للتخضير'        => '🌿 Standing Crop Sale',
                                        'سانية للخضارة'        => '🌿 Standing Crop Sale',
                                        'زيتون حب'             => '🫒 Olive Drupes',
                                        'صبّة (vrac)'          => 'Bulk (Vrac)',
                                        'معلّب (packaged)'     => 'Packaged',
                                        'جملة (gros)'          => 'Wholesale',
                                        'تفصيل (détail)'       => 'Retail',
                                        'جملة / صب (vrac)'     => 'Wholesale / Bulk',
                                        'جملة / صب'            => 'Wholesale / Bulk',
                                    ] : []);
                                    $__plabel = $__pmap[$listing->packaging] ?? $listing->packaging;
                                @endphp
                                <span class="px-4 py-2 rounded-full bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] shadow-sm text-white font-bold">
                                    {{ $__plabel }}
                                </span>
                            @endif
                            @if($listing->status === 'active')
                                <span class="px-4 py-2 rounded-full bg-green-500 text-white font-bold">{{ __('Active') }}</span>
                            @endif
                            @if($listing->estimated_oil_yield)
                                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-gradient-to-r from-[#1B2A1B] to-[#6A8F3B] text-white font-bold shadow-lg" title="Ezzitouni AI Analyzed">
                                    <img src="{{ asset('images/ezzitouni_bot.png') }}" alt="Ezzitouni" class="w-6 h-6 rounded-full bg-white p-0.5 object-cover">
                                    <span>{{ __('AI Estimated:') }} {{ $listing->estimated_oil_yield }}%</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Price -->
                    <div class="mb-6 rounded-2xl border border-[#dce8d2] bg-gradient-to-br from-[#f3f7ef] via-white to-[#fcf7e9] p-5 shadow-sm sm:p-6">
                        <div class="text-sm text-gray-600 mb-2">{{ __('Price') }}</div>
                        <div class="flex flex-wrap items-end gap-2 text-4xl font-black text-[#527b32] sm:text-5xl">
                            @if($listing->price == 0)
                                <span class="rounded-xl bg-white/80 px-3 py-2 text-xl font-extrabold text-[#527b32] sm:text-2xl">{{ __('Price on request') }}</span>
                            @else
                                {{ fmod((float)$listing->price, 1.0) == 0.0 ? number_format($listing->price, 0, '.', '') : (($listing->currency ?? 'TND') === 'TND' ? number_format($listing->price, 3, '.', '') : number_format($listing->price, 2, '.', '')) }}
                                <span class="text-2xl text-gray-600">
                                    @if($listing->currency === 'USD')
                                        $
                                    @elseif($listing->currency === 'EUR')
                                        €
                                    @else
                                        {{ app()->getLocale() === 'ar' ? 'دينار' : __('TND') }}
                                    @endif
                                </span>
                                <span class="text-lg text-gray-500 font-normal">
                                    / {{ $listing->price_unit_label }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Seller Info -->
                    <div class="mb-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                        <div class="border-b border-gray-100 bg-gray-50/80 px-4 py-3">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-gray-500">{{ __('Seller Information') }}</h3>
                        </div>
                        <a href="{{ $listing->seller->role !== 'admin' ? route('user.profile', $listing->seller) : '#' }}" class="group relative flex items-center gap-3 p-4 transition-all hover:bg-[#f8faf6] sm:gap-4 sm:p-5">
                            <div class="w-14 h-14 rounded-full bg-gradient-to-br from-[#6A8F3B] to-[#5a7a2f] shadow-inner flex-shrink-0 flex items-center justify-center text-white font-bold text-2xl group-hover:scale-110 transition-transform">
                                {{ mb_substr($listing->seller->display_name ?? $listing->seller->name, 0, 1) }}
                            </div>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 font-bold text-gray-900 transition-colors group-hover:text-[#6A8F3B]">
                                    {{ $listing->seller->role === 'admin' ? __('Seller') : ($listing->seller->display_name ?? $listing->seller->name) }}
                                    @if($listing->seller->is_verified)
                                        <span title="{{ __('Verified') }}" class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-1 text-[10px] font-extrabold text-blue-800 ring-1 ring-blue-100"><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1.7 12.1 3l2.5-.2 1 2.3 2.1 1.4-.7 2.4.7 2.4-2.1 1.4-1 2.3-2.5-.2-2.1 1.3-2.1-1.3-2.5.2-1-2.3-2.1-1.4.7-2.4-.7-2.4 2.1-1.4 1-2.3 2.5.2L10 1.7Zm3.4 6.2a1 1 0 0 0-1.5-1.3l-2.8 3.2-1.1-1.1a1 1 0 1 0-1.4 1.4l1.8 1.8a1 1 0 0 0 1.5-.1l3.5-3.9Z" clip-rule="evenodd"/></svg>{{ __('Verified') }}</span>
                                    @endif
                                    @if($listing->seller->hasActiveProMembership())
                                        <span class="rounded-full bg-[#fbf5e3] px-2 py-1 text-[10px] font-extrabold text-[#74591d] ring-1 ring-[#eadcae]">Pro</span>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-600 font-medium">
                                      @if($listing->seller->role !== 'admin')
                                          @if($listing->seller->role === 'farmer')
                                              {{ __('Farmer') }}
                                          @elseif($listing->seller->role === 'carrier')
                                              {{ __('Carrier') }}
                                          @elseif($listing->seller->role === 'mill')
                                              {{ __('Mill') }}
                                          @elseif($listing->seller->role === 'packer')
                                              {{ __('Packer') }}
                                          @endif
                                      @else
                                          {{ __('User') }}
                                      @endif
                                </div>
                                @if($listing->seller->role !== 'admin')
                                <div class="text-xs text-[#6A8F3B] mt-1 font-bold flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity -translate-x-2 group-hover:translate-x-0 duration-300">
                                    <span>{{ __('View Profile') }}</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </div>
                                @endif
                            </div>
                            @if($listing->seller->role !== 'admin')
                            <div class="text-gray-300 group-hover:text-[#6A8F3B] transition-colors absolute right-4 top-1/2 -translate-y-1/2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </div>
                            @endif
                        </a>
                    </div>
                        
                        @if($listingAddress)
                            @php $address = $listingAddress; @endphp
                            <div class="mt-4 flex items-start gap-3 transition-all duration-300 rounded-lg p-2 -m-2" data-seller-location>
                                <svg class="w-5 h-5 text-[#C8A356] flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <div>
                                    <div class="text-sm text-gray-600">{{ __('Location') }}</div>
                                    <div class="font-semibold text-gray-900">
                                        {{ $address->governorate ?? '' }}
                                        @if($address->delegation)
                                            - {{ $address->delegation }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Additional Details -->
                    <div class="mb-6 space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        @if($listing->formatted_quantity)
                            <div class="flex items-center gap-3">
                                <svg class="w-6 h-6 text-[#6A8F3B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <div>
                                    <div class="text-sm text-gray-600">
                                        @if($listing->is_saniya)
                                            {{ app()->getLocale() === 'ar' ? 'الكمية التقديرية للصابة' : (app()->getLocale() === 'fr' ? 'Rendement estimé de la récolte' : __('Estimated Harvest Yield')) }}
                                        @else
                                            {{ __('Quantity') }}
                                        @endif
                                    </div>
                                    <div class="font-bold text-[#1B2A1B]">
                                        {{ $listing->formatted_quantity }} {{ $listing->quantity_unit_label }}
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($listing->min_order)
                            <div class="flex items-center gap-3">
                                <svg class="w-6 h-6 text-[#6A8F3B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <div>
                                    <div class="text-sm text-gray-600">{{ __('Minimum Order') }}</div>
                                    <div class="font-bold">{{ $listing->formatted_min_order }} {{ $listing->unit }}</div>
                                </div>
                            </div>
                        @endif

                        @if($listing->payment_methods)
                            <div class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-[#6A8F3B] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <div>
                                    <div class="text-sm text-gray-600">{{ __('Payment Methods') }}</div>
                                    @php
$__locale = app()->getLocale();
$__map = $__locale === 'fr' ? [
  "cash"=>"Espèces","bank_transfer"=>"Virement bancaire","check"=>"Chèque",
  "cod"=>"Paiement à la livraison","flouci"=>"Flouci","d17"=>"D17",
  "stripe"=>"Carte bancaire","bank_lc"=>"Crédit documentaire (LC)"
] : ($__locale === 'en' ? [
  "cash"=>"Cash","bank_transfer"=>"Bank Transfer","check"=>"Cheque",
  "cod"=>"Cash on Delivery","flouci"=>"Flouci","d17"=>"D17",
  "stripe"=>"Bank Card","bank_lc"=>"Letter of Credit (LC)"
] : [
  "cash"=>"نقداً","bank_transfer"=>"تحويل بنكي","check"=>"شيك",
  "cod"=>"الدفع عند التسليم","flouci"=>"فلوسي","d17"=>"D17",
  "stripe"=>"بطاقة بنكية","bank_lc"=>"اعتماد مستندي (LC)"
]);
$__raw = $listing->payment_methods;
$__arr = is_array($__raw) ? $__raw
       : (is_string($__raw) ? (json_decode($__raw,true) ?: preg_split('/\s*,\s*/', $__raw,-1,PREG_SPLIT_NO_EMPTY)) : []);
$__arr = array_map(fn($k)=> $__map[trim($k)] ?? trim($k), $__arr);
@endphp
<div class="font-bold">{{ implode($__locale === 'ar' ? '، ' : ', ', array_filter($__arr)) ?: ($__locale === 'ar' ? 'غير محدد' : ($__locale === 'fr' ? 'Non spécifié' : 'Not specified')) }}</div>
                                </div>
                            </div>
                        @endif

                        @if($listing->delivery_options)
                            <div class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-[#6A8F3B] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                </svg>
                                <div>
                                    <div class="text-sm text-gray-600">{{ __('Delivery Options') }}</div>
                                    @php
$__locale2 = app()->getLocale();
$__dmap = $__locale2 === 'fr' ? [
  "pickup"=>"📍 Enlèvement sur place",
  "local_delivery"=>"🚚 Livraison locale",
  "carrier"=>"📦 Via transporteur",
  "export"=>"🚢 Export international (maritime)"
] : ($__locale2 === 'en' ? [
  "pickup"=>"📍 On-site Pickup",
  "local_delivery"=>"🚚 Local Delivery",
  "carrier"=>"📦 Via Carrier",
  "export"=>"🚢 International Export (Sea Freight)"
] : [
  "pickup"=>"📍 استلام من الموقع",
  "local_delivery"=>"🚚 توصيل محلي",
  "carrier"=>"📦 عبر ناقل",
  "export"=>"🚢 تصدير دولي (شحن بحري)"
]);
$__raw2 = $listing->delivery_options;
$__arr2 = is_array($__raw2) ? $__raw2
        : (is_string($__raw2) ? (json_decode($__raw2,true) ?: preg_split('/\s*,\s*/', $__raw2,-1,PREG_SPLIT_NO_EMPTY)) : []);
$__arr2 = array_map(fn($k)=> $__dmap[trim($k)] ?? trim($k), $__arr2);
@endphp
<div class="font-bold">{{ implode($__locale2 === 'ar' ? '، ' : ', ', array_filter($__arr2)) ?: ($__locale2 === 'ar' ? 'غير محدد' : ($__locale2 === 'fr' ? 'Non spécifié' : 'Not specified')) }}</div>
                                </div>
                            </div>
                        @endif

                        @if($listing->sale_mode === 'saniya' || $listing->tree_count)
                            <div class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-[#6A8F3B] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m0-12.728l.707.707m12.728 12.728l.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z" />
                                </svg>
                                <div>
                                    @php $__loc = app()->getLocale(); @endphp
                                    <div class="text-sm text-gray-600">
                                        {{ $__loc === 'fr' ? 'Type de transaction' : ($__loc === 'en' ? 'Transaction Type' : 'نوع المعاملة / التفاصيل') }}
                                    </div>
                                    <div class="font-bold text-[#1B2A1B]">
                                        @if($listing->sale_mode === 'saniya')
                                            {{ $__loc === 'fr' ? '🌿 Vente sur pied' : ($__loc === 'en' ? '🌿 Standing Crop Sale' : '🌿 سانية للتخضير') }}
                                            @if($listing->tree_count)
                                                @php $treeLabel = $__loc === 'fr' ? 'arbres' : ($__loc === 'en' ? 'trees' : 'شجرة'); @endphp
                                                ({{ $listing->tree_count }} {{ $treeLabel }})
                                            @endif
                                        @else
                                            {{ $__loc === 'fr' ? '🫒 Olives en grain' : ($__loc === 'en' ? '🫒 Olive Drupes' : '🫒 زيتون حب') }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-center gap-3">
                            <svg class="w-6 h-6 text-[#6A8F3B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <div class="text-sm text-gray-600">{{ __('Publication Date') }}</div>
                                <div class="font-bold">{{ $listing->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap gap-3 w-full" x-data="listingActions">
                        @auth
                            <!-- Contact Seller Button -->
                            <button @click="showContactModal = true" class="flex-1 min-w-[130px] sm:min-w-[160px] px-4 sm:px-6 py-3.5 sm:py-4 bg-[#6A8F3B] text-white rounded-xl hover:bg-[#5a7a2f] transition font-bold text-sm sm:text-base shadow-lg flex items-center justify-center gap-2">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                                <span>{{ __('Contact Seller') }}</span>
                            </button>
                            
                            <!-- Message Seller Button -->
                            @if($listing->seller_id !== auth()->id())
                                <a href="{{ route('messages.show', $listing->seller) }}" class="flex-1 min-w-[130px] sm:min-w-[160px] px-4 sm:px-6 py-3.5 sm:py-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:shadow-xl transition font-bold text-sm sm:text-base shadow-lg flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                    <span>{{ __('Message Seller') }}</span>
                                </a>
                                
                                <!-- Make Deal Button -->
                                <button @click="showDealModal = true" class="flex-1 min-w-[130px] sm:min-w-[160px] px-4 sm:px-6 py-3.5 sm:py-4 bg-gradient-to-r from-[#C8A356] to-[#b08a3c] text-white rounded-xl hover:shadow-xl transition font-bold text-sm sm:text-base shadow-lg flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ __('Make Deal') }}</span>
                                </button>
                            @endif
                            
                            <!-- View Location Button - Always visible -->
                            @if($listing->seller->addresses->first())
                                <button @click="openLocationInfo" 
                                        class="px-4 sm:px-5 py-3.5 sm:py-4 bg-[#C8A356] text-white rounded-xl hover:bg-[#b08a3c] transition font-bold shadow-lg flex-shrink-0" 
                                        :title="'{{ __('View Location') }}'">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </button>
                            @endif
                            
                            <!-- Favorite Button -->
                            <button @click="toggleFavorite" class="px-4 sm:px-5 py-3.5 sm:py-4 rounded-xl transition font-bold shadow-lg flex-shrink-0" :class="isFavorite ? 'bg-red-500 text-white hover:bg-red-600' : 'bg-gray-200 text-gray-600 hover:bg-gray-300'">
                                <svg class="w-5 h-5" :fill="isFavorite ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                            </button>
                            
                            <!-- Deal Modal -->
                            <div x-show="showDealModal" 
                                 x-cloak
                                 @click.self="showDealModal = false"
                                 class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
                                 style="display: none;">
                                <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl"
                                     x-show="showDealModal"
                                     x-transition:enter="transition ease-out duration-300"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-200"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95">
                                    
                                    <h3 class="text-2xl font-bold text-gray-900 mb-4">{{ __('Create New Deal') }}</h3>
                                    
                                    <div class="space-y-4">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-bold text-gray-700 mb-2">{{ __('Quantity') }} ({{ $listing->unit }})</label>
                                                <input type="number" x-model.number="dealQty" min="{{ $listing->formatted_min_order ?? 1 }}" step="any" class="w-full border-gray-300 focus:border-[#6A8F3B] focus:ring-[#6A8F3B] rounded-xl shadow-sm text-lg py-3 px-4">
                                                @if($listing->min_order)
                                                    <p class="text-xs text-gray-500 mt-1">{{ __('Minimum order: ') }} {{ $listing->formatted_min_order }} {{ $listing->unit }}</p>
                                                @endif
                                            </div>
                                            
                                            <div>
                                                <label class="block text-sm font-bold text-gray-700 mb-2">{{ __('Proposed Unit Price') }}</label>
                                                <input type="number" x-model.number="dealPrice" min="0" step="0.1" class="w-full border-gray-300 focus:border-[#6A8F3B] focus:ring-[#6A8F3B] rounded-xl shadow-sm text-lg py-3 px-4">
                                            </div>
                                        </div>
                                        
                                        <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 mt-4">
                                            <div class="flex justify-between items-center text-lg font-bold">
                                                <span class="text-gray-900">{{ __('Total') }}</span>
                                                <span class="text-[#6A8F3B]"><span x-text="(dealQty * dealPrice).toFixed(2)"></span> 
                                                    @if($listing->currency === 'USD')
                                                        $
                                                    @elseif($listing->currency === 'EUR')
                                                        €
                                                    @else
                                                        {{ app()->getLocale() === 'ar' ? 'دينار' : __('TND') }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-6 flex gap-3">
                                        <button @click="showDealModal = false" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition font-bold">
                                            {{ __('Cancel') }}
                                        </button>
                                        <button @click="submitDeal" :disabled="makingDeal || dealQty < {{ $listing->formatted_min_order ?? 1 }} || !dealPrice" class="flex-1 px-4 py-3 bg-[#6A8F3B] text-white rounded-xl hover:bg-[#5a7a2f] disabled:opacity-50 transition font-bold flex items-center justify-center gap-2">
                                            <span x-show="!makingDeal">{{ __('Send Offer') }}</span>
                                            <svg x-show="makingDeal" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Contact Modal -->
                            <div x-show="showContactModal" 
                                 x-cloak
                                 @click.self="showContactModal = false"
                                 class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
                                 style="display: none;">
                                <div class="bg-white rounded-2xl p-8 max-w-md w-full shadow-2xl" @click.stop>
                                    <div class="flex justify-between items-center mb-6">
                                        <h3 class="text-2xl font-bold text-gray-900">{{ __('Contact Information') }}</h3>
                                        <button @click="showContactModal = false" class="text-gray-400 hover:text-gray-600">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <div class="space-y-4">
                                        <!-- Seller Info -->
                                        <a href="{{ $listing->seller->role !== 'admin' ? route('user.profile', $listing->seller) : '#' }}" class="flex items-center gap-3 p-4 bg-gray-50 rounded-xl group hover:bg-white hover:shadow-md transition-all relative cursor-pointer border border-transparent hover:border-gray-200">
                                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#6A8F3B] to-[#5a7a2f] flex items-center justify-center text-white font-bold text-xl shadow-inner group-hover:scale-110 transition-transform flex-shrink-0">
                                                {{ mb_substr($listing->seller->display_name ?? $listing->seller->name, 0, 1) }}
                                            </div>
                                            <div class="flex-1">
                                                <div class="font-bold text-gray-900 group-hover:text-[#6A8F3B] transition-colors">
                                                    {{ $listing->seller->role === 'admin' ? __('Seller') : ($listing->seller->display_name ?? $listing->seller->name) }}
                                                </div>
                                                <div class="text-sm text-gray-600">
                                                    @if($listing->seller->role !== 'admin')
                                                        @if($listing->seller->role === 'farmer')
                                                            {{ __('Farmer') }}
                                                        @elseif($listing->seller->role === 'carrier')
                                                            {{ __('Carrier') }}
                                                        @elseif($listing->seller->role === 'mill')
                                                            {{ __('Mill') }}
                                                        @elseif($listing->seller->role === 'packer')
                                                            {{ __('Packer') }}
                                                        @endif
                                                    @else
                                                        {{ __('User') }}
                                                    @endif
                                                </div>
                                            </div>
                                            @if($listing->seller->role !== 'admin')
                                            <div class="text-gray-300 group-hover:text-[#6A8F3B] transition-colors">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                            </div>
                                            @endif
                                        </a>
                                        
                                        <!-- Phone Number -->
                                        @if($listing->seller->phone)
                                            <div class="p-4 bg-[#6A8F3B]/10 rounded-xl">
                                                <div class="text-sm text-gray-600 mb-2">{{ __('Phone Number') }}</div>
                                                <div class="flex items-center justify-start">
                                                    <a href="tel:{{ $listing->seller->phone }}" class="text-2xl font-bold text-[#6A8F3B] hover:text-[#5a7a2f] inline-flex items-center gap-3 font-mono tracking-wider transition-colors" dir="ltr">
                                                        <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                        </svg>
                                                        <span style="unicode-bidi: isolate; direction: ltr;">{{ $listing->seller->phone }}</span>
                                                    </a>
                                                </div>
                                            </div>
                                        @else
                                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                                                <p class="text-yellow-800">{{ __('No phone number provided for the seller') }}</p>
                                            </div>
                                        @endif
                                        
                                        <!-- Location -->
                                        @if($listing->seller->addresses->first())
                                            @php $address = $listing->seller->addresses->first(); @endphp
                                            <div class="p-4 bg-gray-50 rounded-xl">
                                                <div class="text-sm text-gray-600 mb-2">{{ __('Location') }}</div>
                                                <div class="font-semibold text-gray-900 flex items-center gap-2">
                                                    <svg class="w-5 h-5 text-[#C8A356]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    </svg>
                                                    {{ $address->governorate ?? '' }}
                                                    @if($address->delegation)
                                                        - {{ $address->delegation }}
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    
                                    <div class="mt-6">
                                        <button @click="showContactModal = false" class="w-full px-6 py-3 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition font-bold">
                                            {{ __('Close') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Map Modal -->
                            @if($listingAddress && $listingAddress->lat && $listingAddress->lng)
                            <div x-show="showMapModal" 
                                 @click.self="if(map) { map.remove(); map = null; } showMapModal = false;"
                                 class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-[9999] p-4"
                                 style="display: none;"
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100">
                                <div class="bg-white rounded-2xl p-6 max-w-4xl w-full shadow-2xl relative" @click.stop>
                                    <div class="flex justify-between items-center mb-4">
                                        <h3 class="text-2xl font-bold text-gray-900">{{ __('Seller Location') }}</h3>
                                        <button @click="if(map) { map.remove(); map = null; } showMapModal = false;" class="text-gray-400 hover:text-gray-600">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <!-- Seller Info -->
                                    <a href="{{ $listing->seller->role !== 'admin' ? route('user.profile', $listing->seller) : '#' }}" class="mb-4 p-4 bg-gray-50 rounded-xl flex items-center gap-3 group hover:bg-white hover:shadow-md transition-all cursor-pointer border border-transparent hover:border-gray-200">
                                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#6A8F3B] to-[#5a7a2f] flex items-center justify-center text-white font-bold text-xl shadow-inner group-hover:scale-110 transition-transform flex-shrink-0">
                                            {{ mb_substr($listing->seller->display_name ?? $listing->seller->name, 0, 1) }}
                                        </div>
                                        <div class="flex-1">
                                            <div class="font-bold text-gray-900 group-hover:text-[#6A8F3B] transition-colors">
                                                {{ $listing->seller->role === 'admin' ? __('Seller') : ($listing->seller->display_name ?? $listing->seller->name) }}
                                            </div>
                                            <div class="text-sm text-gray-600">
                                                {{ $listingAddress->governorate ?? '' }}
                                                @if($listingAddress->delegation)
                                                    - {{ $listingAddress->delegation }}
                                                @endif
                                            </div>
                                        </div>
                                        @if($listing->seller->role !== 'admin')
                                        <div class="text-gray-300 group-hover:text-[#6A8F3B] transition-colors">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </div>
                                        @endif
                                    </a>
                                    
                                    <!-- Map Container -->
                                    <div id="map" class="w-full h-96 rounded-xl border-2 border-gray-200" style="min-height: 384px; position: relative; z-index: 1;"></div>
                                    
                                    <!-- Distance Info -->
                                    <div class="mt-4 flex items-center justify-center gap-4">
                                        <div x-show="distance" class="flex items-center gap-2 flex-wrap" text-[#6A8F3B] font-bold">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                            </svg>
                                            <span>{{ __('Distance:') }} <span x-text="distance"></span> {{ __('km from your location') }}</span>
                                        </div>
                                    </div>
                                    
                                    @php
                                        $address = $listing->seller->addresses->first();
                                        $hasGPS = $address && $address->lat && $address->lng;
                                    @endphp
                                    
                                    @if($hasGPS)
                                        <div class="mt-4 text-sm text-green-600 text-center font-medium">
                                            <svg class="w-4 h-4 inline-block" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                            </svg>
                                            {{ __('Precise location determined via GPS') }}
                                        </div>
                                    @else
                                        <div class="mt-4 text-sm text-gray-500 text-center">
                                            <svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            {{ __('Approximate location based on seller data') }}
                                        </div>
                                    @endif
                                    
                                    <!-- Action Buttons -->
                                    <div class="mt-4 grid grid-cols-2 gap-3">
                                        <button @click="openInMaps()" class="px-6 py-3 bg-[#6A8F3B] text-white rounded-xl hover:bg-[#5a7a2f] transition font-bold flex items-center justify-center gap-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                                            </svg>
                                            {{ __('Open in Maps') }}
                                        </button>
                                        <button @click="if(map) { map.remove(); map = null; } showMapModal = false;" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition font-bold">
                                            {{ __('Close') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @endif
                        @else
                            <a href="{{ route('login', ['intended' => url()->current(), 'action' => 'open_contact']) }}" class="flex-1 text-center px-6 py-4 bg-[#6A8F3B] text-white rounded-xl hover:bg-[#5a7a2f] transition font-bold text-lg shadow-lg">
                                {{ __('Login to Contact') }}
                            </a>
                        @endauth
                    </div>
                    
                    <!-- Share Buttons -->
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="text-sm font-bold text-gray-700 mb-3">{{ __('Share this deal') }}</div>
                        <div class="flex gap-3">
                            @php
                                $shareText = "عرضي لزيت الزيتون متوفر الآن على منصة الزين! 🫒 شوف السعر والتفاصيل من هنا:\n" . route('listings.show', $listing);
                                $waUrl = "https://wa.me/?text=" . urlencode($shareText);
                                $fbUrl = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode(route('listings.show', $listing));
                            @endphp
                            <!-- WhatsApp Share -->
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="flex-1 px-4 py-3 bg-[#25D366] text-white rounded-xl hover:bg-[#20bd5a] transition font-bold text-sm shadow-sm flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                {{ __('Share on WhatsApp') }}
                            </a>
                            <!-- Facebook Share -->
                            <a href="{{ $fbUrl }}" onclick="if (navigator.share) { event.preventDefault(); navigator.share({ title: 'منصة الزين - ZinToop', text: 'عرضي لزيت الزيتون متوفر الآن على منصة الزين! 🫒 شوف السعر والتفاصيل من هنا:', url: '{{ route('listings.show', $listing) }}' }).catch(err => { window.open(this.href, '_blank'); }); }" target="_blank" rel="noopener noreferrer" class="flex-1 px-4 py-3 bg-[#1877F2] text-white rounded-xl hover:bg-[#166fe5] transition font-bold text-sm shadow-sm flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                {{ __('Share on Facebook') }}
                            </a>
                        </div>
                        @auth
                            @if(auth()->id() === $listing->seller_id && empty(auth()->user()->phone))
                                <div class="mt-3 text-center text-xs text-amber-600 font-medium">
                                    <a href="{{ route('profile.edit') }}" class="hover:underline">{{ __('Add your phone number so buyers can contact you directly') }}</a>
                                </div>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <div class="mt-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-6">{{ __('Similar Products') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
                @php
                    $relatedListings = \App\Models\Listing::with(['product', 'seller.addresses'])
                        ->where('status', 'active')
                        ->where('id', '!=', $listing->id)
                        ->where(function($query) use ($listing) {
                            $query->whereHas('product', function($q) use ($listing) {
                                $q->where('type', $listing->product->type);
                            });
                        })
                        ->latest()
                        ->limit(4)
                        ->get();
                @endphp

                @foreach($relatedListings as $related)
                    @php
                        $relatedMedia = is_array($related->media ?? null) && count($related->media ?? []) > 0
                            ? $related->media[0]
                            : null;
                        $relatedVariety = $varietyLabels[strtolower($related->product->variety ?? '')] ?? __($related->product->variety);
                    @endphp
                    <a href="{{ route('listings.show', $related) }}" class="group overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-md transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                        <div class="relative flex h-36 items-center justify-center overflow-hidden bg-gradient-to-br from-[#173924] via-[#577d3d] to-[#d0b363] sm:h-44">
                            @if($relatedMedia)
                                <img src="{{ asset('storage/' . $relatedMedia) }}"
                                     alt="{{ $relatedVariety }}"
                                     class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                     loading="lazy"
                                     onerror="this.style.display='none'">
                            @else
                                <div class="relative grid h-full w-full place-items-center overflow-hidden bg-[radial-gradient(circle_at_28%_24%,rgba(255,255,255,.2),transparent_28%),linear-gradient(145deg,#173924,#577d3d_55%,#d0b363)]">
                                    <svg class="h-24 w-24 text-white/90 drop-shadow-xl" viewBox="0 0 100 100" fill="none" aria-hidden="true"><path d="M50 87V43m0 27L29 53m21 11 21-25" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><path d="M48 47C29 46 24 33 28 22c15 0 24 9 22 25Zm5 12c17-1 24-12 20-23-15 0-23 9-20 23Zm-5 17C31 75 26 65 30 55c14 0 21 8 18 21Z" fill="#c3df91"/><circle cx="51" cy="62" r="4" fill="#f3d985"/></svg>
                                    <span class="absolute bottom-3 rounded-full border border-white/30 bg-black/20 px-3 py-1 text-xs font-bold text-white backdrop-blur">{{ $related->product->type === 'olive' ? __('Olives') : __('Olive Oil') }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="p-3 sm:p-5">
                            <h3 class="mb-2 line-clamp-2 min-h-10 text-sm font-extrabold leading-5 text-gray-900 sm:min-h-12 sm:text-base sm:leading-6">{{ $relatedVariety }}</h3>
                            <div class="text-base font-black text-[#527b32] sm:text-lg">
                                @if($related->price == 0)
                                    <span class="text-base font-bold text-[#527b32]">{{ __('Price on request') }}</span>
                                @else
                                    @php $relPrice = (float)($related->product->price ?? $related->price); @endphp
                                    {{ fmod($relPrice, 1.0) == 0.0 ? number_format($relPrice, 0, '.', '') : (($related->currency ?? 'TND') === 'TND' ? number_format($relPrice, 3, '.', '') : number_format($relPrice, 2, '.', '')) }} 
                                    @if($related->currency === 'USD')
                                        $
                                    @elseif($related->currency === 'EUR')
                                        €
                                    @else
                                        {{ app()->getLocale() === 'ar' ? 'دينار' : __('TND') }}
                                    @endif
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('listingActions', () => ({
        showContactModal: false,
        showDealModal: false,
        makingDeal: false,
        dealQty: {{ $listing->formatted_min_order ?? 1 }},
        dealPrice: {{ $listing->price }},
        showMapModal: false,
        isFavorite: false,
        map: null,
        userLat: null,
        userLng: null,
        distance: null,
        
        init() {
            // Auto open contact or deal modal if returning from login with intended action
            const urlParams = new URLSearchParams(window.location.search);
            const targetAction = urlParams.get('action');
            if (targetAction === 'open_contact' || targetAction === 'contact') {
                this.showContactModal = true;
            } else if (targetAction === 'open_deal' || targetAction === 'make_deal' || targetAction === 'deal') {
                this.showDealModal = true;
            }

            // Check if listing is favorited
            const favorites = JSON.parse(localStorage.getItem('favorites') || '[]');
            this.isFavorite = favorites.includes({{ $listing->id }});
            
            // Get user's location for distance calculation
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    this.userLat = position.coords.latitude;
                    this.userLng = position.coords.longitude;
                    this.calculateDistance();
                });
            }
        },
        
        calculateDistance() {
            if (!this.userLat || !this.userLng) return;
            
            @if($listing->seller->addresses->first() && $listing->seller->addresses->first()->lat && $listing->seller->addresses->first()->lng)
                const sellerLat = {{ $listing->seller->addresses->first()->lat }};
                const sellerLng = {{ $listing->seller->addresses->first()->lng }};
                
                // Haversine formula to calculate distance
                const R = 6371; // Earth's radius in km
                const dLat = (sellerLat - this.userLat) * Math.PI / 180;
                const dLng = (sellerLng - this.userLng) * Math.PI / 180;
                const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                          Math.cos(this.userLat * Math.PI / 180) * Math.cos(sellerLat * Math.PI / 180) *
                          Math.sin(dLng/2) * Math.sin(dLng/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                this.distance = (R * c).toFixed(1); // Distance in km
            @endif
        },
        
        toggleFavorite() {
            const favorites = JSON.parse(localStorage.getItem('favorites') || '[]');
            const index = favorites.indexOf({{ $listing->id }});
            if (index > -1) {
                favorites.splice(index, 1);
                this.isFavorite = false;
            } else {
                favorites.push({{ $listing->id }});
                this.isFavorite = true;
            }
            localStorage.setItem('favorites', JSON.stringify(favorites));
        },
        
        async submitDeal() {
            if (this.dealQty < {{ $listing->formatted_min_order ?? 1 }}) return;
            this.makingDeal = true;
            
            try {
                const res = await fetch('{{ url('/api/v1/orders') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        buyer_id: {{ auth()->id() ?? 'null' }},
                        seller_id: {{ $listing->seller_id }},
                        listing_id: {{ $listing->id }},
                        qty: this.dealQty,
                        unit: '{{ $listing->unit }}',
                        price_unit: this.dealPrice,
                        payment_method: 'cod'
                    })
                });
                
                const data = await res.json();
                if (data.success || data.data) {
                    // Success, redirect to chat
                    window.location.href = '{{ route('messages.show', ['locale' => app()->getLocale(), 'user' => $listing->seller_id]) }}';
                } else {
                    const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join('\n') : '{{ __("Error creating order.") }}');
                    alert(errMsg);
                }
            } catch (e) {
                alert('{{ __("Network error.") }}');
            } finally {
                this.makingDeal = false;
            }
        },
        
        openLocationInfo() {
            @if($listingAddress && $listingAddress->lat && $listingAddress->lng)
                // Has GPS coordinates - open map
                this.openMap();
            @else
                // No GPS coordinates - show address info alert
                @if($listingAddress)
                    const address = '{{ $listingAddress->governorate ?? '' }}' + 
                                  ('{!! $listingAddress->delegation ?? '' !!}' ? ', {!! $listingAddress->delegation ?? '' !!}' : '');
                    alert('{{ __('Location') }}:\n' + address + '\n\n{{ __('GPS coordinates not available for this location.') }}');
                @else
                    alert('{{ __('No location information available for this seller.') }}');
                @endif
            @endif
        },
        
        openMap() {
            this.showMapModal = true;
            setTimeout(() => {
                if (!this.map) {
                    @if($listingAddress && $listingAddress->lat && $listingAddress->lng)
                        try {
                            const lat = {{ $listingAddress->lat }};
                            const lng = {{ $listingAddress->lng }};
                            
                            // Initialize map
                            this.map = L.map('map').setView([lat, lng], 13);
                            
                            // Add tile layer
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                attribution: '© OpenStreetMap contributors',
                                maxZoom: 19
                            }).addTo(this.map);
                            
                            // Add seller marker (red)
                            L.marker([lat, lng]).addTo(this.map)
                                .bindPopup('<b>{{ addslashes($listing->seller->name) }}</b><br>{{ addslashes($listingAddress->governorate ?? '') }}')
                                .openPopup();
                            
                            // Add user marker (blue) if location available
                            if (this.userLat && this.userLng) {
                                const userIcon = L.divIcon({
                                    className: 'custom-user-marker',
                                    html: '<div style="background: #3B82F6; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
                                    iconSize: [20, 20]
                                });
                                L.marker([this.userLat, this.userLng], {icon: userIcon}).addTo(this.map)
                                    .bindPopup('<b>{{ __('Your Current Location') }}</b>');
                                
                                // Draw line between user and seller
                                L.polyline([[this.userLat, this.userLng], [lat, lng]], {
                                    color: '#6A8F3B',
                                    weight: 3,
                                    opacity: 0.7,
                                    dashArray: '10, 10'
                                }).addTo(this.map);
                                
                                // Fit map to show both markers
                                const bounds = L.latLngBounds([[this.userLat, this.userLng], [lat, lng]]);
                                this.map.fitBounds(bounds, {padding: [50, 50]});
                            }
                            
                            // Force map to recalculate size
                            setTimeout(() => {
                                this.map.invalidateSize();
                            }, 100);
                        } catch (error) {
                            console.error('Error initializing map:', error);
                        }
                    @endif
                }
            }, 100);
        },
        
        openInMaps() {
            @if($listing->seller->addresses->first() && $listing->seller->addresses->first()->lat && $listing->seller->addresses->first()->lng)
                const lat = {{ $listing->seller->addresses->first()->lat }};
                const lng = {{ $listing->seller->addresses->first()->lng }};
                
                // Detect device and open appropriate map app
                const isMobile = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
                const isApple = /iPhone|iPad|iPod/i.test(navigator.userAgent);
                
                if (isMobile) {
                    if (isApple) {
                        window.open(`maps://maps.apple.com/?q=${lat},${lng}`, '_blank');
                    } else {
                        window.open(`geo:${lat},${lng}?q=${lat},${lng}`, '_blank');
                    }
                } else {
                    window.open(`https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`, '_blank');
                }
            @endif
        },
        
        scrollToLocation() {
            const locationEl = document.querySelector('[data-seller-location]');
            if (locationEl) {
                locationEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                locationEl.classList.add('ring-4', 'ring-[#C8A356]', 'ring-opacity-50');
                setTimeout(() => {
                    locationEl.classList.remove('ring-4', 'ring-[#C8A356]', 'ring-opacity-50');
                }, 2000);
            }
        }
    }));
});
</script>
@endpush
