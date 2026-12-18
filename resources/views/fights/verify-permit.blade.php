@extends('layouts.site')

@section('title', 'Verify Fight Permit — ' . $permitNumber)

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Permit Verification' : 'Uthibitisho wa Kibali cha Pambano' }}</div>
        <h1 class="page-hero__title">{{ $permitNumber }}</h1>
        <p class="page-hero__sub">
            @if ($fightNight)
                {{ $isEn ? 'This TAPBPA Fight Permit is VALID and officially sanctioned.' : 'Kibali hiki cha Pambano cha TAPBPA ni HALALI na kimeidhinishwa rasmi.' }}
            @else
                {{ $isEn ? 'No valid TAPBPA Fight Permit was found matching this number.' : 'Hakuna kibali halali cha TAPBPA kilichopatikana kwa namba hii.' }}
            @endif
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            @if ($fightNight)
                <div class="alert-ok">
                    <strong>{{ $isEn ? 'VALID PERMIT' : 'KIBALI HALALI' }}</strong> &mdash; {{ $fightNight->title }} ({{ $fightNight->event_date->format('d M Y') }})
                </div>
                <div class="contact-form">
                    <p><strong>{{ $isEn ? 'Organisation:' : 'Kampuni ya Ukuzaji:' }}</strong> {{ $fightNight->organisation?->name }}</p>
                    <p><strong>{{ $isEn ? 'Promoter:' : 'Promota:' }}</strong> {{ $fightNight->user?->name }}</p>
                    <p><strong>{{ $isEn ? 'Venue:' : 'Ukumbi:' }}</strong> {{ $fightNight->venue }}, {{ $fightNight->city }}</p>
                    <p><strong>{{ $isEn ? 'Sanctioned Fights (BUTI):' : 'Idadi ya Mapambano (BUTI):' }}</strong> {{ $fightNight->bouts->count() }}</p>
                    @if ($fightNight->bmt_permit_number)
                        <p><strong>BMT Permit No.:</strong> {{ $fightNight->bmt_permit_number }}</p>
                    @endif
                </div>
            @else
                <div class="alert-err">
                    {{ $isEn ? 'Permit not found. Please check the permit number and try again.' : 'Kibali hakijapatikana. Tafadhali hakiki namba ya kibali na ujaribu tena.' }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
