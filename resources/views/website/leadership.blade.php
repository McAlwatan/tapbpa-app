@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Leadership, Patrons & Advisory Board' : 'Uongozi, Walezi na Baraza la Ushauri')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $sections = [
        'current_leader' => '01',
        'past_leader' => '02',
        'patron_local' => '03',
        'patron_international' => '04',
        'advisory_board' => '05',
    ];
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">NSC 12961 &middot; {{ $isEn ? 'Governance' : 'Utawala wa Chama' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Leadership, Patrons & Board' : 'Uongozi, Walezi na Baraza' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Current executive leaders, past Chairpersons and Secretaries, local and international patrons (Walezi), and the TAPBPA Advisory Board (Baraza la Ushauri).'
                : 'Viongozi wa sasa, Wenyeviti na Makatibu waliopita, Walezi wa ndani na wa kimataifa, pamoja na Baraza la Ushauri la TAPBPA.' }}
        </p>
    </div>
</section>

@foreach ($sections as $type => $num)
    @php $list = $groups->get($type, collect()); @endphp
    <section class="{{ $loop->odd ? 'sec-chalk' : 'sec-white' }}">
        <div class="wrap">
            <div class="sec-head">
                <div>
                    <span class="sec-head__kicker">{{ $num }} / TAPBPA</span>
                    <h2 class="sec-head__title">{{ \App\Models\PublicProfile::groupLabel($type, $isEn) }}</h2>
                </div>
            </div>

            @if ($list->isNotEmpty())
                <div class="card-grid-3">
                    @foreach ($list as $person)
                    <div class="ed-card">
                        <div class="ed-card__img" style="display:flex; align-items:center; justify-content:center; background:#141414; aspect-ratio:4/4;">
                            @if ($person->photoUrl())
                                <img src="{{ $person->photoUrl() }}?v=2" alt="{{ $person->name }}" loading="lazy" style="object-position: center top;">
                            @else
                                <div style="color:rgba(242,242,242,0.35); font-size:44px; font-weight:600; letter-spacing:-0.04em;">
                                    {{ collect(explode(' ', $person->name))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                                </div>
                            @endif
                        </div>
                        <div class="ed-card__body">
                            <div class="ed-card__meta">
                                <span class="ed-card__tag">{{ $person->roleTitle($isEn) }}</span>
                                @if ($person->years_served)<span>{{ $person->years_served }}</span>@endif
                            </div>
                            <h3 class="ed-card__title">{{ $person->name }}</h3>
                            @if ($person->bioText($isEn))
                                <p class="ed-card__excerpt">{{ $person->bioText($isEn) }}</p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p style="color:var(--muted);">{{ $isEn ? 'Records will be published here by the TAPBPA Secretariat.' : 'Taarifa za sehemu hii zitachapishwa hapa na Ofisi ya TAPBPA.' }}</p>
            @endif
        </div>
    </section>
@endforeach
@endsection
