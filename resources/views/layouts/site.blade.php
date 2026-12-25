<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f0f0f">
    <meta name="description" content="@yield('meta_description', __('portal.landing.description'))">
    <title>@yield('title', 'TAPBPA') | TAPBPA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tapbpa-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=14">
    <link rel="stylesheet" href="{{ asset('css/website.css') }}?v=5">
</head>
<body>

@php
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
    $isEn = app()->getLocale() === 'en';
    // Clean 5-link Forma top bar (matches dev.tapbpa.co.tz breathing room)
    $topNavItems = [
        ['route' => 'site.about', 'label' => $isEn ? 'About' : 'Kuhusu', 'active' => request()->routeIs('site.about', 'site.leadership')],
        ['route' => 'site.events', 'label' => $isEn ? 'Events' : 'Mapambano', 'active' => request()->routeIs('site.events*')],
        ['route' => 'site.news', 'label' => $isEn ? 'News' : 'Habari', 'active' => request()->routeIs('site.news*')],
        ['route' => 'site.donate', 'label' => $isEn ? 'Donate' : 'Changia', 'active' => request()->routeIs('site.donate*', 'site.sponsors*')],
        ['route' => 'site.contact', 'label' => $isEn ? 'Contact' : 'Mawasiliano', 'active' => request()->routeIs('site.contact')],
    ];
    // Full sitemap inside Forma slide-down drawer & monumental footer
    $navItems = [
        ['route' => 'home', 'label' => $isEn ? 'Home' : 'Mwanzo', 'active' => request()->routeIs('home')],
        ['route' => 'site.about', 'label' => $isEn ? 'About TAPBPA' : 'Kuhusu TAPBPA', 'active' => request()->routeIs('site.about')],
        ['route' => 'site.leadership', 'label' => $isEn ? 'Leadership & Patrons' : 'Uongozi na Walezi', 'active' => request()->routeIs('site.leadership')],
        ['route' => 'site.members', 'label' => $isEn ? 'Members' : 'Wanachama', 'active' => request()->routeIs('site.members')],
        ['route' => 'site.events', 'label' => $isEn ? 'Events & Fights' : 'Mapambano', 'active' => request()->routeIs('site.events*')],
        ['route' => 'site.news', 'label' => $isEn ? 'News & Updates' : 'Habari', 'active' => request()->routeIs('site.news*')],
        ['route' => 'site.gallery', 'label' => $isEn ? 'Gallery' : 'Picha', 'active' => request()->routeIs('site.gallery')],
        ['route' => 'site.sponsors', 'label' => $isEn ? 'Sponsors' : 'Wadhamini', 'active' => request()->routeIs('site.sponsors*')],
        ['route' => 'site.donate', 'label' => $isEn ? 'Donate' : 'Changia', 'active' => request()->routeIs('site.donate*')],
        ['route' => 'site.contact', 'label' => $isEn ? 'Contact' : 'Mawasiliano', 'active' => request()->routeIs('site.contact')],
    ];
@endphp

