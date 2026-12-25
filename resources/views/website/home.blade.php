@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Official Website' : 'Tovuti Rasmi')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<!-- STICKY HERO (exact Forma markup so it stays pinned while .sheet slides over it) -->
<section class="hero">
    <img class="hero__bg" src="{{ asset('images/hero-ring.jpg') }}" alt="" width="1344" height="756">
    <div class="hero__scrim" aria-hidden="true"></div>

    <div class="wrap hero__content">
        <div class="hero__top-row">
            <div class="hero__intro">
                <p>{{ __('portal.landing.hero.lead') }}</p>
                <div class="hero__actions">
                    <a href="{{ route('site.events') }}" class="cta-link">{{ $isEn ? 'Upcoming Fights' : 'Mapambano Yanayokuja' }} {!! $arrow !!}</a>
                    <a href="{{ route('register') }}" class="cta-link">{{ __('portal.landing.nav.register') }} {!! $arrow !!}</a>
                </div>
            </div>

            <div class="hero__sub">
                <strong>{{ __('portal.landing.hero.heading_a') }} {{ __('portal.landing.hero.heading_b') }}</strong>
                <span>{{ __('portal.assoc') }} &middot; NSC 12961</span>
            </div>
        </div>

        <h1 class="wordmark-full"><span><i>T</i><i>A</i><i>P</i><i>B</i><i>P</i><i>A</i><sup>&reg;</sup></span></h1>

        <div class="hero__index">
            <div class="hero__index-cell">
                <small>01 / {{ $isEn ? 'REGISTRATION' : 'USAJILI' }}</small>
                <span>NSC 12961 &middot; BMT Tanzania</span>
            </div>
            <div class="hero__index-cell">
                <small>02 / {{ $isEn ? 'SECRETARIAT' : 'MAKAO MAKUU' }}</small>
                <span>Dar es Salaam, Tanzania</span>
            </div>
            @if ($featuredEvent)
            <a href="{{ route('site.events.show', $featuredEvent) }}" class="hero__index-cell">
                <small>03 / {{ $isEn ? 'NEXT FIGHT NIGHT' : 'PAMBANO LINALOKUJA' }}</small>
                <span>{{ $featuredEvent->event_date->format('d M Y') }} &middot; {{ $featuredEvent->venue }}</span>
            </a>
            @else
            <a href="{{ route('site.events') }}" class="hero__index-cell">
                <small>03 / {{ $isEn ? 'FIGHT CALENDAR' : 'KALENDA' }}</small>
                <span>{{ $isEn ? 'View Upcoming Fights' : 'Tazama Mapambano' }}</span>
            </a>
            @endif
            <a href="{{ route('register') }}" class="hero__index-cell">
                <small>04 / {{ $isEn ? 'MEMBERSHIP' : 'UANACHAMA' }}</small>
                <span>{{ $isEn ? 'Promoters & Agents Portal' : 'Mfumo wa Mapromota na Mawakala' }} &nearr;</span>
            </a>
        </div>
    </div>
</section>

