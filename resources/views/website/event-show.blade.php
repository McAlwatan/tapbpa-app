@extends('layouts.site')

@section('title', $event->title)

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $event->statusLabel($isEn) }} &middot; {{ $event->event_date->format('d M Y, H:i') }}</div>
        <h1 class="page-hero__title">{{ $event->title }}</h1>
        @if ($event->bout_headline)
            <p class="page-hero__sub" style="color:var(--blue-bright);">{{ $event->bout_headline }}</p>
        @endif
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            <img src="{{ $event->posterUrl() }}" alt="{{ $event->title }}" class="prose-cover">

            <div class="fight-meta-grid" style="border-color:var(--line-light); background:var(--white); margin-top:0;">
                <div class="fight-meta-cell" style="border-color:var(--line-light);">
                    <small style="color:var(--muted);">{{ $isEn ? 'Date & Time' : 'Tarehe na Muda' }}</small>
                    <strong style="color:var(--black);">{{ $event->event_date->format('l, d F Y · H:i') }}</strong>
                </div>
                <div class="fight-meta-cell" style="border-color:var(--line-light);">
                    <small style="color:var(--muted);">{{ $isEn ? 'Venue' : 'Ukumbi' }}</small>
                    <strong style="color:var(--black);">{{ $event->venue }}, {{ $event->city }}</strong>
                </div>
                <div class="fight-meta-cell" style="border-color:var(--line-light);">
                    <small style="color:var(--muted);">{{ $isEn ? 'Weight Class / Rounds' : 'Uzito / Raundi' }}</small>
                    <strong style="color:var(--black);">{{ $event->weight_class ?: 'Professional Boxing Card' }}</strong>
                </div>
                <div class="fight-meta-cell" style="border-color:var(--line-light);">
                    <small style="color:var(--muted);">{{ $isEn ? 'Promoter' : 'Promota' }}</small>
                    <strong style="color:var(--black);">{{ $event->promoter_name ?: 'TAPBPA Sanctioned' }}</strong>
                </div>
            </div>

            @if ($event->ticket_info)
                <div style="background:var(--white); border:1px solid var(--line-light); padding:18px 22px; margin-bottom:28px;">
                    <strong style="color:var(--blue); text-transform:uppercase; font-size:12px; letter-spacing:0.1em; display:block; margin-bottom:4px;">
                        {{ $isEn ? 'Tickets / Entry' : 'Taarifa za Viingilio' }}
                    </strong>
                    <span>{{ $event->ticket_info }}</span>
                </div>
            @endif

            @if ($event->summary)
                <div class="prose-body">
                    {!! nl2br(e($event->summary)) !!}
                </div>
            @endif

            @if ($event->result_summary)
                <div style="margin-top:32px; background:var(--black); color:var(--white); padding:28px; border-left:3px solid var(--blue-bright);">
                    <small style="display:block; color:var(--blue-bright); letter-spacing:0.14em; text-transform:uppercase; font-size:11px; margin-bottom:8px;">
                        {{ $isEn ? 'Official Result' : 'Matokeo Rasmi' }}
                    </small>
                    <p style="margin:0; line-height:1.65;">{{ $event->result_summary }}</p>
                </div>
            @endif

            <div style="margin-top:36px;">
                <a href="{{ route('site.events') }}" class="cta-link">
                    &larr; {{ $isEn ? 'Back to All Events & Fights' : 'Rudi Kwenye Mapambano Yote' }}
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