<!-- Adaptive Fixed Header (exact Forma classes + section-aware dark/light morph) -->
<header class="hdr site-hdr is-on-dark" id="hdr">
    <div class="wrap hdr__inner">
        <a href="{{ route('home') }}" class="hdr__brand" translate="no">
            <img src="{{ asset('images/tapbpa-logo.png') }}" alt="" width="24" height="24">
            <span>TAPBPA<sup>&reg;</sup></span>
        </a>

        <nav class="hdr__nav" aria-label="Main navigation">
            @foreach ($topNavItems as $item)
                <a href="{{ route($item['route']) }}" class="roll-link {{ $item['active'] ? 'is-active' : '' }}">
                    <span>{{ $item['label'] }}</span><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="hdr__right">
            <div class="hdr__meta">
                <div class="hdr__lang" aria-label="{{ __('portal.lang_label') }}">
                    <a href="{{ url('/lang/sw') }}" lang="sw" aria-current="{{ !$isEn ? 'true' : 'false' }}">SW</a>
                    <span>/</span>
                    <a href="{{ url('/lang/en') }}" lang="en" aria-current="{{ $isEn ? 'true' : 'false' }}">EN</a>
                </div>
                @auth
                    <a href="{{ $dashboardUrl ?? url('/office') }}" class="roll-link">
                        <span>{{ __('portal.landing.nav.dashboard') }}</span>
                        <span>{{ __('portal.landing.nav.dashboard') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="roll-link">
                        <span>{{ __('portal.landing.nav.login') }}</span>
                        <span>{{ __('portal.landing.nav.login') }}</span>
                    </a>
                    <a href="{{ route('register') }}" class="roll-link">
                        <span>{{ __('portal.landing.nav.register') }}</span>
                        <span>{{ __('portal.landing.nav.register') }}</span>
                    </a>
                @endauth
            </div>

            <button type="button" class="hdr__menu-btn" id="menu-btn" aria-expanded="false" aria-controls="drawer" aria-label="Menu">
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<!-- Slide-down Drawer Menu -->
<div class="drawer" id="drawer">
    <div class="wrap drawer__grid">
        <nav class="drawer__links" aria-label="Mobile navigation">
            @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="drawer__actions">
            <div class="hdr__lang">
                <a href="{{ url('/lang/sw') }}" aria-current="{{ !$isEn ? 'true' : 'false' }}">Kiswahili</a>
                <span>/</span>
                <a href="{{ url('/lang/en') }}" aria-current="{{ $isEn ? 'true' : 'false' }}">English</a>
            </div>
            @auth
                <a href="{{ $dashboardUrl ?? url('/office') }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
            @else
                <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                <a href="{{ route('login') }}" class="cta-link">{{ __('portal.landing.nav.login') }} {!! $arrow !!}</a>
                <a href="{{ url('/office') }}" class="cta-link">{{ $isEn ? 'Admin Login' : 'Ingia Ofisi (Admin)' }} {!! $arrow !!}</a>
            @endauth
        </div>
    </div>
</div>

@yield('content')

<!-- MONUMENTAL FORMA-STYLE FOOTER (#0f0f0f) -->
<footer class="ftr">
    <div class="wrap">
        <div class="ftr__top">
            <div class="ftr__lead">
                <h3>{{ __('portal.system') }}</h3>
                <p>{{ __('portal.assoc') }}</p>
                @auth
                    <a href="{{ $dashboardUrl ?? url('/office') }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                @else
                    <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                @endauth
            </div>

            <div class="ftr__col">
                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}" class="roll-link">
                        <span>{{ $item['label'] }}</span><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="ftr__col">
                <a href="{{ route('register') }}" class="roll-link"><span>{{ __('portal.landing.nav.register') }}</span><span>{{ __('portal.landing.nav.register') }}</span></a>
                <a href="{{ route('login') }}" class="roll-link"><span>{{ __('portal.landing.nav.login') }}</span><span>{{ __('portal.landing.nav.login') }}</span></a>
                <a href="{{ url('/office') }}" class="roll-link">
                    <span>{{ $isEn ? 'Admin Login' : 'Ingia Admin' }}</span>
                    <span>{{ $isEn ? 'Admin Login' : 'Ingia Admin' }}</span>
                </a>
            </div>

            <div class="ftr__col">
                <a href="{{ url('/lang/sw') }}" class="roll-link"><span>Kiswahili</span><span>Kiswahili</span></a>
                <a href="{{ url('/lang/en') }}" class="roll-link"><span>English</span><span>English</span></a>
            </div>

            <div class="ftr__col">
                <span>S.L.P. 105880, Dar es Salaam</span>
                <span>Dar es Salaam, Tanzania</span>
                <span>NSC 12961 &middot; @tapbpa_tz</span>
                <span>tapbpa.co.tz</span>
            </div>
        </div>

        <div class="ftr__wm" data-wm-hit aria-hidden="true">
            <span class="wm-ch">T</span><span class="wm-ch">A</span><span class="wm-ch">P</span><span class="wm-ch">B</span><span class="wm-ch wm-hit-p">P</span><span class="wm-ch wm-hit-a">A</span><sup class="wm-hit-r">&reg;</sup>
        </div>

        <div class="ftr__bottom">
            <span>{{ __('portal.footer') }}</span>
            <span>{{ __('portal.tagline') }}</span>
        </div>
    </div>
</footer>

<script src="{{ asset('js/landing.js') }}?v=6" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const hdr = document.getElementById('hdr');
    if (!hdr) return;

    const lightSelectors = '.sec-chalk, .sec-white, .band--light';
    const darkSelectors = '.hero, .page-hero, .fight-spotlight, .sec-dark, .band--dark, .ftr';

    function syncNavbarContrast() {
        const y = window.scrollY || window.pageYOffset || 0;
        hdr.classList.toggle('is-scrolled', y > 24);

        // Probe the element sitting directly behind the 72px header (y = 36px)
        const probeY = 36;
        const sections = Array.from(document.querySelectorAll(lightSelectors + ', ' + darkSelectors));
        let onLight = false;

        // Check in DOM order so overlapping .sheet sections (later in DOM) override sticky .hero
        for (const el of sections) {
            const rect = el.getBoundingClientRect();
            if (rect.top <= probeY && rect.bottom > probeY) {
                onLight = el.matches(lightSelectors);
            }
        }

        hdr.classList.remove('is-light');
        hdr.classList.toggle('is-on-light', onLight);
        hdr.classList.toggle('is-on-dark', !onLight);
    }

    window.addEventListener('scroll', syncNavbarContrast, { passive: true });
    window.addEventListener('resize', syncNavbarContrast, { passive: true });
    syncNavbarContrast();
});
</script>
@stack('scripts')
</body>
</html>
