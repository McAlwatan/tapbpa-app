@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Gallery' : 'Picha (Gallery)')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $cats = [
        'all' => $isEn ? 'All Photos' : 'Zote',
        'fights' => $isEn ? 'Fight Nights' : 'Mapambano',
        'weigh_ins' => $isEn ? 'Weigh-Ins' : 'Kupima Uzito',
        'events' => $isEn ? 'Events & Press' : 'Matukio',
        'leadership' => $isEn ? 'Leadership & BMT' : 'Uongozi na BMT',
    ];
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Visual Archive' : 'Kumbukumbu ya Picha' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Gallery' : 'Picha za Matukio' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Highlights from sanctioned boxing nights, official weigh-ins, press conferences, and TAPBPA assemblies.'
                : 'Matukio mbalimbali kutoka kwenye mapambano ya ngumi za kulipwa, kupima uzito, mikutano na waandishi wa habari na vikao vya TAPBPA.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="filter-bar">
            <div class="filter-pills">
                @foreach ($cats as $key => $label)
                    <a href="{{ route('site.gallery', ['category' => $key]) }}"
                       class="filter-pill {{ $activeCategory === $key ? 'is-active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($items->isNotEmpty())
            <div class="gallery-grid">
                @foreach ($items as $item)
                <button type="button"
                        class="gallery-tile"
                        data-lightbox-src="{{ $item->imageUrl() }}"
                        data-lightbox-title="{{ $item->title }}"
                        data-lightbox-caption="{{ $item->caption ?? '' }}">
                    <div class="gallery-tile__img">
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}">
                    </div>
                    <div class="gallery-tile__cap">
                        <small>{{ $item->categoryLabel($isEn) }}</small>
                        <strong>{{ $item->title }}</strong>
                    </div>
                </button>
                @endforeach
            </div>
        @else
            <p style="color:var(--muted);">{{ $isEn ? 'No photos in this category yet.' : 'Hakuna picha katika kundi hili bado.' }}</p>
        @endif
    </div>
</section>

<!-- Sharp 0px Lightbox -->
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image preview">
    <div class="lightbox__inner">
        <img id="lb-img" src="" alt="">
        <div class="lightbox__bar">
            <div>
                <strong id="lb-title" style="display:block; font-size:16px;"></strong>
                <span id="lb-caption" style="font-size:13.5px; color:var(--muted-soft);"></span>
            </div>
            <button type="button" class="lightbox__close" id="lb-close">{{ $isEn ? 'Close' : 'Funga' }} &times;</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const lb = document.getElementById('lightbox');
    const lbImg = document.getElementById('lb-img');
    const lbTitle = document.getElementById('lb-title');
    const lbCaption = document.getElementById('lb-caption');
    const lbClose = document.getElementById('lb-close');

    document.querySelectorAll('[data-lightbox-src]').forEach(btn => {
        btn.addEventListener('click', () => {
            lbImg.src = btn.dataset.lightboxSrc;
            lbImg.alt = btn.dataset.lightboxTitle;
            lbTitle.textContent = btn.dataset.lightboxTitle;
            lbCaption.textContent = btn.dataset.lightboxCaption;
            lb.classList.add('is-open');
        });
    });

    const close = () => lb.classList.remove('is-open');
    lbClose?.addEventListener('click', close);
    lb?.addEventListener('click', (e) => { if (e.target === lb) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
});
</script>
@endpush
