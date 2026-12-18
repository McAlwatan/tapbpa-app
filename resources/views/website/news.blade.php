@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'News & Updates' : 'Habari na Taarifa')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
    $cats = [
        'all' => $isEn ? 'All' : 'Zote',
        'announcement' => $isEn ? 'Announcements' : 'Matangazo',
        'fight_news' => $isEn ? 'Fight News' : 'Mapambano',
        'bmt_update' => $isEn ? 'BMT Updates' : 'Taarifa za BMT',
        'press_release' => $isEn ? 'Press Releases' : 'Taarifa kwa Umma',
    ];
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Newsroom' : 'Chumba cha Habari' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'News & Updates' : 'Habari na Taarifa' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Official TAPBPA notices, BMT circulars, fight night announcements, and press releases.'
                : 'Matangazo rasmi ya TAPBPA, miongozo ya BMT, habari za mapambano na taarifa kwa umma.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="filter-bar">
            <div class="filter-pills">
                @foreach ($cats as $key => $label)
                    <a href="{{ route('site.news', ['category' => $key]) }}"
                       class="filter-pill {{ $activeCategory === $key ? 'is-active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($posts->isNotEmpty())
            <div class="card-grid-3">
                @foreach ($posts as $post)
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
                        <p class="ed-card__excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags($post->body), 130) }}</p>
                        <div class="ed-card__foot">
                            <span>{{ $isEn ? 'Read more' : 'Soma zaidi' }}</span>
                            <span>{!! $arrow !!}</span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        @else
            <p style="color:var(--muted);">{{ $isEn ? 'No articles published in this category yet.' : 'Hakuna habari zilizochapishwa katika kundi hili bado.' }}</p>
        @endif
    </div>
</section>
@endsection
