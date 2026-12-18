@extends('layouts.site')

@section('title', $post->title)

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">
            {{ $post->categoryLabel($isEn) }} &middot; {{ optional($post->published_at ?? $post->created_at)->format('d M Y') }}
        </div>
        <h1 class="page-hero__title" style="max-width:22ch;">{{ $post->title }}</h1>
        @if ($post->excerpt)
            <p class="page-hero__sub">{{ $post->excerpt }}</p>
        @endif
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" class="prose-cover">

            <div class="prose-body">
                {!! nl2br(e($post->body)) !!}
            </div>

            <div style="margin-top:40px; padding-top:24px; border-top:1px solid var(--line-light);">
                <a href="{{ route('site.news') }}" class="cta-link">
                    &larr; {{ $isEn ? 'Back to All News' : 'Rudi Kwenye Habari Zote' }}
                </a>
            </div>
        </div>
    </div>
</section>

@if ($relatedPosts->isNotEmpty())
<section class="sec-white">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'More Updates' : 'Habari Zingine' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Related News' : 'Soma Pia' }}</h2>
            </div>
        </div>
        <div class="card-grid-3">
            @foreach ($relatedPosts as $rel)
            <a href="{{ route('site.news.show', $rel) }}" class="ed-card">
                <div class="ed-card__body">
                    <div class="ed-card__meta">
                        <span class="ed-card__tag">{{ $rel->categoryLabel($isEn) }}</span>
                        <span>{{ optional($rel->published_at ?? $rel->created_at)->format('d M Y') }}</span>
                    </div>
                    <h3 class="ed-card__title">{{ $rel->title }}</h3>
                    <div class="ed-card__foot" style="margin-top:auto;">
                        <span>{{ $isEn ? 'Read' : 'Soma' }}</span>
                        <span>{!! $arrow !!}</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
