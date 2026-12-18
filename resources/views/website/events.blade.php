@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Events & Fights' : 'Mapambano na Matukio')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Official Fight Calendar' : 'Kalenda Rasmi ya Ngumi' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Events & Fights' : 'Mapambano na Matukio' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Upcoming sanctioned professional boxing nights across Tanzania and official results from past TAPBPA events.'
                : 'Ratiba ya mapambano yanayokuja ya ngumi za kulipwa Tanzania na kumbukumbu ya matokeo ya mapambano yaliyopita.' }}
        </p>
    </div>
</section>

@if ($featuredEvent)
<section class="fight-spotlight">
    <div class="wrap">
        <div class="fight-spotlight__grid">
            <div class="fight-spotlight__media">
                <img src="{{ $featuredEvent->posterUrl() }}" alt="{{ $featuredEvent->title }}">
                <span class="fight-spotlight__badge">{{ $isEn ? 'Featured Fight' : 'Pambano Kuu' }}</span>
            </div>
            <div class="fight-spotlight__body">
                <div>
                    <span class="sec-head__kicker" style="color:var(--blue-bright);">
                        {{ $featuredEvent->event_date->format('d M Y · H:i') }} &middot; {{ $featuredEvent->city }}
                    </span>
                    <h2 class="fight-spotlight__headline">{{ $featuredEvent->title }}</h2>
                    @if ($featuredEvent->bout_headline)
                        <p class="fight-spotlight__bout">{{ $featuredEvent->bout_headline }}</p>
                    @endif
                    <div class="fight-meta-grid">
                        <div class="fight-meta-cell">
                            <small>{{ $isEn ? 'Venue' : 'Ukumbi' }}</small>
                            <strong>{{ $featuredEvent->venue }}</strong>
                        </div>
                        <div class="fight-meta-cell">
                            <small>{{ $isEn ? 'Tickets / Entry' : 'Viingilio' }}</small>
                            <strong>{{ $featuredEvent->ticket_info ?: ($isEn ? 'TBA' : 'Itatangazwa') }}</strong>
                        </div>
                    </div>
                </div>
                <a href="{{ route('site.events.show', $featuredEvent) }}" class="cta-link cta-link--light">
                    {{ $isEn ? 'Full Event Details' : 'Maelezo Kamili ya Pambano' }} {!! $arrow !!}
                </a>
            </div>
        </div>
    </div>
</section>
@endif

<section class="sec-chalk">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Scheduled' : 'Ratiba' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Upcoming Fights' : 'Mapambano Yanayokuja' }}</h2>
            </div>
        </div>

        @if ($upcomingEvents->isNotEmpty())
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
        @else
            <p style="color:var(--muted);">{{ $isEn ? 'No upcoming events scheduled at the moment.' : 'Hakuna mapambano yaliyopangwa kwa sasa.' }}</p>
        @endif
    </div>
</section>

<section class="sec-white">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Archive' : 'Kumbukumbu' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Past Fights & Results' : 'Mapambano Yaliyopita na Matokeo' }}</h2>
            </div>
        </div>

        @if ($pastEvents->isNotEmpty())
            <div class="card-grid-3">
                @foreach ($pastEvents as $ev)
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
                        <p class="ed-card__excerpt">{{ \Illuminate\Support\Str::limit($ev->result_summary ?: $ev->summary, 130) }}</p>
                        <div class="ed-card__foot">
                            <span>{{ $ev->venue }}, {{ $ev->city }}</span>
                            <span>{!! $arrow !!}</span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        @else
            <p style="color:var(--muted);">{{ $isEn ? 'No past events archived yet.' : 'Hakuna matokeo ya zamani yaliyohifadhiwa bado.' }}</p>
        @endif
    </div>
</section>
@endsection
