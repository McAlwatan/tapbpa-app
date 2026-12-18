<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f0f0f">
    <meta name="description" content="{{ __('portal.landing.description') }}">
    <title>TAPBPA | {{ __('portal.landing.title') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tapbpa-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=14">
</head>
<body>

@php
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
    $isEn = app()->getLocale() === 'en';
@endphp

<!-- Adaptive Fixed Header -->
<header class="hdr" id="hdr">
    <div class="wrap hdr__inner">
        <a href="{{ url('/') }}" class="hdr__brand">
            <img src="{{ asset('images/tapbpa-logo.png') }}" alt="" width="24" height="24">
            <span>TAPBPA<sup>®</sup></span>
        </a>

        <nav class="hdr__nav" aria-label="{{ __('portal.landing.nav_label') }}">
            <a href="#about" class="roll-link"><span>{{ $isEn ? 'About' : 'Kuhusu' }}</span><span>{{ $isEn ? 'About' : 'Kuhusu' }}</span></a>
            <a href="#services" class="roll-link"><span>{{ __('portal.landing.nav.roles') }}</span><span>{{ __('portal.landing.nav.roles') }}</span></a>
            <a href="#process" class="roll-link"><span>{{ __('portal.landing.nav.process') }}</span><span>{{ __('portal.landing.nav.process') }}</span></a>
            <a href="#fees" class="roll-link"><span>{{ __('portal.landing.nav.fees') }}</span><span>{{ __('portal.landing.nav.fees') }}</span></a>
            <a href="#faq" class="roll-link"><span>FAQ</span><span>FAQ</span></a>
        </nav>

        <div class="hdr__right">
            <div class="hdr__meta">
                <div class="hdr__lang" aria-label="{{ __('portal.lang_label') }}">
                    <a href="{{ url('/lang/sw') }}" lang="sw" aria-current="{{ !$isEn ? 'true' : 'false' }}">SW</a>
                    <span>/</span>
                    <a href="{{ url('/lang/en') }}" lang="en" aria-current="{{ $isEn ? 'true' : 'false' }}">EN</a>
                </div>
                @auth
                    <a href="{{ $dashboardUrl }}" class="roll-link"><span>{{ __('portal.landing.nav.dashboard') }}</span><span>{{ __('portal.landing.nav.dashboard') }}</span></a>
                @else
                    <a href="{{ route('login') }}" class="roll-link"><span>{{ __('portal.landing.nav.login') }}</span><span>{{ __('portal.landing.nav.login') }}</span></a>
                    <a href="{{ route('register') }}" class="roll-link"><span>{{ __('portal.landing.nav.register') }}</span><span>{{ __('portal.landing.nav.register') }}</span></a>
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
        <nav class="drawer__links" aria-label="{{ __('portal.landing.nav_label') }}">
            <a href="#about">{{ $isEn ? 'About TAPBPA' : 'Kuhusu TAPBPA' }}</a>
            <a href="#services">{{ __('portal.landing.nav.roles') }}</a>
            <a href="#process">{{ __('portal.landing.nav.process') }}</a>
            <a href="#fees">{{ __('portal.landing.nav.fees') }}</a>
            <a href="#faq">FAQ</a>
        </nav>
        <div class="drawer__actions">
            <div class="hdr__lang">
                <a href="{{ url('/lang/sw') }}" aria-current="{{ !$isEn ? 'true' : 'false' }}">Kiswahili</a>
                <span>/</span>
                <a href="{{ url('/lang/en') }}" aria-current="{{ $isEn ? 'true' : 'false' }}">English</a>
            </div>
            @auth
                <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
            @else
                <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                <a href="{{ route('login') }}" class="cta-link">{{ __('portal.landing.nav.login') }} {!! $arrow !!}</a>
            @endauth
        </div>
    </div>
</div>

<!-- STICKY HERO (stays pinned while .sheet slides over it on scroll) -->
<section class="hero">
    <img class="hero__bg" src="{{ asset('images/hero-ring.jpg') }}" alt="" width="1344" height="756">
    <div class="hero__scrim" aria-hidden="true"></div>

    <div class="wrap hero__content">
        <div class="hero__top-row">
            <div class="hero__intro">
                <p>{{ __('portal.landing.hero.lead') }}</p>
                <div class="hero__actions">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="cta-link">{{ __('portal.landing.nav.logout') }} {!! $arrow !!}</button>
                        </form>
                    @else
                        <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                        <a href="{{ route('login') }}" class="cta-link">{{ __('portal.landing.nav.login') }} {!! $arrow !!}</a>
                    @endauth
                </div>
            </div>

            <div class="hero__sub">
                <strong>{{ __('portal.landing.hero.heading_a') }} {{ __('portal.landing.hero.heading_b') }}</strong>
                <span>{{ __('portal.assoc') }}</span>
            </div>
        </div>

        <h1 class="wordmark-full"><span><i>T</i><i>A</i><i>P</i><i>B</i><i>P</i><i>A</i><sup>&reg;</sup></span></h1>

        <div class="hero__index">
            <div class="hero__index-cell">
                <small>01 / {{ $isEn ? 'REGISTRATION' : 'USAJILI' }}</small>
                <span>NSC 12961 &middot; BMT</span>
            </div>
            <div class="hero__index-cell">
                <small>02 / {{ $isEn ? 'ENTRY FEE' : 'ADA YA USAJILI' }}</small>
                <span>{{ $registrationFee ? number_format($registrationFee) . ' TZS' : '280,000 TZS' }}</span>
            </div>
            <div class="hero__index-cell">
                <small>03 / {{ $isEn ? 'OFFICIAL BANK' : 'BENKI RASMI' }}</small>
                <span>CRDB Bank &middot; TAPBPA</span>
            </div>
            <a href="#fees" class="hero__index-cell">
                <small>04 / {{ $isEn ? 'FEE SCHEDULE' : 'ORODHA YA ADA' }}</small>
                <span>{{ $isEn ? 'View All Fees' : 'Tazama Ada Zote' }} &darr;</span>
            </a>
        </div>
    </div>
</section>

<!-- OVERLAPPING CURTAIN SHEET -->
<main class="sheet">

    <!-- ABOUT + WORD-BY-WORD SCROLL REVEAL + ODOMETER METRICS -->
    <section class="band band--light" id="about">
        <div class="wrap">
            <p class="eyebrow">{{ $isEn ? 'About TAPBPA' : 'Kuhusu TAPBPA' }}</p>

            <div class="about-grid">
                <div data-fade>
                    <div class="about-photo">
                        <img src="{{ asset('images/hero-ring.jpg') }}" alt="TAPBPA" width="640" height="480">
                    </div>
                    <div class="about-caption">
                        <span>{{ __('portal.system') }}</span>
                        <span>Dar es Salaam, 2026</span>
                    </div>
                </div>

                <div>
                    <h2 class="statement" data-word-reveal>
                        {{ $isEn
                            ? 'We unite professional boxing promoters and agents in Tanzania under one clear system for membership, statutory fees, and sanctioned fight permits.'
                            : 'Tunaunganisha mapromota na mawakala wa ngumi za kulipwa Tanzania chini ya mfumo mmoja wa uwazi kwa uanachama, ada rasmi na vibali vya mapambano.' }}
                    </h2>

                    @auth
                        <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                    @else
                        <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                    @endauth
                </div>
            </div>

            <div class="metrics">
                <div>
                    <div class="metric__num">
                        <span data-odo="{{ $registrationFee ? (string) intdiv($registrationFee, 1000) : '280' }}">{{ $registrationFee ? intdiv($registrationFee, 1000) : '280' }}</span><span class="metric__suffix">K TZS</span>
                    </div>
                    <p class="metric__label">{{ __('portal.landing.facts.registration') }}</p>
                </div>
                <div>
                    <div class="metric__num">
                        <span data-odo="07">07</span><span class="metric__suffix">{{ __('portal.landing.facts.july') }}</span>
                    </div>
                    <p class="metric__label">{{ __('portal.landing.facts.annual') }}</p>
                </div>
                <div>
                    <div class="metric__num">
                        <span data-odo="100">100</span><span class="metric__suffix">% BUTI</span>
                    </div>
                    <p class="metric__label">{{ __('portal.landing.facts.permits') }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- STICKY STACKING CARDS (Forma "What we design" #0f0f0f) -->
    <section class="band band--dark" id="services">
        <div class="wrap">
            <div class="sticky-split">
                <div class="sticky-left">
                    <p class="eyebrow">{{ __('portal.landing.nav.roles') }}</p>
                    <h2 class="section-h1">{{ __('portal.landing.roles.heading') }}</h2>
                    <p class="section-sub">{{ __('portal.landing.roles.lead') }}</p>
                </div>

                <div class="stack-col">
                    <!-- /01 Promoter -->
                    <article class="stack-card">
                        <div class="stack-card__body">
                            <span class="stack-card__idx">/01</span>
                            <h3>{{ __('portal.register.promoter') }}</h3>
                            <p>{{ __('portal.landing.roles.promoter_desc') }}</p>
                            <div class="stack-card__meta">
                                {{ implode(' · ', __('portal.landing.roles.promoter_docs')) }}
                            </div>
                            @guest
                                <div class="stack-card__cta">
                                    <a href="{{ route('register', ['type' => 'promoter']) }}" class="cta-link">{{ __('portal.landing.roles.cta_promoter') }} {!! $arrow !!}</a>
                                </div>
                            @endguest
                        </div>
                        <div class="stack-card__visual">
                            <img src="{{ asset('images/hero-ring.jpg') }}" alt="">
                        </div>
                    </article>

                    <!-- /02 Agent -->
                    <article class="stack-card">
                        <div class="stack-card__body">
                            <span class="stack-card__idx">/02</span>
                            <h3>{{ __('portal.register.agent') }}</h3>
                            <p>{{ __('portal.landing.roles.agent_desc') }}</p>
                            <div class="stack-card__meta">
                                {{ implode(' · ', __('portal.landing.roles.agent_docs')) }}
                            </div>
                            @guest
                                <div class="stack-card__cta">
                                    <a href="{{ route('register', ['type' => 'agent']) }}" class="cta-link">{{ __('portal.landing.roles.cta_agent') }} {!! $arrow !!}</a>
                                </div>
                            @endguest
                        </div>
                        <div class="stack-card__visual" aria-hidden="true">
                            <svg viewBox="0 0 180 180" fill="none" stroke="currentColor" stroke-width="1">
                                <polygon points="90,18 156,48 156,112 90,162 24,112 24,48"/>
                                <polygon points="90,38 138,60 138,106 90,142 42,106 42,60"/>
                                <line x1="90" y1="18" x2="90" y2="162"/>
                                <line x1="24" y1="48" x2="156" y2="112"/>
                                <line x1="156" y1="48" x2="24" y2="112"/>
                            </svg>
                        </div>
                    </article>

                    <!-- /03 Fight Permits (BUTI) -->
                    <article class="stack-card">
                        <div class="stack-card__body">
                            <span class="stack-card__idx">/03</span>
                            <h3>{{ $isEn ? 'Fight Permits (BUTI)' : 'Vibali vya Mapambano (BUTI)' }}</h3>
                            <p>{{ $isEn
                                ? 'Clear permit tiers for main-card and undercard fights, including statutory BMT and Boxers Association levies collected in one place.'
                                : 'Viwango vya uwazi kwa mapambano madogo na makubwa, vikiwemo ada za BMT na Chama cha Wapiganaji zinazokusanywa mahali pamoja.' }}</p>
                            <div class="stack-card__meta">
                                {{ $isEn ? 'Small fight · Big fight (main card) · BMT permit · Boxers levy' : 'Pambano dogo · Pambano kubwa · Kibali cha BMT · Ada ya wapiganaji' }}
                            </div>
                        </div>
                        <div class="stack-card__visual" aria-hidden="true">
                            <svg viewBox="0 0 180 180" fill="none" stroke="currentColor" stroke-width="1">
                                <rect x="26" y="26" width="128" height="128"/>
                                <rect x="44" y="44" width="92" height="92"/>
                                <rect x="64" y="64" width="52" height="52"/>
                                <line x1="26" y1="26" x2="154" y2="154"/>
                                <line x1="154" y1="26" x2="26" y2="154"/>
                            </svg>
                        </div>
                    </article>

                    <!-- /04 Digital Office & Records -->
                    <article class="stack-card">
                        <div class="stack-card__body">
                            <span class="stack-card__idx">/04</span>
                            <h3>{{ $isEn ? 'Office Review & Invoices' : 'Mapitio ya Ofisi & Ankara' }}</h3>
                            <p>{{ $isEn
                                ? 'Every application, document upload, fee update, and payment confirmation is tracked with full audit history for office staff and members.'
                                : 'Kila maombi, nyaraka zilizopakiwa, mabadiliko ya ada na uthibitisho wa malipo huhifadhiwa kwa uwazi kwa ofisi na wanachama.' }}</p>
                            <div class="stack-card__meta">
                                {{ ($bankName ?: 'CRDB Bank') . ' · ' . ($bankAccountName ?: 'TAPBPA') . ' · ' . ($isEn ? 'Swahili & English' : 'Kiswahili na Kiingereza') }}
                            </div>
                        </div>
                        <div class="stack-card__visual" aria-hidden="true">
                            <svg viewBox="0 0 180 180" fill="none" stroke="currentColor" stroke-width="1">
                                <circle cx="90" cy="90" r="64"/>
                                <circle cx="90" cy="90" r="42"/>
                                <circle cx="90" cy="90" r="20"/>
                                <line x1="16" y1="90" x2="164" y2="90"/>
                                <line x1="90" y1="16" x2="90" y2="164"/>
                            </svg>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- 4x2 CHECKERBOARD PROCESS GRID (Forma "How We Work" #0f0f0f) -->
    <section class="band band--dark" id="process" style="padding-top: 24px;">
        <div class="wrap">
            <div class="section-bar" data-fade>
                <div>
                    <p class="eyebrow">{{ __('portal.landing.nav.process') }}</p>
                    <h2 class="section-h1">{{ __('portal.landing.process.heading') }}</h2>
                </div>
                @guest
                    <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                @else
                    <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                @endguest
            </div>

            @php $steps = __('portal.landing.process.steps'); @endphp
            <div class="checker-grid" data-fade>
                <!-- Row 1: Step 1, Art, Step 2, Art -->
                <article class="checker-cell">
                    <span class="checker-num">/01</span>
                    <div>
                        <h4>{{ $steps[0]['title'] }}</h4>
                        <p>{{ $steps[0]['desc'] }}</p>
                    </div>
                </article>
                <div class="checker-cell checker-cell--art" aria-hidden="true">
                    <svg viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="1">
                        <polygon points="80,20 140,54 80,88 20,54"/>
                        <polyline points="20,82 80,116 140,82"/>
                        <polyline points="20,108 80,142 140,108"/>
                    </svg>
                </div>
                <article class="checker-cell">
                    <span class="checker-num">/02</span>
                    <div>
                        <h4>{{ $steps[1]['title'] }}</h4>
                        <p>{{ $steps[1]['desc'] }}</p>
                    </div>
                </article>
                <div class="checker-cell checker-cell--art" aria-hidden="true">
                    <svg viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="1">
                        <rect x="28" y="24" width="104" height="112"/>
                        <line x1="46" y1="54" x2="114" y2="54"/>
                        <line x1="46" y1="78" x2="114" y2="78"/>
                        <line x1="46" y1="102" x2="88" y2="102"/>
                    </svg>
                </div>

                <!-- Row 2: Art, Step 3, Art, Step 4 -->
                <div class="checker-cell checker-cell--art" aria-hidden="true">
                    <svg viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="1">
                        <circle cx="80" cy="80" r="52"/>
                        <path d="M56 80l16 16 34-34"/>
                    </svg>
                </div>
                <article class="checker-cell">
                    <span class="checker-num">/03</span>
                    <div>
                        <h4>{{ $steps[2]['title'] }}</h4>
                        <p>{{ $steps[2]['desc'] }}</p>
                    </div>
                </article>
                <div class="checker-cell checker-cell--art" aria-hidden="true">
                    <svg viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="1">
                        <polygon points="80,22 138,56 138,104 80,138 22,104 22,56"/>
                        <line x1="22" y1="56" x2="80" y2="90"/>
                        <line x1="138" y1="56" x2="80" y2="90"/>
                        <line x1="80" y1="90" x2="80" y2="138"/>
                    </svg>
                </div>
                <article class="checker-cell">
                    <span class="checker-num">/04</span>
                    <div>
                        <h4>{{ $steps[3]['title'] }}</h4>
                        <p>{{ $steps[3]['desc'] }}</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- FEES LEDGER (#f2f2f2) -->
    <section class="band band--light" id="fees">
        <div class="wrap">
            <div class="section-bar" data-fade>
                <div>
                    <p class="eyebrow">{{ __('portal.landing.nav.fees') }}</p>
                    <h2 class="section-h1">{{ __('portal.landing.fees.heading') }}</h2>
                    <p class="section-sub">{{ __('portal.landing.fees.lead') }}</p>
                </div>

                <div class="filter-bar" role="group" aria-label="{{ __('portal.landing.nav.fees') }}">
                    <button type="button" class="filter-btn is-active" aria-pressed="true" data-fee-filter="all">{{ $isEn ? 'All' : 'Zote' }}</button>
                    <button type="button" class="filter-btn" aria-pressed="false" data-fee-filter="promoter">{{ __('portal.register.promoter') }}</button>
                    <button type="button" class="filter-btn" aria-pressed="false" data-fee-filter="agent">{{ __('portal.register.agent') }}</button>
                    <button type="button" class="filter-btn" aria-pressed="false" data-fee-filter="fight">BUTI</button>
                </div>
            </div>

            <table class="ledger" data-fade>
                <thead>
                <tr>
                    <th>{{ __('portal.landing.fees.col_fee') }}</th>
                    <th>{{ __('portal.landing.fees.col_unit') }}</th>
                    <th>{{ __('portal.landing.fees.col_amount') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($fees as $fee)
                    <tr data-fee-row data-payer="{{ $fee->payer }}" data-unit="{{ $fee->unit }}">
                        <td>
                            <div class="ledger__title">{{ $fee->name() }}</div>
                            <div class="ledger__sub">
                                {{ __('portal.fees.payers.' . $fee->payer) }}
                                @if ($fee->beneficiary !== 'tapbpa')
                                    · {{ __('portal.landing.fees.goes_to', ['name' => __('portal.fees.beneficiaries.' . $fee->beneficiary)]) }}
                                @endif
                            </div>
                        </td>
                        <td class="ledger__unit">{{ __('portal.fees.units.' . $fee->unit) }}</td>
                        <td class="ledger__amt">{{ number_format($fee->amount) }} TZS</td>
                    </tr>
                @empty
                    <tr><td colspan="3">{{ __('portal.landing.fees.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>

            @if ($bankName)
                <div class="ledger__foot">
                    <span>{{ __('portal.landing.fees.bank_note', ['bank' => $bankName, 'account' => $bankAccountName ?: 'TAPBPA']) }}</span>
                    <span>{{ $bankName }} · {{ $bankAccountName ?: 'TAPBPA' }}</span>
                </div>
            @endif
        </div>
    </section>

    <!-- FAQ ACCORDION (#f2f2f2) -->
    <section class="band band--light" id="faq" style="padding-top: 24px;">
        <div class="wrap">
            <div class="faq-split">
                <div data-fade>
                    <p class="eyebrow">FAQ</p>
                    <h2 class="section-h1">{{ $isEn ? 'Your Questions, Answered' : 'Maswali Yanayoulizwa' }}</h2>
                    <p class="section-sub">{{ $isEn ? 'Key details on registration, required documents, and fee payments.' : 'Maelezo muhimu kuhusu usajili, nyaraka zinazohitajika na malipo ya ada.' }}</p>
                </div>

                @php
                    $faqs = $isEn ? [
                        ['Who can register on this portal?', 'Professional boxing promoters (who organise fight nights) and licensed boxing agents (who manage boxers) in Tanzania. TAPBPA office staff sign in with their office accounts.'],
                        ['What documents do I need to upload?', 'Promoters upload their Chama cha Mapromota document and BMT certificate, plus their BRELA number. Agents upload their BMT certificate and provide their BRELA number. Files can be PDF, JPG, or PNG up to 8 MB.'],
                        ['Can I save my application and finish later?', 'Yes. Once you create your account with your phone number, you can save drafts of your details and documents at any time before submitting for office review.'],
                        ['When are annual membership fees due?', 'TAPBPA and BMT annual membership fees are due every July. Your registration and annual invoices appear directly in your portal once approved.'],
                        ['What if I forget my password?', 'Contact the TAPBPA office directly so an official can issue a temporary password. You will set your own new password as soon as you sign in.'],
                    ] : [
                        ['Nani anaweza kujisajili kwenye mfumo huu?', 'Wakuzaji (mapromota) wanaoandaa mapambano na mawakala wanaosimamia mabondia wa kulipwa Tanzania. Maofisa wa ofisi ya TAPBPA wanaingia kupitia akaunti zao za ofisi.'],
                        ['Nyaraka zipi zinahitajika kupakiwa?', 'Mapromota hupakia Waraka wa Chama cha Mapromota na Cheti cha BMT pamoja na namba ya BRELA. Mawakala hupakia Cheti cha BMT na namba ya BRELA. Faili liwe PDF, JPG au PNG hadi MB 8.'],
                        ['Je, naweza kuhifadhi maombi na kumalizia baadaye?', 'Ndiyo. Ukishafungua akaunti kwa namba yako ya simu, unaweza kuhifadhi taarifa na nyaraka zako na kurudi kumalizia wakati wowote kabla ya kutuma kwa mapitio.'],
                        ['Ada za mwaka hulipwa lini?', 'Ada za mwaka za TAPBPA na BMT hulipwa kila mwezi Julai. Ankara zako zote zitaonekana moja kwa moja kwenye akaunti yako mara baada ya kuidhinishwa.'],
                        ['Nikisahau nenosiri nifanyeje?', 'Wasiliana na ofisi ya TAPBPA ili upewe nenosiri la muda. Ukiingia tu utaelekezwa kuweka nenosiri lako jipya.'],
                    ];
                @endphp

                <div class="faq-list" data-fade>
                    @foreach ($faqs as $i => [$q, $a])
                        <div class="faq-item {{ $i === 0 ? 'is-open' : '' }}">
                            <button type="button" class="faq-q" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                                <span>{{ $q }}</span>
                                <span class="faq-icon" aria-hidden="true"></span>
                            </button>
                            <div class="faq-a">
                                <div><p>{{ $a }}</p></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- PRE-FOOTER FULL-BLEED CTA -->
    <section class="prefoot">
        <img class="prefoot__bg" src="{{ asset('images/hero-ring.jpg') }}" alt="">
        <div class="prefoot__inner" data-fade>
            <h2>{{ __('portal.landing.cta.heading') }}</h2>
            <p>{{ __('portal.landing.cta.text') }}</p>
            <div class="prefoot__actions">
                @auth
                    <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                @else
                    <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                    <a href="{{ route('login') }}" class="cta-link">{{ __('portal.landing.nav.login') }} {!! $arrow !!}</a>
                @endauth
            </div>
        </div>
    </section>

    <!-- MONUMENTAL FORMA-STYLE FOOTER (#0f0f0f) -->
    <footer class="ftr">
        <div class="wrap">
            <div class="ftr__top">
                <div class="ftr__lead">
                    <h3>{{ __('portal.system') }}</h3>
                    <p>{{ __('portal.assoc') }}</p>
                    @auth
                        <a href="{{ $dashboardUrl }}" class="cta-link">{{ __('portal.landing.nav.dashboard') }} {!! $arrow !!}</a>
                    @else
                        <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                    @endauth
                </div>

                <div class="ftr__col">
                    <a href="#about" class="roll-link"><span>{{ $isEn ? 'About' : 'Kuhusu' }}</span><span>{{ $isEn ? 'About' : 'Kuhusu' }}</span></a>
                    <a href="#services" class="roll-link"><span>{{ __('portal.landing.nav.roles') }}</span><span>{{ __('portal.landing.nav.roles') }}</span></a>
                    <a href="#process" class="roll-link"><span>{{ __('portal.landing.nav.process') }}</span><span>{{ __('portal.landing.nav.process') }}</span></a>
                    <a href="#fees" class="roll-link"><span>{{ __('portal.landing.nav.fees') }}</span><span>{{ __('portal.landing.nav.fees') }}</span></a>
                    <a href="#faq" class="roll-link"><span>FAQ</span><span>FAQ</span></a>
                </div>

                <div class="ftr__col">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="roll-link"><span>{{ __('portal.landing.nav.dashboard') }}</span><span>{{ __('portal.landing.nav.dashboard') }}</span></a>
                    @else
                        <a href="{{ route('login') }}" class="roll-link"><span>{{ __('portal.landing.nav.login') }}</span><span>{{ __('portal.landing.nav.login') }}</span></a>
                        <a href="{{ route('register') }}" class="roll-link"><span>{{ __('portal.landing.nav.register') }}</span><span>{{ __('portal.landing.nav.register') }}</span></a>
                        <a href="{{ route('register', ['type' => 'promoter']) }}" class="roll-link"><span>{{ __('portal.register.promoter') }}</span><span>{{ __('portal.register.promoter') }}</span></a>
                        <a href="{{ route('register', ['type' => 'agent']) }}" class="roll-link"><span>{{ __('portal.register.agent') }}</span><span>{{ __('portal.register.agent') }}</span></a>
                    @endauth
                </div>

                <div class="ftr__col">
                    <a href="{{ url('/lang/sw') }}" class="roll-link"><span>Kiswahili</span><span>Kiswahili</span></a>
                    <a href="{{ url('/lang/en') }}" class="roll-link"><span>English</span><span>English</span></a>
                </div>

                <div class="ftr__col">
                    <span>Dar es Salaam, Tanzania</span>
                    <span>{{ $bankName ?: 'CRDB Bank' }} · {{ $bankAccountName ?: 'TAPBPA' }}</span>
                    <span>dev.tapbpa.co.tz</span>
                </div>
            </div>

            <div class="ftr__wm" data-wm-hit aria-hidden="true"><span class="wm-ch">T</span><span class="wm-ch">A</span><span class="wm-ch">P</span><span class="wm-ch">B</span><span class="wm-ch wm-hit-p">P</span><span class="wm-ch wm-hit-a">A</span><sup class="wm-hit-r">&reg;</sup></div>

            <div class="ftr__bottom">
                <span>{{ __('portal.footer') }}</span>
                <span>{{ __('portal.tagline') }}</span>
            </div>
        </div>
    </footer>
</main>

<script src="{{ asset('js/landing.js') }}?v=6" defer></script>
</body>
</html>
