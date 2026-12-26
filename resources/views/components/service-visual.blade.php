@props([
    'type' => 'mkt_1',
    'locale' => app()->getLocale(),
])

@php
    $isAr = $locale === 'ar';
    $isFr = $locale === 'fr';
@endphp

<div class="relative h-36 w-full overflow-hidden bg-[radial-gradient(circle_at_78%_20%,rgba(200,163,86,.12),transparent_42%),linear-gradient(135deg,#0A170D,#132917_56%,#0C1D10)] border-b border-white/10 select-none">

    {{-- Shared vector art layer keeps every service illustration in the same visual family. --}}
    <svg class="pointer-events-none absolute inset-0 m-auto h-32 w-48 text-[#d6bd73]/20" viewBox="0 0 240 150" fill="none" aria-hidden="true">
        <circle cx="120" cy="75" r="56" stroke="currentColor" stroke-width=".8" stroke-dasharray="3 5" />
        <circle cx="120" cy="75" r="43" stroke="currentColor" stroke-width=".6" />
        <path d="M0 122c39-22 57-9 93-22 34-12 72-23 147-2v52H0v-28Z" fill="#6a8f3b" fill-opacity=".12" />
        <g stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            @if($type === 'mkt_1')
                <path d="M84 105V53h72v52M96 90l15-17 13 9 22-25M138 57h8v8"/><circle cx="98" cy="64" r="4"/><circle cx="144" cy="82" r="4"/>
            @elseif($type === 'mkt_2')
                <path d="M74 53h67a9 9 0 0 1 9 9v28a9 9 0 0 1-9 9h-34l-20 15V99h-13a9 9 0 0 1-9-9V62a9 9 0 0 1 9-9Z"/><path d="M91 71h42m-42 13h29"/>
            @elseif($type === 'mkt_3')
                <path d="M93 50c-8 8-5 25 9 39s31 17 39 9l9-9-18-15-10 9c-6-2-12-8-14-14l9-10-15-18-9 9Z"/>
            @elseif($type === 'mkt_4')
                <path d="M77 58h86v57H77zM77 72h86M94 92h18m8 0h26"/><circle cx="87" cy="65" r="1" fill="currentColor"/><circle cx="94" cy="65" r="1" fill="currentColor"/><path d="m129 83 9 9 16-17"/>
            @elseif($type === 'mkt_5')
                <path d="M108 41h24v13l9 11v48H99V65l9-11V41Z"/><path d="M104 79h32v22h-32zM120 84a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z"/>
            @elseif($type === 'dev_web')
                <rect x="67" y="47" width="106" height="66" rx="7"/><path d="M67 62h106m-89 34 14-16 12 9 20-20m-5 0h5v5"/><path d="M110 113v8m-20 0h60"/>
            @elseif($type === 'dev_export')
                <circle cx="120" cy="78" r="40"/><path d="M80 78h80M120 38c-26 22-26 58 0 80m0-80c26 22 26 58 0 80M92 52h56m-56 52h56"/><path d="m149 43 15 1-1 15"/>
            @elseif($type === 'dev_app')
                <rect x="94" y="35" width="52" height="86" rx="10"/><path d="M110 47h20m-8 62h-4"/><rect x="103" y="58" width="34" height="36" rx="4"/><path d="m110 78 7 7 14-16"/>
            @elseif($type === 'dev_erp')
                <path d="M77 102V68h33v34m8 0V48h34v54m-65 0h84M86 84h15m26-19h14m-14 13h14"/><path d="m89 57 20-10 14 7 22-17"/>
            @elseif($type === 'cons_legal')
                <path d="M120 39v66m-35-48h70m-56 0-18 29h36L99 57Zm38 0-18 29h36l-18-29ZM101 112h38"/><path d="m108 40 12-9 12 9"/>
            @elseif($type === 'cons_contract')
                <path d="M88 37h43l22 22v57H88V37Z"/><path d="M131 37v23h22m-51 13h27m-27 12h27m-27 12h17"/><path d="m106 103 7 7 14-15"/>
            @else
                <path d="M76 111V87h17v24m10 0V68h17v43m10 0V52h17v59m10 0V39h17v72"/><path d="m77 76 26-15 18 6 30-28m-10 1h10v10"/>
            @endif
        </g>
    </svg>

    @switch($type)
        {{-- 1. PAGE GROWTH --}}
        @case('mkt_1')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-2">
                <div class="flex-1 bg-white/10 backdrop-blur-sm border border-white/15 rounded-xl p-2.5 space-y-1.5 group-hover:scale-[1.03] transition-transform duration-300">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-gradient-to-br from-[#8dc04c] to-[#C8A356] flex items-center justify-center text-[#0C1A0F]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19.5 4.5C13 4 7 7.5 6 13c-.8 4.1 2.6 7.2 6.1 6.3C17.5 18 20 11.5 19.5 4.5Z" fill="currentColor"/><path d="M5 20c2.5-5.5 6-8.5 11-11" stroke="#f8f5e8" stroke-width="1.4" stroke-linecap="round"/></svg></span>
                        <div class="space-y-1 flex-1">
                            <div class="h-1.5 w-16 bg-white/80 rounded-full"></div>
                            <div class="h-1 w-10 bg-white/40 rounded-full"></div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-white/10">
                        <span class="text-[10px] font-bold text-emerald-300">{{ $isAr ? 'هدف نمو الصفحة' : ($isFr ? 'Objectif de croissance' : 'Page growth goal') }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-emerald-500/25 text-emerald-200 text-[9px] font-black">{{ $isAr ? 'تقديري' : ($isFr ? 'Estimé' : 'Estimate') }}</span>
                    </div>
                </div>
                <svg class="w-24 h-24 shrink-0 group-hover:translate-y-[-2px] transition-transform duration-300" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <path d="M10 78 L32 62 L52 67 L74 36 L90 22" stroke="#8DC04C" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M10 78 L32 62 L52 67 L74 36 L90 22 L90 88 L10 88 Z" fill="url(#growthGrad)" opacity="0.3"/>
                    <circle cx="90" cy="22" r="5" fill="#C8A356" stroke="#FFFFFF" stroke-width="2"/>
                    <defs>
                        <linearGradient id="growthGrad" x1="50" y1="22" x2="50" y2="88" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#8DC04C"/>
                            <stop offset="1" stop-color="#8DC04C" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            @break

        {{-- 2. MESSAGING CAMPAIGN --}}
        @case('mkt_2')
            <div class="relative h-full w-full p-3.5 flex flex-col justify-center gap-2">
                <div class="self-start max-w-[82%] bg-white/15 backdrop-blur-sm border border-white/15 text-white text-[10px] font-semibold px-3 py-1.5 rounded-2xl rounded-tr-sm shadow group-hover:translate-x-0.5 transition-transform">
                    {{ $isAr ? 'السلام عليكم، بقداش لتر الزيت البكر؟' : ($isFr ? 'Bonjour, prix du litre SVP ?' : 'Hi! Price per liter?') }}
                </div>
                <div class="self-end max-w-[82%] bg-gradient-to-r from-[#6A8F3B] to-emerald-600 text-white text-[10px] font-bold px-3 py-1.5 rounded-2xl rounded-tl-sm shadow-lg flex items-center gap-1.5 group-hover:-translate-x-0.5 transition-transform">
                    <span>✓✓</span>
                    <span>{{ $isAr ? 'مرحباً! متوفر لدينا الآن، ابعثلنا الكمية' : ($isFr ? 'Disponible ! Quelle quantité ?' : 'Available now! Tell us qty') }}</span>
                </div>
                <div class="flex items-center justify-between pt-0.5 text-[9.5px] text-amber-300 font-bold">
                    <span class="inline-flex items-center gap-1.5"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.7 8.7 0 0 1-3-.5L4 20l1.5-4A7.2 7.2 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>Messenger &amp; WhatsApp</span>
                    <span class="px-2 py-0.5 rounded-full bg-[#C8A356]/20 border border-[#C8A356]/40 text-[#F5E5C0]">{{ $isAr ? 'استفسارات مؤهلة' : ($isFr ? 'Contacts qualifiés' : 'Qualified inquiries') }}</span>
                </div>
            </div>
            @break

        {{-- 3. PHONE CALLS --}}
        @case('mkt_3')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-3">
                <div class="relative flex items-center justify-center w-20 h-20 shrink-0">
                    <span class="absolute inset-1 rounded-full border border-[#C8A356]/30"></span>
                    <span class="absolute inset-3 rounded-full border border-emerald-400/40"></span>
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#C8A356] to-amber-600 flex items-center justify-center shadow-lg group-hover:rotate-6 transition-transform">
                        <svg class="w-6 h-6 text-[#0C1A0F]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.61 21 3 13.39 3 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.25 1.01l-2.2 2.2z"/>
                        </svg>
                    </div>
                </div>
                <div class="flex-1 bg-white/10 border border-white/15 rounded-xl p-2.5 space-y-1.5">
                    <div class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>{{ $isAr ? 'مكالمة حريف مباشر' : ($isFr ? 'Appel Client Direct' : 'Incoming Lead Call') }}</span>
                    </div>
                    <div class="text-xs font-black text-white" dir="ltr">+216 •• ••• •84</div>
                    <div class="text-[9.5px] text-amber-200 font-semibold">{{ $isAr ? 'متابعة الاتصالات المهتمة' : ($isFr ? 'Suivi des appels intéressés' : 'Follow-up for interested callers') }}</div>
                </div>
            </div>
            @break

        {{-- 4. PRO WEB/STORE PACKAGE --}}
        @case('mkt_4')
            <div class="relative h-full w-full p-3 flex items-center justify-center">
                <div class="w-full bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl overflow-hidden shadow-lg group-hover:scale-[1.02] transition-transform">
                    <div class="bg-black/30 px-2.5 py-1 flex items-center justify-between border-b border-white/10">
                        <div class="flex gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <span class="text-[9px] text-gray-300 font-mono">store.zintoop.com</span>
                    </div>
                    <div class="p-2.5 flex items-center justify-between gap-2">
                        <div class="space-y-1">
                            <div class="text-[10.5px] font-black text-white">{{ $isAr ? 'متجر إلكتروني واضح' : ($isFr ? 'Boutique en ligne' : 'Online storefront') }}</div>
                            <div class="flex items-center gap-2 text-[9.5px] font-bold">
                                <span class="text-emerald-300">{{ $isAr ? 'تجربة شراء واضحة' : ($isFr ? 'Parcours simple' : 'Clear buying journey') }}</span>
                                <span class="text-[#F5E5C0]">{{ $isAr ? 'هدف: طلبات مؤهلة' : ($isFr ? 'Objectif : demandes' : 'Goal: qualified orders') }}</span>
                            </div>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#6A8F3B] to-[#C8A356] flex items-center justify-center text-white font-black text-sm shadow">
                            ↗
                        </div>
                    </div>
                </div>
            </div>
            @break

        {{-- 5. BRAND & LABEL DESIGN --}}
        @case('mkt_5')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-3">
                <!-- Stylized Luxury Olive Oil Bottle SVG -->
                <svg class="w-20 h-28 shrink-0 group-hover:scale-105 transition-transform duration-300" viewBox="0 0 80 110" fill="none" aria-hidden="true">
                    <rect x="33" y="6" width="14" height="10" rx="2" fill="#C8A356"/>
                    <path d="M34 16 H46 L48 30 C56 35 60 44 60 56 V96 C60 101 56 104 50 104 H30 C24 104 20 101 20 96 V56 C20 44 24 35 32 30 Z" fill="#1E3F20" stroke="#8DC04C" stroke-width="2"/>
                    <rect x="24" y="48" width="32" height="36" rx="4" fill="#FDF8EC" stroke="#C8A356" stroke-width="1.5"/>
                    <circle cx="40" cy="60" r="6" fill="#6A8F3B"/>
                    <rect x="29" y="70" width="22" height="3" rx="1.5" fill="#0C1A0F"/>
                    <rect x="32" y="76" width="16" height="2.5" rx="1.2" fill="#C8A356"/>
                </svg>
                <div class="flex-1 space-y-2">
                    <div class="text-[10.5px] font-black text-[#F5E5C0]">{{ $isAr ? 'هوية وملصق للعلامة' : ($isFr ? 'Identité & étiquette' : 'Brand identity & label') }}</div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-[#0C1A0F] border border-white/40" title="Dark Olive"></span>
                        <span class="w-5 h-5 rounded-full bg-[#6A8F3B] border border-white/40" title="Olive Green"></span>
                        <span class="w-5 h-5 rounded-full bg-[#C8A356] border border-white/40" title="Gold"></span>
                        <span class="w-5 h-5 rounded-full bg-[#FDF8EC] border border-white/40" title="Cream"></span>
                    </div>
                    <div class="inline-flex items-center gap-1.5 text-[9.5px] text-emerald-200 font-semibold"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V4h10v4M7 17H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-2m-10-3h8v6H7z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M17 11h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>CMYK + 3D Mockup {{ $isAr ? 'جاهز للطباعة' : 'Print-Ready' }}</div>
                </div>
            </div>
            @break

        {{-- 6. DIGITAL MILL STOREFRONT --}}
        @case('dev_web')
            <div class="relative h-full w-full p-3 flex items-center justify-center gap-2">
                <div class="flex-1 bg-white/10 border border-white/20 rounded-xl p-2 space-y-1.5 group-hover:-translate-y-0.5 transition-transform">
                    <div class="flex items-center justify-between text-[9px] text-blue-300 font-bold">
                        <span>🌐 {{ $isAr ? 'موقع معصرة متجاوب' : 'Mill Web Storefront' }}</span>
                        <span>SEO ✓</span>
                    </div>
                    <div class="h-10 rounded-lg bg-gradient-to-r from-emerald-800/70 to-blue-900/60 border border-white/10 flex items-center justify-between px-2.5">
                        <span class="text-[10px] font-bold text-white">🫒 {{ $isAr ? 'معصرتك أونلاين' : 'Your Mill Online' }}</span>
                        <span class="text-sm">📍</span>
                    </div>
                </div>
                <div class="w-11 h-24 bg-white/15 border border-white/25 rounded-xl p-1 flex flex-col items-center justify-between shrink-0 group-hover:translate-y-0.5 transition-transform">
                    <div class="w-4 h-0.5 bg-white/40 rounded-full"></div>
                    <span class="text-base">🗺️</span>
                    <span class="text-[7px] text-emerald-300 font-bold">MAPS</span>
                </div>
            </div>
            @break

        {{-- 7. GLOBAL EXPORTER DIGITAL SUITE --}}
        @case('dev_export')
            <div class="relative h-full w-full p-3 flex flex-col justify-center gap-2">
                <div class="bg-white/10 border border-white/20 rounded-xl p-2.5 flex items-center justify-between group-hover:scale-[1.02] transition-transform">
                    <div>
                        <div class="text-[10px] font-black text-white">🛒 {{ $isAr ? 'متجر تصدير دولي' : ($isFr ? 'Boutique Export' : 'Global E-Store') }}</div>
                        <div class="flex gap-1 mt-1">
                            <span class="px-1.5 py-0.5 rounded bg-blue-500/30 text-blue-100 text-[9px] font-bold">€ EUR</span>
                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/30 text-emerald-100 text-[9px] font-bold">$ USD</span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-500/30 text-amber-100 text-[9px] font-bold">TND</span>
                        </div>
                    </div>
                    <div class="text-center bg-white/10 px-2 py-1.5 rounded-lg border border-white/15">
                        <div class="text-sm">🔬</div>
                        <div class="text-[8px] font-bold text-emerald-300">LAB PDF</div>
                    </div>
                </div>
                <div class="flex justify-between text-[9px] text-gray-300 font-semibold px-1">
                    <span>🌍 AR / FR / EN</span>
                    <span class="text-[#F5E5C0]">💳 Stripe / PayPal / Flouci</span>
                </div>
            </div>
            @break

        {{-- 8. VIP BRAND MOBILE APP --}}
        @case('dev_app')
            <div class="relative h-full w-full p-3 flex items-center justify-center gap-3">
                <div class="w-16 h-28 rounded-2xl bg-[#071009] border-2 border-blue-400/60 p-1.5 flex flex-col justify-between shadow-xl group-hover:-rotate-3 transition-transform shrink-0">
                    <div class="w-6 h-1 bg-white/30 rounded-full mx-auto"></div>
                    <div class="bg-blue-500/30 border border-blue-400/40 rounded-lg p-1 text-center">
                        <div class="text-xs">📱</div>
                        <div class="text-[7px] font-bold text-white">APP VIP</div>
                    </div>
                    <div class="h-2 bg-emerald-500/50 rounded-full"></div>
                </div>
                <div class="flex-1 space-y-1.5">
                    <div class="bg-white/15 border border-white/20 rounded-xl px-2.5 py-1.5 text-[9.5px] text-white font-semibold shadow">
                        🔔 {{ $isAr ? 'إشعار فوري: شحنة جديدة!' : ($isFr ? 'Notification : Nouvelle offre' : 'Push: New Shipment!') }}
                    </div>
                    <div class="flex gap-1.5 text-[9px] font-bold">
                        <span class="px-2 py-0.5 rounded-lg bg-white/10 text-gray-200"> iOS</span>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/20 text-emerald-200">🤖 Android</span>
                    </div>
                </div>
            </div>
            @break

        {{-- 9. OLIVE SUPPLY CHAIN & ERP --}}
        @case('dev_erp')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-2.5">
                <!-- Twin Oil Tank Gauges -->
                <div class="flex items-end gap-2 bg-white/10 border border-white/15 rounded-xl p-2.5 h-24 shrink-0">
                    <div class="w-7 h-16 rounded-md bg-black/40 border border-white/20 relative overflow-hidden flex items-end">
                        <div class="w-full h-[78%] bg-gradient-to-t from-[#C8A356] to-amber-300 group-hover:h-[85%] transition-all duration-500"></div>
                        <span class="absolute inset-0 flex items-center justify-center text-[8px] font-black text-white drop-shadow">T1</span>
                    </div>
                    <div class="w-7 h-16 rounded-md bg-black/40 border border-white/20 relative overflow-hidden flex items-end">
                        <div class="w-full h-[60%] bg-gradient-to-t from-[#6A8F3B] to-emerald-400 group-hover:h-[72%] transition-all duration-500"></div>
                        <span class="absolute inset-0 flex items-center justify-center text-[8px] font-black text-white drop-shadow">T2</span>
                    </div>
                </div>
                <div class="flex-1 space-y-1.5">
                    <div class="text-[10px] font-black text-blue-300">⚙️ {{ $isAr ? 'لوحة تحكم المعصرة' : 'Mill ERP Telemetry' }}</div>
                    <div class="bg-white/10 rounded-lg px-2 py-1 flex justify-between text-[9.5px] font-bold text-white">
                        <span>{{ $isAr ? 'الاستخلاص' : 'Yield' }}</span>
                        <span class="text-emerald-300">19.4%</span>
                    </div>
                    <div class="bg-white/10 rounded-lg px-2 py-1 flex justify-between text-[9.5px] font-bold text-white">
                        <span>{{ $isAr ? 'الخزانات' : 'Tanks' }}</span>
                        <span class="text-[#F5E5C0]">42,500 L</span>
                    </div>
                </div>
            </div>
            @break

        {{-- 10. EXPORT LEGAL CONSULTATION --}}
        @case('cons_legal')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-2">
                <svg class="w-28 h-24 shrink-0 group-hover:scale-105 transition-transform" viewBox="0 0 120 90" fill="none" aria-hidden="true">
                    <circle cx="28" cy="64" r="7" fill="#C8A356"/>
                    <text x="16" y="82" fill="#F5E5C0" font-size="9" font-weight="bold">TN 🇹🇳</text>
                    <path d="M32 58 Q60 18 92 26" stroke="#8DC04C" stroke-width="2.5" stroke-dasharray="4 3" stroke-linecap="round"/>
                    <path d="M32 62 Q70 50 96 58" stroke="#C8A356" stroke-width="2" stroke-dasharray="4 3" stroke-linecap="round"/>
                    <circle cx="94" cy="26" r="5" fill="#10B981"/>
                    <text x="84" y="17" fill="#A7F3D0" font-size="8" font-weight="bold">EU 🇪🇺</text>
                    <circle cx="98" cy="58" r="5" fill="#10B981"/>
                    <text x="85" y="74" fill="#A7F3D0" font-size="8" font-weight="bold">GCC 🌍</text>
                </svg>
                <div class="flex-1 bg-white/10 border border-emerald-400/30 rounded-xl p-2 text-center space-y-1">
                    <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-500/25 text-emerald-200 text-[9px] font-black border border-emerald-400/40">CUSTOMS OK ✓</span>
                    <div class="text-[10px] font-bold text-white">{{ $isAr ? 'تراخيص وجمركة' : ($isFr ? 'Douane & Licences' : 'Export & Customs') }}</div>
                </div>
            </div>
            @break

        {{-- 11. INTERNATIONAL TRADE CONTRACTS --}}
        @case('cons_contract')
            <div class="relative h-full w-full p-3.5 flex items-center justify-center gap-3">
                <div class="w-24 bg-[#FDFBF7] text-[#0C1A0F] rounded-xl p-2.5 shadow-lg border border-[#C8A356] space-y-1.5 group-hover:-rotate-2 transition-transform shrink-0">
                    <div class="flex items-center justify-between">
                        <span class="text-[8px] font-black text-[#6A8F3B]">CONTRACT</span>
                        <span class="text-[10px]">⚖️</span>
                    </div>
                    <div class="h-1 w-full bg-gray-300 rounded"></div>
                    <div class="h-1 w-4/5 bg-gray-300 rounded"></div>
                    <div class="h-1 w-full bg-gray-300 rounded"></div>
                    <div class="flex justify-end pt-1">
                        <span class="w-5 h-5 rounded-full bg-gradient-to-br from-[#C8A356] to-amber-600 text-[9px] text-white flex items-center justify-center shadow">✓</span>
                    </div>
                </div>
                <div class="flex-1 space-y-1.5">
                    <div class="text-[10.5px] font-black text-white">✍️ {{ $isAr ? 'حماية قانونية دولية' : 'Secured Trade Terms' }}</div>
                    <div class="flex flex-wrap gap-1">
                        <span class="px-1.5 py-0.5 rounded bg-white/10 text-[9px] text-emerald-200 font-bold">FOB / CIF</span>
                        <span class="px-1.5 py-0.5 rounded bg-white/10 text-[9px] text-amber-200 font-bold">L/C Bank</span>
                    </div>
                </div>
            </div>
            @break

        {{-- 12. MARKET STUDY & PRICE ANALYSIS --}}
        @case('cons_market')
            <div class="relative h-full w-full p-3.5 flex items-center justify-between gap-2.5">
                <svg class="w-28 h-24 shrink-0 group-hover:scale-105 transition-transform" viewBox="0 0 110 80" fill="none" aria-hidden="true">
                    <rect x="10" y="45" width="12" height="25" rx="3" fill="#4ADE80" opacity="0.5"/>
                    <rect x="30" y="34" width="12" height="36" rx="3" fill="#4ADE80" opacity="0.75"/>
                    <rect x="50" y="24" width="12" height="46" rx="3" fill="#8DC04C"/>
                    <rect x="70" y="14" width="12" height="56" rx="3" fill="#C8A356"/>
                    <path d="M12 40 L36 28 L56 18 L86 8" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="86" cy="8" r="4" fill="#C8A356" stroke="#FFFFFF" stroke-width="1.5"/>
                </svg>
                <div class="flex-1 bg-white/10 border border-white/15 rounded-xl p-2 space-y-1">
                    <div class="text-[9.5px] font-black text-[#F5E5C0]">📊 {{ $isAr ? 'تحليل الأسواق العالمية' : 'Global Price Index' }}</div>
                    <div class="flex justify-between text-[9px] text-emerald-200 font-bold">
                        <span>🇪🇺 EU</span>
                        <span>{{ $isAr ? 'فرص السوق' : ($isFr ? 'Marché' : 'Market') }}</span>
                    </div>
                    <div class="flex justify-between text-[9px] text-amber-200 font-bold">
                        <span>🇺🇸 USA</span>
                        <span>{{ $isAr ? 'عرض وطلب' : ($isFr ? 'Offre & demande' : 'Supply & demand') }}</span>
                    </div>
                </div>
            </div>
            @break
    @endswitch
</div>
