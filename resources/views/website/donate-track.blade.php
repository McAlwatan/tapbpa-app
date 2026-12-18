@extends('layouts.site')

@section('title', $donation->reference)

@section('content')
@php $isEn = app()->getLocale() === 'en'; @endphp

<section class="page-hero">
    <div class="wrap">
        <div class="page-hero__kicker">{{ $donation->reference }}</div>
        <h1 class="page-hero__title">{{ number_format($donation->amount) }} TZS</h1>
        <p class="page-hero__sub">
            {{ $isEn ? 'Status:' : 'Hali:' }} <strong>{{ strtoupper(str_replace('_', ' ', $donation->status)) }}</strong>
            @if ($donation->receipt_number) &middot; {{ $isEn ? 'Receipt:' : 'Risiti:' }} <strong>{{ $donation->receipt_number }}</strong> @endif
        </p>
    </div>
</section>

<section class="sec-chalk">
    <div class="wrap">
        <div class="prose-wrap">
            @if (session('slip_saved'))
                <div class="alert-ok">{{ session('slip_saved') }}</div>
            @endif
            @if ($donation->rejection_reason)
                <div class="alert-err">{{ $donation->rejection_reason }}</div>
            @endif

            <div class="contact-form" style="margin-bottom:28px;">
                <h3 style="margin:0 0 12px;">{{ $isEn ? 'Bank Transfer Details' : 'Taarifa za Malipo Benki' }}</h3>
                <p style="margin:0 0 6px;"><strong>{{ $bankName }}</strong> &middot; {{ $bankAccountName }} &middot; <strong>{{ $bankAccountNumber }}</strong></p>
                <p style="margin:0; color:var(--muted);">{{ $isEn ? 'Use Reference:' : 'Tumia Kumbukumbu:' }} <strong style="color:var(--blue);">{{ $donation->reference }}</strong></p>
            </div>

            @if ($donation->status !== 'confirmed')
            <div class="contact-form">
                <h3 style="margin:0 0 16px;">{{ $isEn ? 'Submit Payment Proof' : 'Wasilisha Uthibitisho wa Malipo' }}</h3>
                <form method="POST" action="{{ route('site.donate.slip', $donation->tracking_token) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="cf-field">
                        <label for="payment_reference">{{ $isEn ? 'Bank / Mobile Money Transaction ID *' : 'Namba ya Muamala *' }}</label>
                        <input id="payment_reference" name="payment_reference" type="text" value="{{ old('payment_reference', $donation->payment_reference) }}" required>
                    </div>
                    <div class="cf-field">
                        <label for="slip">{{ $isEn ? 'Payment Slip (PDF/JPG/PNG, optional)' : 'Picha ya Risiti (PDF/JPG/PNG, hiari)' }}</label>
                        <input id="slip" name="slip" type="file" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <button type="submit" class="cf-btn">{{ $isEn ? 'Submit Proof' : 'Tuma Uthibitisho' }} &rarr;</button>
                </form>
            </div>
            @else
            <div class="alert-ok">
                {{ $isEn ? 'Thank you! Your donation is confirmed. Official Receipt:' : 'Asante! Mchango wako umethibitishwa. Risiti Rasmi:' }}
                <strong>{{ $donation->receipt_number }}</strong>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
