@extends('layouts.site')

@section('title', $sponsor->reference)

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $sponsor->reference }}</div>
        <h1 class="page-hero__title">{{ $sponsor->organization_name }}</h1>
        <p class="page-hero__sub">
            {{ number_format($sponsor->amount) }} TZS &middot;
            {{ $isEn ? 'Payment:' : 'Malipo:' }} <strong>{{ strtoupper(str_replace('_', ' ', $sponsor->payment_status)) }}</strong> &middot;
            {{ $isEn ? 'Approval:' : 'Idhini:' }} <strong>{{ strtoupper($sponsor->approval_status) }}</strong>
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            @if (session('slip_saved'))
                <div class="alert-ok">{{ session('slip_saved') }}</div>
            @endif

            <div class="contact-form" style="margin-bottom:28px;">
                <h3 style="margin:0 0 10px;">{{ $isEn ? 'Official CRDB Account' : 'Akaunti Rasmi ya CRDB' }}</h3>
                <p style="margin:0;"><strong>{{ $bankName }}</strong> &middot; {{ $bankAccountName }} &middot; <strong>{{ $bankAccountNumber }}</strong> &middot; Ref: <strong style="color:var(--blue);">{{ $sponsor->reference }}</strong></p>
            </div>

            @if ($sponsor->payment_status !== 'confirmed')
            <div class="contact-form">
                <h3 style="margin:0 0 16px;">{{ $isEn ? 'Submit Sponsorship Payment Proof' : 'Wasilisha Uthibitisho wa Malipo ya Udhamini' }}</h3>
                <form method="POST" action="{{ route('site.sponsors.slip', $sponsor->tracking_token) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="cf-field">
                        <label for="payment_reference">{{ $isEn ? 'Transaction ID *' : 'Namba ya Muamala *' }}</label>
                        <input id="payment_reference" name="payment_reference" type="text" value="{{ old('payment_reference', $sponsor->payment_reference) }}" required>
                    </div>
                    <div class="cf-field">
                        <label for="slip">{{ $isEn ? 'Payment Slip (PDF/JPG/PNG)' : 'Picha ya Risiti (PDF/JPG/PNG)' }}</label>
                        <input id="slip" name="slip" type="file" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <button type="submit" class="cf-btn">{{ $isEn ? 'Submit Proof' : 'Tuma Uthibitisho' }} &rarr;</button>
                </form>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
