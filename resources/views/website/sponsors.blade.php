@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Sponsors & Donors' : 'Wadhamini na Wachangiaji')

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Official Partners' : 'Wadau Rasmi' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Sponsors & Donors' : 'Wadhamini na Wachangiaji' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Organisations and supporters partnering with TAPBPA to elevate Tanzanian professional boxing. There is no fixed sponsorship amount — choose any level of support.'
                : 'Mashirika na wadau wanaoshirikiana na TAPBPA kukuza ngumi za kulipwa Tanzania. Hakuna kiasi maalumu cha udhamini — chagua kiwango chochote unachoweza.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <span class="sec-head__kicker">{{ $isEn ? 'Approved Partners' : 'Wadhamini Rasmi' }}</span>
                <h2 class="sec-head__title">{{ $isEn ? 'Official Sponsors' : 'Wadhamini Wetu' }}</h2>
            </div>
        </div>

        @if ($sponsors->isNotEmpty())
            <div class="card-grid-3" style="margin-bottom:56px;">
                @foreach ($sponsors as $sp)
                <div class="member-card">
                    @if ($sp->logoUrl())
                        <img src="{{ $sp->logoUrl() }}" alt="{{ $sp->organization_name }}" style="height:52px; width:auto; object-fit:contain; margin-bottom:14px;">
                    @endif
                    <span class="member-card__role">{{ $isEn ? 'Official Sponsor' : 'Mdhamini Rasmi' }}</span>
                    <h3 class="member-card__name">{{ $sp->organization_name }}</h3>
                    @if ($sp->message)<p style="color:var(--muted); margin:6px 0 0; font-size:14px;">{{ $sp->message }}</p>@endif
                    <div class="member-card__meta">
                        <span>@if ($sp->show_amount_publicly) {{ number_format($sp->amount) }} TZS @else TAPBPA Partner @endif</span>
                        @if ($sp->website_url)
                            <a href="{{ $sp->website_url }}" target="_blank" rel="noopener" style="color:var(--blue); font-weight:600;">Website &nearr;</a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <p style="color:var(--muted); margin-bottom:48px;">
                {{ $isEn ? 'Be among the first official corporate sponsors of TAPBPA.' : 'Kuwa miongoni mwa wadhamini wa kwanza rasmi wa TAPBPA.' }}
            </p>
        @endif

        <div class="contact-form">
            <h2 style="margin:0 0 8px; font-size:26px; font-weight:500;">{{ $isEn ? 'Apply to Sponsor TAPBPA' : 'Omba Kuwa Mdhamini wa TAPBPA' }}</h2>
            <p style="margin:0 0 22px; color:var(--muted); font-size:14.5px;">
                {{ $isEn ? 'Choose your own sponsorship amount. Once payment is confirmed and approved by TAPBPA leadership, your logo and link appear here.' : 'Chagua kiasi chako cha udhamini. Baada ya malipo kuthibitishwa na uongozi wa TAPBPA kuidhinisha, nembo na kiungo chako vitaonekana hapa.' }}
            </p>

            @if ($errors->any())
                <div class="alert-err">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('site.sponsors.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="cf-row-2">
                    <div class="cf-field">
                        <label for="organization_name">{{ $isEn ? 'Organisation Name *' : 'Jina la Kampuni / Taasisi *' }}</label>
                        <input id="organization_name" name="organization_name" type="text" value="{{ old('organization_name') }}" required>
                    </div>
                    <div class="cf-field">
                        <label for="amount">{{ $isEn ? 'Sponsorship Amount (TZS) *' : 'Kiasi cha Udhamini (TZS) *' }}</label>
                        <input id="amount" name="amount" type="number" min="10000" step="1000" value="{{ old('amount', 500000) }}" required>
                    </div>
                </div>
                <div class="cf-row-2">
                    <div class="cf-field">
                        <label for="website_url">{{ $isEn ? 'Website URL (optional)' : 'Tovuti (hiari)' }}</label>
                        <input id="website_url" name="website_url" type="url" value="{{ old('website_url') }}" placeholder="https://">
                    </div>
                    <div class="cf-field">
                        <label for="contact_phone">{{ $isEn ? 'Contact Phone (private)' : 'Namba ya Simu (siri)' }}</label>
                        <input id="contact_phone" name="contact_phone" type="text" value="{{ old('contact_phone') }}">
                    </div>
                </div>
                <div class="cf-field">
                    <label for="logo">{{ $isEn ? 'Organisation Logo (JPG/PNG)' : 'Nembo ya Kampuni (JPG/PNG)' }}</label>
                    <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div class="cf-field">
                    <label for="message">{{ $isEn ? 'Short Message' : 'Ujumbe Mfupi' }}</label>
                    <textarea id="message" name="message" rows="3">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="cf-btn">{{ $isEn ? 'Submit Sponsorship Application' : 'Wasilisha Ombi la Udhamini' }} &rarr;</button>
            </form>
        </div>
    </div>
</section>
@endsection
