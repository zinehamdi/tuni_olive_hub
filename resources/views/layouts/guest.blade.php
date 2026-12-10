<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ __('ltr') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <!-- SEO Meta Tags -->
        @php
            $locale = app()->getLocale();
            $defaultGuestTitle = match($locale) {
                'ar' => 'زين توب | التسجيل والدخول إلى المنظومة الوطنية لزيت الزيتون',
                'fr' => 'ZinToop | Inscription et Connexion à la Plateforme',
                default => 'ZinToop | Registration & Login to the Olive Oil Platform',
            };
            $defaultGuestDesc = match($locale) {
                'ar' => 'أنشئ حسابك المجاني في منصة زين توب (ZinToop) للتواصل المباشر مع الفلاحين، أصحاب المعاصر، المعلبين، والمصدرين في تونس بـ 0% عمولة.',
                'fr' => 'Créez votre compte gratuit sur ZinToop pour connecter directement producteurs, moulins, conditionneurs et exportateurs en Tunisie (0% commission).',
                default => 'Create your free account on ZinToop to connect directly with olive farmers, mills, bottlers, and exporters in Tunisia (0% commission).',
            };
            $defaultGuestKeywords = match($locale) {
                'ar' => 'الشملالي, الشتوي, أصناف الزيتون في تونس, أنواع الزيتون التونسي, أحسن أنواع زيت الزيتون في العالم, أحسن أصناف الزيتون في العالم, أكبر سوق زيت زيتون, أسعار زيت الزيتون في تونس, أسعار زيت الزيتون في العالم, أسهل طريقة لترويج وشراء زيت الزيتون, زيت الزيتون التونسي, سوق زيت الزيتون, زين توب',
                'fr' => 'variétés d\'olives tunisiennes, chemlali, chetoui, olives en tunisie, meilleures huiles d\'olive au monde, meilleures variétés d\'olivier, le plus grand marché d\'huile d\'olive, prix d\'huile d\'olive en tunisie, prix mondial d\'huile d\'olive, moyen le plus facile pour vendre et acheter l\'huile d\'olive, huile d\'olive tunisie, zintoop',
                default => 'chemlali, chetoui, tunisian olive varieties, varieties of olives in tunisia, best olive oil varieties in the world, best olive tree varieties, largest olive oil marketplace, olive oil prices in tunisia, global olive oil prices, easiest way to buy and sell olive oil, tunisian olive oil, zintoop',
            };
        @endphp
        <title>@yield('title', $defaultGuestTitle . ' - ' . config('app.name'))</title>
        <meta name="description" content="@yield('description', $defaultGuestDesc)">
        <meta name="keywords" content="@yield('keywords', $defaultGuestKeywords)">
        <meta name="author" content="{{ $locale === 'ar' ? 'زين توب' : 'ZinToop' }}">
        <meta name="robots" content="index, follow">
        
        <meta name="facebook-domain-verification" content="8b9o5r7q1jz9762hqdi15atqy5iwae" />
        <meta property="fb:app_id" content="2280950462734613">
        
        <!-- Open Graph Meta Tags -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="ZinToop">
        <meta property="og:title" content="@yield('og_title', $defaultGuestTitle)">
        <meta property="og:description" content="@yield('og_description', $defaultGuestDesc)">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="@yield('og_image', asset('images/zintoop-register-card-v5.jpg') . '?v=20260916')">
        <meta property="og:image:secure_url" content="@yield('og_image', asset('images/zintoop-register-card-v5.jpg') . '?v=20260916')">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:locale" content="{{ $locale === 'ar' ? 'ar_TN' : ($locale === 'fr' ? 'fr_FR' : 'en_US') }}">
        
        <!-- Twitter Card Meta Tags -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="@yield('twitter_title', $defaultGuestTitle)">
        <meta name="twitter:description" content="@yield('twitter_description', $defaultGuestDesc)">
        <meta name="twitter:image" content="@yield('twitter_image', asset('images/zintoop-register-card-v5.jpg') . '?v=20260916')">
        
        <!-- Alternate Language Links (locale-prefixed — NOT query params) -->
        @php
            $guestPath = preg_replace('#^/(ar|fr|en)#', '', parse_url(url()->current(), PHP_URL_PATH)) ?: '/';
            $guestLocale = app()->getLocale() ?: 'ar';
        @endphp
        <link rel="alternate" hreflang="ar" href="{{ url('ar' . $guestPath) }}">
        <link rel="alternate" hreflang="fr" href="{{ url('fr' . $guestPath) }}">
        <link rel="alternate" hreflang="en" href="{{ url('en' . $guestPath) }}">
        <!-- x-default → /en for international visitors -->
        <link rel="alternate" hreflang="x-default" href="{{ url('en' . $guestPath) }}">

        <!-- Canonical URL — current locale version of this page -->
        <link rel="canonical" href="{{ url($guestLocale . $guestPath) }}">
        
        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/zintoop-logo.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/zintoop-logo.png') }}">

        <!-- Scripts -->
        @if(app()->environment('production') || file_exists(public_path('build/manifest.json')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @stack('head')
        <x-meta-pixel />
    </head>
    <body class="font-sans text-gray-900 antialiased" style="font-family: 'Segoe UI', 'Tahoma', 'Geneva', 'Verdana', 'Arial', sans-serif;">
        <x-guest-navbar />

        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-24 pb-12 bg-gray-100">
            <!-- Hide the simple logo since we now have the navbar logo -->
            <div class="hidden">
                <a href="/">
                    <x-application-logo class="h-16 w-auto fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg" style="max-width: 800px;">
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </div>
        @include("components.cookie-consent")
        <script>
        function profileImagesHandler() {
            return {
                profilePreview: null,
                coverPreviews: [],
                handleProfileChange(event) {
                    const file = event.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            this.profilePreview = e.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                },
                handleCoverChange(event) {
                    let files = Array.from(event.target.files);
                    if (files.length > 5) {
                        alert(@json(__('You can choose up to 5 photos. Any image, any size - will be optimized automatically')));
                        files = files.slice(0, 5);
                        try {
                            const dt = new DataTransfer();
                            files.forEach(file => dt.items.add(file));
                            event.target.files = dt.files;
                        } catch (e) {}
                    }
                    this.coverPreviews = [];
                    files.forEach(file => {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            this.coverPreviews.push(e.target.result);
                        };
                        reader.readAsDataURL(file);
                    });
                },
                removeCover(index) {
                    this.coverPreviews.splice(index, 1);
                    const input = document.getElementById('cover_photos');
                    if (input) {
                        const dt = new DataTransfer();
                        const files = Array.from(input.files);
                        files.forEach((file, i) => {
                            if (i !== index) dt.items.add(file);
                        });
                        input.files = dt.files;
                    }
                }
            };
        }
        </script>
</body>
</html>
