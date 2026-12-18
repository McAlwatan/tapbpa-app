@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Membership — Promoters & Agents' : 'Uanachama — Mapromota na Mawakala')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Membership & Privacy' : 'Uanachama na Faragha' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Promoters & Agents' : 'Mapromota na Mawakala' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'TAPBPA registers licensed boxing promoters and boxing agents across Tanzania. In accordance with TAPBPA privacy rules, the verified members directory is accessible strictly inside the signed-in member portal.'
                : 'TAPBPA husajili mapromota na mawakala wa ngumi za kulipwa kote Tanzania. Kwa mujibu wa kanuni za faragha za TAPBPA, orodha ya wanachama waliothibitishwa inapatikana ndani ya mfumo pekee kwa wanachama walioingia.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="pillars-grid">
            <div class="pillar-cell">
                <div class="pillar-cell__num">01 / {{ $isEn ? 'PROMOTER' : 'PROMOTA' }}</div>
                <h3>{{ $isEn ? 'Boxing Promoters (Mapromota)' : 'Mapromota wa Ngumi za Kulipwa' }}</h3>
                <p>{{ $isEn
                    ? 'Organize sanctioned fight nights (BUTI) under one or more approved promotion organisations. Requirements: BRELA registration number, Chama cha Mapromota document, and BMT certificate & membership.'
                    : 'Huandaa mapambano ya ngumi za kulipwa (BUTI) chini ya kampuni/taasisi moja au zaidi za ukuzaji zilizoidhinishwa. Mahitaji: Namba ya BRELA, hati ya Chama cha Mapromota, na cheti/uanachama wa BMT.' }}</p>
            </div>
            <div class="pillar-cell">
                <div class="pillar-cell__num">02 / {{ $isEn ? 'AGENT' : 'WAKALA' }}</div>
                <h3>{{ $isEn ? 'Boxing Agents (Mawakala)' : 'Mawakala wa Mabondia' }}</h3>
                <p>{{ $isEn
                    ? 'Represent professional boxers, protect fighter contracts, and process official clearances for international trips abroad. Requirements: BRELA registration number and BMT certificate & membership.'
                    : 'Huwakilisha mabondia wa kulipwa, kulinda mikataba yao, na kusimamia vibali rasmi vya safari za mapambano nje ya nchi. Mahitaji: Namba ya BRELA na cheti/uanachama wa BMT.' }}</p>
            </div>
        </div>

        <div style="margin-top:40px; background:var(--black); color:var(--white); padding:44px 36px; border-left:3px solid var(--blue-bright); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:24px;">
            <div style="max-width:60ch;">
                <span style="display:block; font-size:11.5px; font-weight:600; letter-spacing:0.15em; text-transform:uppercase; color:var(--blue-bright); margin-bottom:10px;">
                    {{ $isEn ? 'Internal Verified Directory' : 'Orodha ya Ndani ya Wanachama' }}
                </span>
                <h2 style="margin:0 0 10px; font-size:clamp(22px, 2.8vw, 32px); font-weight:500;">
                    {{ $isEn ? 'Looking for the Verified Members List?' : 'Unatafuta Orodha ya Wanachama Waliothibitishwa?' }}
                </h2>
                <p style="margin:0; color:var(--muted-soft); font-size:15px; line-height:1.6;">
                    {{ $isEn
                        ? 'Sign in to your TAPBPA account to view verified promoters, agents, and approved promotion organisations inside the portal.'
                        : 'Ingia kwenye akaunti yako ya TAPBPA ili kuona orodha ya mapromota, mawakala na kampuni za ukuzaji zilizoidhinishwa ndani ya mfumo.' }}
                </p>
            </div>
            <div style="display:flex; gap:24px; flex-wrap:wrap;">
                @auth
                    <a href="{{ $dashboardUrl ?? url('/member') }}" class="cta-link">
                        {{ $isEn ? 'Open Portal Directory' : 'Fungua Orodha Kwenye Mfumo' }} {!! $arrow !!}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="cta-link">
                        {{ __('portal.landing.nav.login') }} {!! $arrow !!}
                    </a>
                    <a href="{{ route('register') }}" class="cta-link">
                        {{ __('portal.landing.nav.register') }} {!! $arrow !!}
                    </a>
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection
