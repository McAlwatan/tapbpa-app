@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Donate to TAPBPA' : 'Changia TAPBPA')

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Support Boxing in Tanzania' : 'Unga Mkono Ngumi za Kulipwa' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Donate to TAPBPA' : 'Changia TAPBPA' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Choose any amount to support Tanzanian professional boxing development, fighter safety, and youth programs. All donations go directly to TAPBPA\'s official CRDB Bank account.'
                : 'Chagua kiasi chochote kusaidia maendeleo ya ngumi za kulipwa Tanzania, usalama wa mabondia na kukuza vipaji. Michango yote huenda moja kwa moja kwenye akaunti rasmi ya CRDB Bank ya TAPBPA.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="contact-grid">
            <div>
                <h2 style="margin:0 0 18px; font-size:28px; font-weight:500;">{{ $isEn ? 'Official Bank Account' : 'Akaunti Rasmi ya Benki' }}</h2>
                <div class="contact-info-list">
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Bank' : 'Benki' }}</small>
                        <p><strong>{{ $bankName }}</strong></p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Account Name' : 'Jina la Akaunti' }}</small>
                        <p><strong>{{ $bankAccountName }}</strong></p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Account Number' : 'Namba ya Akaunti' }}</small>
                        <p><strong style="font-size:20px; letter-spacing:0.04em;">{{ $bankAccountNumber }}</strong></p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'How It Works' : 'Utaratibu' }}</small>
                        <p>{{ $isEn
                            ? '1. Fill this form to receive a unique DON reference. 2. Transfer via bank or mobile money to CRDB. 3. Submit your transaction reference/slip to get an official receipt.'
                            : '1. Jaza fomu hii upate namba ya kumbukumbu (DON). 2. Lipa kupitia benki au simu kwenda CRDB. 3. Weka namba ya muamala/risiti upate risiti rasmi.' }}</p>
                    </div>
                </div>
            </div>

            <div class="contact-form">
                <h2 style="margin:0 0 20px; font-size:26px; font-weight:500;">{{ $isEn ? 'Make a Donation' : 'Fanya Mchango' }}</h2>

                @if ($errors->any())
                    <div class="alert-err">
                        @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('site.donate.store') }}">
                    @csrf
                    <div class="cf-field">
                        <label for="amount">{{ $isEn ? 'Amount (TZS) *' : 'Kiasi (TZS) *' }}</label>
                        <input id="amount" name="amount" type="number" min="1000" step="1000" value="{{ old('amount', 50000) }}" required>
                    </div>

                    <div class="cf-row-2">
                        <div class="cf-field">
                            <label for="donor_name">{{ $isEn ? 'Your Name (optional if anonymous)' : 'Jina Lako (hiari)' }}</label>
                            <input id="donor_name" name="donor_name" type="text" value="{{ old('donor_name') }}">
                        </div>
                        <div class="cf-field">
                            <label for="phone">{{ $isEn ? 'Phone Number (private)' : 'Namba ya Simu (siri)' }}</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+255 7XX XXX XXX">
                        </div>
                    </div>

                    <div class="cf-field">
                        <label for="message">{{ $isEn ? 'Message (optional)' : 'Ujumbe (hiari)' }}</label>
                        <textarea id="message" name="message" rows="3">{{ old('message') }}</textarea>
                    </div>

                    <div class="cf-field" style="display:flex; flex-direction:column; gap:8px;">
                        <label style="display:flex; align-items:center; gap:10px; text-transform:none; letter-spacing:0; font-weight:400;">
                            <input type="checkbox" name="is_anonymous" value="1" style="width:auto;" {{ old('is_anonymous') ? 'checked' : '' }}>
                            {{ $isEn ? 'Keep my name anonymous on the public donors list' : 'Nisionyeshe jina langu hadharani (Anonymous)' }}
                        </label>
                        <label style="display:flex; align-items:center; gap:10px; text-transform:none; letter-spacing:0; font-weight:400;">
                            <input type="checkbox" name="show_amount_publicly" value="1" style="width:auto;" {{ old('show_amount_publicly') ? 'checked' : '' }}>
                            {{ $isEn ? 'Allow TAPBPA to display my donation amount' : 'Ruhusu kiasi cha mchango wangu kuonekana hadharani' }}
                        </label>
                    </div>

                    <button type="submit" class="cf-btn">{{ $isEn ? 'Get Donation Reference' : 'Pata Namba ya Mchango' }} &rarr;</button>
                </form>
            </div>
        </div>
    </div>
</section>

@if ($donors->isNotEmpty())
<section class="sec-white">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Thank You' : 'Shukrani' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Recent Confirmed Donors' : 'Wachangiaji Waliothibitishwa' }}</h2>
            </div>
        </div>
        <div class="card-grid-3">
            @foreach ($donors as $d)
            <div class="member-card">
                <span class="member-card__role">{{ $d->confirmed_at?->format('d M Y') }}</span>
                <h3 class="member-card__name">{{ $d->donor_name ?: 'TAPBPA Supporter' }}</h3>
                @if ($d->message)<p style="color:var(--muted); margin:6px 0 0; font-size:14px;">"{{ $d->message }}"</p>@endif
                @if ($d->show_amount_publicly)
                    <div class="member-card__meta"><span>{{ number_format($d->amount) }} TZS</span><span>{{ $isEn ? 'Confirmed' : 'Imethibitishwa' }}</span></div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
