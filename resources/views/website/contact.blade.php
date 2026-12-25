@extends('layouts.site')

@section('title', app()->getLocale() === 'en' ? 'Contact TAPBPA' : 'Wasiliana na TAPBPA')

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $isEn ? 'Secretariat Office' : 'Ofisi ya Katibu Mkuu' }}</div>
        <h1 class="page-hero__title">{{ $isEn ? 'Contact TAPBPA' : 'Wasiliana Nasi' }}</h1>
        <p class="page-hero__sub">
            {{ $isEn
                ? 'Reach the TAPBPA Secretariat in Dar es Salaam for membership inquiries, fight permits, sponsorships, or press accreditation.'
                : 'Wasiliana na Ofisi ya TAPBPA Dar es Salaam kwa maswali ya uanachama, vibali vya mapambano, udhamini au habari.' }}
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="contact-grid">
            <div>
                <h2 style="margin:0 0 20px; font-size:28px; font-weight:500;">
                    {{ $isEn ? 'Official Office Details' : 'Anuani Rasmi ya Ofisi' }}
                </h2>
                <div class="contact-info-list">
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Physical Address' : 'Mahali ilipo Ofisi' }}</small>
                        <p>Dar es Salaam, Tanzania</p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Postal Address' : 'Sanduku la Posta' }}</small>
                        <p>P.O. Box 105880, Dar es Salaam (S.L.P. 105880)</p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Leadership Contacts' : 'Namba za Viongozi Wakuu' }}</small>
                        <p style="line-height:1.8;">
                            <strong>{{ $isEn ? 'Chairman (Mwenyekiti)' : 'Mwenyekiti' }} — SAMWEL SUMWA:</strong> <a href="tel:+255784783628" style="color:var(--blue); text-decoration:none;">+255 784 783 628</a><br>
                            <strong>{{ $isEn ? 'Secretary General (Katibu Mkuu)' : 'Katibu Mkuu' }} — PRISCILLA MOLLEL:</strong> <a href="tel:+255692903810" style="color:var(--blue); text-decoration:none;">+255 692 903 810</a><br>
                            <strong>{{ $isEn ? 'Treasurer (Mweka Hazina)' : 'Mweka Hazina' }} — ABDUL SALIM:</strong> <a href="tel:+255719762606" style="color:var(--blue); text-decoration:none;">+255 719 762 606</a>
                        </p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Registration' : 'Usajili Rasmi' }}</small>
                        <p>NSC 12961 &mdash; National Sports Council of Tanzania (BMT)</p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Official Bank Account' : 'Akaunti Rasmi ya Benki' }}</small>
                        <p>{{ $bankName }} &middot; {{ $bankAccountName }} &middot; <strong>{{ $bankAccountNumber }}</strong></p>
                    </div>
                    <div class="contact-info-row">
                        <small>{{ $isEn ? 'Social Media' : 'Mitandao ya Kijamii' }}</small>
                        <p>Instagram / Facebook / TikTok: <strong>@tapbpa_tz</strong></p>
                    </div>
                </div>
            </div>

            <div class="contact-form">
                <h2 style="margin:0 0 20px; font-size:26px; font-weight:500;">
                    {{ $isEn ? 'Send a Message' : 'Tuma Ujumbe' }}
                </h2>

                @if (session('contact_sent'))
                    <div class="alert-ok">{{ session('contact_sent') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert-err">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('site.contact.store') }}">
                    @csrf
                    <div class="cf-field">
                        <label for="name">{{ $isEn ? 'Full Name *' : 'Jina Kamili *' }}</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required>
                    </div>

                    <div class="cf-row-2">
                        <div class="cf-field">
                            <label for="phone">{{ $isEn ? 'Phone Number' : 'Namba ya Simu' }}</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+255 7XX XXX XXX">
                        </div>
                        <div class="cf-field">
                            <label for="email">{{ $isEn ? 'Email Address' : 'Barua Pepe' }}</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}">
                        </div>
                    </div>

                    <div class="cf-field">
                        <label for="subject">{{ $isEn ? 'Subject *' : 'Kichwa cha Ujumbe *' }}</label>
                        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required>
                    </div>

                    <div class="cf-field">
                        <label for="message">{{ $isEn ? 'Message *' : 'Ujumbe Wako *' }}</label>
                        <textarea id="message" name="message" rows="5" required>{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="cf-btn">
                        {{ $isEn ? 'Send Message' : 'Tuma Ujumbe' }} &rarr;
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