<!-- OVERLAPPING CURTAIN SHEET -->
<main class="sheet">

    @if ($featuredEvent)
    <!-- FEATURED FIGHT SPOTLIGHT -->
    <section class="fight-spotlight">
        <div class="wrap">
            <div class="fight-spotlight__grid">
                <div class="fight-spotlight__media">
                    <img src="{{ $featuredEvent->posterUrl() }}" alt="{{ $featuredEvent->title }}">
                    <span class="fight-spotlight__badge">
                        {{ $isEn ? 'Featured Fight' : 'Pambano Kuu' }}
                    </span>
                </div>
                <div class="fight-spotlight__body">
                    <div>
                        <span class="sec-head__kicker" style="color: var(--blue-bright);">
                            {{ $featuredEvent->statusLabel($isEn) }} &middot; {{ $featuredEvent->city }}
                        </span>
                        <h2 class="fight-spotlight__headline">{{ $featuredEvent->title }}</h2>
                        @if ($featuredEvent->bout_headline)
                            <p class="fight-spotlight__bout">{{ $featuredEvent->bout_headline }}</p>
                        @endif
                        @if ($featuredEvent->summary)
                            <p style="color: var(--muted-soft); margin: 0; line-height: 1.6;">
                                {{ \Illuminate\Support\Str::limit($featuredEvent->summary, 220) }}
                            </p>
                        @endif

                        <div class="fight-meta-grid">
                            <div class="fight-meta-cell">
                                <small>{{ $isEn ? 'Date & Time' : 'Tarehe na Muda' }}</small>
                                <strong>{{ $featuredEvent->event_date->format('d M Y, H:i') }}</strong>
                            </div>
                            <div class="fight-meta-cell">
                                <small>{{ $isEn ? 'Venue' : 'Ukumbi' }}</small>
                                <strong>{{ $featuredEvent->venue }}</strong>
                            </div>
                            <div class="fight-meta-cell">
                                <small>{{ $isEn ? 'Division / Rounds' : 'Uzito / Raundi' }}</small>
                                <strong>{{ $featuredEvent->weight_class ?: 'Pro Boxing Card' }}</strong>
                            </div>
                            <div class="fight-meta-cell">
                                <small>{{ $isEn ? 'Promoter' : 'Promota' }}</small>
                                <strong>{{ $featuredEvent->promoter_name ?: 'TAPBPA Sanctioned' }}</strong>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; gap:24px; flex-wrap:wrap; align-items:center;">
                        <a href="{{ route('site.events.show', $featuredEvent) }}" class="cta-link">
                            {{ $isEn ? 'View Fight Card & Details' : 'Tazama Maelezo ya Pambano' }} {!! $arrow !!}
                        </a>
                        <a href="{{ route('site.events') }}" class="cta-link" style="opacity:0.75;">
                            {{ $isEn ? 'All Events & Fights' : 'Mapambano Yote' }} {!! $arrow !!}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if ($chairman)
    <!-- OFFICE OF THE CHAIRMAN (2026-2030) -->
    <section class="sec-white chair-sec">
        <div class="wrap">
            <div class="chair-split">
                <div class="chair-split__media">
                    <div class="chair-split__frame">
                        @if ($chairman->photoUrl())
                            <img src="{{ $chairman->photoUrl() }}?v=2" alt="{{ $chairman->name }}">
                        @endif
                    </div>
                    <div class="chair-split__caption">
                        <span>{{ $isEn ? ($chairman->role_en ?: 'Chairman') : ($chairman->role_sw ?: 'Mwenyekiti') }}</span>
                        <span>{{ $chairman->years_served ?: '2026–2030' }}</span>
                    </div>
                </div>

                <div class="chair-split__body">
                    <div>
                        <span class="sec-head__kicker">
                            {{ $isEn ? 'Office of the Chairman · 2026–2030' : 'Ofisi ya Mwenyekiti · 2026–2030' }}
                        </span>
                        <h2 class="chair-split__title">{{ $chairman->name }}</h2>
                        <p class="chair-split__lead">
                            {{ $isEn
                                ? ($chairman->bio_en ?: 'Elected to lead the Tanzania Association of Professional Boxing Promoters and Agents (TAPBPA) for the 2026–2030 term, championing transparent governance, modern digital licensing, and stronger international pathways for Tanzanian professional boxing.')
                                : ($chairman->bio_sw ?: 'Mwenyekiti mpya wa Chama cha Wakuzaji na Mawakala wa Ngumi za Kulipwa Tanzania (TAPBPA) kwa kipindi cha uongozi cha 2026–2030, akiongoza mageuzi ya uwazi, usajili na vibali vya kidijitali, na kukuza hadhi ya ngumi za kulipwa ndani na nje ya Tanzania.') }}
                        </p>

                        <div class="chair-meta">
                            <div class="chair-meta__cell">
                                <small>{{ $isEn ? 'Term of Office' : 'Kipindi cha Uongozi' }}</small>
                                <strong>{{ $chairman->years_served ?: '2026–2030' }}</strong>
                            </div>
                            <div class="chair-meta__cell">
                                <small>{{ $isEn ? 'Leadership Mandate' : 'Dhamana ya Uongozi' }}</small>
                                <strong>{{ $isEn ? 'National Executive Committee' : 'Kamati Kuu ya Taifa · TAPBPA' }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="chair-split__actions">
                        <a href="{{ route('site.leadership') }}" class="cta-link">
                            {{ $isEn ? 'Meet the Leadership' : 'Kutana na Uongozi' }} {!! $arrow !!}
                        </a>
                        <a href="{{ route('site.about') }}" class="cta-link chair-split__link-muted">
                            {{ $isEn ? 'About TAPBPA' : 'Kuhusu TAPBPA' }} {!! $arrow !!}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- ABOUT & LIVE STATS -->
    <section class="sec-chalk">
        <div class="wrap">
            <div class="sec-head">
                <div>
                    <span class="sec-head__kicker">{{ $isEn ? '01 / About TAPBPA' : '01 / Kuhusu TAPBPA' }}</span>
                    <h2 class="sec-head__title">
                        {{ $isEn
                            ? 'One national home for Tanzanian professional boxing.'
                            : 'Chombo rasmi kinachounganisha ngumi za kulipwa Tanzania.' }}
                    </h2>
                </div>
                <a href="{{ route('site.about') }}" class="cta-link">
                    {{ $isEn ? 'Read Our Story' : 'Soma Zaidi Kuhusu Sisi' }} {!! $arrow !!}
                </a>
            </div>

            <div class="pillars-grid">
                <div class="pillar-cell">
                    <div class="pillar-cell__num">NSC 12961</div>
                    <h3>{{ $isEn ? 'Registered Under BMT' : 'Usajili Rasmi wa BMT' }}</h3>
                    <p>{{ $isEn
                        ? 'Officially registered under the National Sports Council of Tanzania Act (1967), operating nationwide from our Dar es Salaam secretariat.'
                        : 'Kimesajiliwa rasmi chini ya Sheria ya Baraza la Michezo la Taifa (1967) kwa usajili namba NSC 12961.' }}</p>
                </div>
                <div class="pillar-cell">
                    <div class="pillar-cell__num">{{ $registrationFee ? number_format($registrationFee) . ' TZS' : '280,000 TZS' }}</div>
                    <h3>{{ $isEn ? 'Transparent Licensing & Fees' : 'Uwazi wa Ada na Vibali' }}</h3>
                    <p>{{ $isEn
                        ? 'Every registration, annual subscription, and BUTI fight permit is tracked digitally with official verifiable receipts.'
                        : 'Kila ada ya usajili, ada ya mwaka na kibali cha pambano hurekodiwa kidijitali na kutolewa risiti rasmi.' }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- UPCOMING EVENTS STRIP -->
    @if ($upcomingEvents->isNotEmpty())
    <section class="sec-white">
        <div class="wrap">
            <div class="sec-head">
                <div>
                    <span class="sec-head__kicker">{{ $isEn ? '02 / Fight Calendar' : '02 / Kalenda ya Mapambano' }}</span>
                    <h2 class="sec-head__title">{{ $isEn ? 'Upcoming Events & Fights' : 'Mapambano Yanayokuja' }}</h2>
                </div>
                <a href="{{ route('site.events') }}" class="cta-link">
                    {{ $isEn ? 'Full Schedule & Results' : 'Ratiba Nzima na Matokeo' }} {!! $arrow !!}
                </a>
            </div>

            <div class="card-grid-3">
                @foreach ($upcomingEvents as $ev)
                <a href="{{ route('site.events.show', $ev) }}" class="ed-card">
                    <div class="ed-card__img">
                        <img src="{{ $ev->posterUrl() }}" alt="{{ $ev->title }}">
                    </div>
                    <div class="ed-card__body">
                        <div class="ed-card__meta">
                            <span class="ed-card__tag">{{ $ev->statusLabel($isEn) }}</span>
                            <span>{{ $ev->event_date->format('d M Y') }}</span>
                        </div>
                        <h3 class="ed-card__title">{{ $ev->title }}</h3>
                        <p class="ed-card__excerpt">{{ $ev->bout_headline ?: \Illuminate\Support\Str::limit($ev->summary, 110) }}</p>
                        <div class="ed-card__foot">
                            <span>{{ $ev->venue }}, {{ $ev->city }}</span>
                            <span>{!! $arrow !!}</span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- LATEST NEWS & UPDATES -->
    @if ($latestNews->isNotEmpty())
    <section class="sec-dark">
        <div class="wrap">
            <div class="sec-head">
                <div>
                    <span class="sec-head__kicker">{{ $isEn ? '03 / Newsroom' : '03 / Habari na Taarifa' }}</span>
                    <h2 class="sec-head__title">{{ $isEn ? 'Latest News & Updates' : 'Habari za Hivi Punde' }}</h2>
                </div>
                <a href="{{ route('site.news') }}" class="cta-link">
                    {{ $isEn ? 'All News & Press Releases' : 'Habari Zote' }} {!! $arrow !!}
                </a>
            </div>

            <div class="card-grid-3">
                @foreach ($latestNews as $post)
                <a href="{{ route('site.news.show', $post) }}" class="ed-card">
                    <div class="ed-card__img">
                        <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}">
                    </div>
                    <div class="ed-card__body">
                        <div class="ed-card__meta">
                            <span class="ed-card__tag">{{ $post->categoryLabel($isEn) }}</span>
                            <span>{{ optional($post->published_at ?? $post->created_at)->format('d M Y') }}</span>
                        </div>
                        <h3 class="ed-card__title">{{ $post->title }}</h3>
                        <p class="ed-card__excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags($post->body), 120) }}</p>
                        <div class="ed-card__foot">
                            <span>{{ $isEn ? 'Read article' : 'Soma habari' }}</span>
                            <span>{!! $arrow !!}</span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- PRE-FOOTER PORTAL CTA -->
    <section class="sec-chalk">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:0; border-bottom:0; padding-bottom:0;">
                <div>
                    <span class="sec-head__kicker">{{ $isEn ? 'Join TAPBPA' : 'Jiunge na TAPBPA' }}</span>
                    <h2 class="sec-head__title">
                        {{ $isEn
                            ? 'Are you a Boxing Promoter or Agent in Tanzania?'
                            : 'Je, wewe ni Promota au Wakala wa Ngumi za Kulipwa?' }}
                    </h2>
                </div>
                <div style="display:flex; gap:24px; flex-wrap:wrap;">
                    <a href="{{ route('register') }}" class="cta-link">
                        {{ __('portal.landing.nav.register') }} {!! $arrow !!}
                    </a>
                    <a href="{{ route('site.members') }}" class="cta-link">
                        {{ $isEn ? 'Browse Members' : 'Orodha ya Wanachama' }} {!! $arrow !!}
                    </a>
                </div>
            </div>
        </div>
    </section>

</main>
@endsection
