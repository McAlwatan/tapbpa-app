@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'About TAPBPA' : 'Kuhusu TAPBPA')

@section('content')
@php
    $isEn = app()->getLocale() === 'en';
    $arrow = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2.5 11.5L11.5 2.5M4.5 2.5h7v7"/></svg>';
@endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">NSC 12961 &middot; {{ $isEn ? 'Established 2022' : 'Ilisajiliwa 2022' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'About TAPBPA' : 'Kuhusu TAPBPA' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'The Tanzania Association of Professional Boxing Promoters and Agents (TAPBPA) unites licensed boxing promoters and agents to protect boxers, standardize fight promotions, and grow professional boxing across Tanzania.'
                : 'Chama cha Wakuzaji na Mawakala wa Ngumi za Kulipwa Tanzania (TAPBPA) kinawaunganisha mapromota na mawakala ili kulinda maslahi ya mabondia, kusimamia viwango vya mapambano, na kukuza mchezo wa ngumi za kulipwa nchini.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Constitutional Mandate' : 'Majukumu ya Kikatiba' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'What TAPBPA Stands For' : 'Nguzo Nne za TAPBPA' }}</h2>
            </div>
        </div>

        <div class="pillars-grid">
            <div class="pillar-cell">
                <div class="pillar-cell__num">01</div>
                <h3>{{ $isEn ? 'Member Registration & Ethics' : 'Usajili na Maadili ya Wanachama' }}</h3>
                <p>{{ $isEn
                    ? 'Vetting and registering qualified promoters and agents across Tanzania with verified NIDA identity, police clearance, and constitutional compliance.'
                    : 'Kuhakiki na kusajili mapromota na mawakala wenye sifa kote nchini kwa kuzingatia utambulisho wa NIDA, cheti cha polisi na Katiba ya Chama.' }}</p>
            </div>
            <div class="pillar-cell">
                <div class="pillar-cell__num">02</div>
                <h3>{{ $isEn ? 'Sanctioning & Fight Permits (BUTI)' : 'Vibali vya Mapambano (BUTI)' }}</h3>
                <p>{{ $isEn
                    ? 'Coordinating with the National Sports Council (BMT) so every small and major fight card meets safety, medical, and contractual standards.'
                    : 'Kushirikiana na Baraza la Michezo la Taifa (BMT) kuhakikisha kila pambano dogo na kubwa linafuata kanuni za usalama, afya na mikataba.' }}</p>
            </div>
            <div class="pillar-cell">
                <div class="pillar-cell__num">03</div>
                <h3>{{ $isEn ? 'International Boxer Representation' : 'Mabondia Wanaokwenda Nje ya Nchi' }}</h3>
                <p>{{ $isEn
                    ? 'Safeguarding Tanzanian boxers travelling abroad for international bouts through transparent contracts and verified agent clearances.'
                    : 'Kulinda haki na usalama wa mabondia wa Tanzania wanaokwenda kupigana nje ya nchi kupitia mikataba ya wazi na mawakala waliosajiliwa.' }}</p>
            </div>
            <div class="pillar-cell">
                <div class="pillar-cell__num">04</div>
                <h3>{{ $isEn ? 'Financial Transparency' : 'Uwazi wa Fedha na Mapato' }}</h3>
                <p>{{ $isEn
                    ? 'All association fees and BMT remittances are collected through TAPBPA\'s official CRDB Bank account and digital invoicing system.'
                    : 'Ada zote za chama na michango ya BMT hukusanywa kwa uwazi kupitia akaunti rasmi ya CRDB Bank na mfumo wa ankara za kidijitali.' }}</p>
            </div>
        </div>
    </div>
</section>

<section class="sec-white">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Official Structure' : 'Muundo wa Uongozi' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Executive Secretariat' : 'Uongozi Mkuu wa Chama' }}</h2>
            </div>
        </div>

        <div class="card-grid-3">
            <div class="member-card">
                <span class="member-card__role">{{ $isEn ? 'Executive Office' : 'Ofisi Kuu' }}</span>
                <h3 class="member-card__name">{{ $isEn ? 'Chairperson (Mwenyekiti)' : 'Mwenyekiti wa Taifa' }}</h3>
                <p style="color:var(--muted); margin:0; font-size:14.5px; line-height:1.55;">
                    {{ $isEn ? 'Chairs the Executive Committee, approves memberships, and represents TAPBPA before BMT and international bodies.' : 'Mwenyekiti wa Kamati Kuu, mwidhinishaji wa uanachama, na mwakilishi mkuu wa TAPBPA mbele ya BMT na wadau wa kimataifa.' }}
                </p>
            </div>
            <div class="member-card">
                <span class="member-card__role">{{ $isEn ? 'Secretariat' : 'Ofisi ya Katibu' }}</span>
                <h3 class="member-card__name">{{ $isEn ? 'General Secretary (Katibu Mkuu)' : 'Katibu Mkuu & Katibu Msaidizi' }}</h3>
                <p style="color:var(--muted); margin:0; font-size:14.5px; line-height:1.55;">
                    {{ $isEn ? 'Manages member applications, official correspondence, fight schedules, and BMT compliance records.' : 'Husimamia maombi ya uanachama, mawasiliano rasmi, ratiba za mapambano, na kumbukumbu za uzingatiaji wa kanuni za BMT.' }}
                </p>
            </div>
            <div class="member-card">
                <span class="member-card__role">{{ $isEn ? 'Finance & Treasury' : 'Ofisi ya Hazina' }}</span>
                <h3 class="member-card__name">{{ $isEn ? 'Treasurer (Mweka Hazina)' : 'Mweka Hazina' }}</h3>
                <p style="color:var(--muted); margin:0; font-size:14.5px; line-height:1.55;">
                    {{ $isEn ? 'Oversees association accounts, verifies payments, issues receipts, and reconciles annual BMT remittances.' : 'Husimamia akaunti za chama, uhakiki wa malipo, utoaji wa risiti rasmi, na uwasilishaji wa ada za BMT.' }}
                </p>
            </div>
        </div>
    </div>
</section>

@if ($fees->isNotEmpty())
<section class="sec-dark">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Official Schedule' : 'Viwango Rasmi vya Ada' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Fees & Official Bank Account' : 'Orodha ya Ada na Akaunti Rasmi' }}</h2>
            </div>
            <a href="{{ route('register') }}" class="cta-link cta-link--light">
                {{ __('portal.landing.nav.register') }} {!! $arrow !!}
            </a>
        </div>

        <div class="card-grid-3">
            @foreach ($fees as $fee)
            <div class="ed-card">
                <div class="ed-card__body">
                    <div class="ed-card__meta">
                        <span class="ed-card__tag">{{ strtoupper($fee->code) }}</span>
                        <span>TZS</span>
                    </div>
                    <h3 class="ed-card__title">{{ $fee->name() }}</h3>
                    <div style="font-size:28px; font-weight:600; color:var(--white); margin-top:auto; padding-top:16px;">
                        {{ number_format($fee->amount) }} TZS
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <p style="margin-top:28px; color:var(--muted-soft); font-size:14.5px;">
            <strong style="color:var(--white);">{{ $isEn ? 'Official Bank:' : 'Benki Rasmi:' }}</strong>
            {{ $bankName }} &middot; {{ $isEn ? 'Account Name:' : 'Jina la Akaunti:' }} {{ $bankAccountName }} &middot; {{ $isEn ? 'Account No.:' : 'Namba ya Akaunti:' }} {{ $bankAccountNumber }}
        </p>
    </div>
</section>
@endif
@endsection
