@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Verify Receipt or Permit' : 'Hakiki Risiti au Kibali')

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">NSC 12961 &middot; {{ $isEn ? 'Public Verification' : 'Uhakiki Rasmi' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Verify Receipt or Permit' : 'Hakiki Risiti au Kibali' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Enter a TAPBPA Receipt Number (e.g. RCP-2026-0001), Fight Permit Number (e.g. PRM-2026-0001), or verification token to confirm authenticity.'
                : 'Weka Namba ya Risiti ya TAPBPA (mfano RCP-2026-0001), Namba ya Kibali cha Pambano (mfano PRM-2026-0001), au tokeni ya uhakiki kuthibitisha uhalali wake.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            <div class="contact-form">
                <form method="GET" action="{{ route('invoices.verify.lookup') }}">
                    <div class="cf-field">
                        <label for="code">{{ $isEn ? 'Receipt Number / Permit Number / Token *' : 'Namba ya Risiti / Kibali / Tokeni *' }}</label>
                        <input id="code" name="code" type="text" value="{{ $code ?? '' }}" placeholder="RCP-2026-0001 or PRM-2026-0001" required>
                    </div>
                    <button type="submit" class="cf-btn">{{ $isEn ? 'Verify Now' : 'Hakiki Sasa' }} &rarr;</button>
                </form>

                @if (filled($code ?? null))
                    <div class="alert-err" style="margin-top:20px; margin-bottom:0;">
                        {{ $isEn
                            ? 'No confirmed TAPBPA receipt or fight permit matched "' . $code . '". Please check the code and try again.'
                            : 'Hakuna risiti au kibali halali cha TAPBPA kilichopatikana kwa "' . $code . '". Tafadhali hakiki namba na ujaribu tena.' }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
