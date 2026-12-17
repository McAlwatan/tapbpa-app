<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->receipt_number }} | TAPBPA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tapbpa-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v=9">
    <style>
        .rcp-wrap { max-width: 760px; margin: 36px auto; background: #fff; border: 1px solid #d9d9d9; padding: 40px 44px; }
        .rcp-head { display: flex; align-items: center; justify-content: space-between; gap: 20px; border-bottom: 2px solid #0f0f0f; padding-bottom: 20px; margin-bottom: 24px; }
        .rcp-brand { display: flex; align-items: center; gap: 14px; }
        .rcp-brand img { width: 52px; height: 52px; border-radius: 50%; }
        .rcp-brand h1 { margin: 0; font-size: 24px; letter-spacing: -0.03em; }
        .rcp-brand p { margin: 2px 0 0; font-size: 13px; color: #737373; }
        .rcp-badge { padding: 6px 14px; background: #1f6ccc; color: #fff; font-size: 13px; font-weight: 600; }
        .rcp-actions { display: flex; gap: 12px; margin-top: 28px; }
        .rcp-verify { margin-top: 22px; padding: 14px 16px; background: #f5f5f5; border-left: 3px solid #1f6ccc; font-size: 13px; color: #525252; }
        @media print { .rcp-actions { display: none; } body { background: #fff; } .rcp-wrap { border: 0; margin: 0; padding: 0; } }
    </style>
</head>
<body>
<div class="rcp-wrap">
    @if (session('paid_now'))
        <div class="notice notice--ok" style="margin-bottom: 20px;"><p>{{ session('paid_now') }}</p></div>
    @endif

    <div class="rcp-head">
        <div class="rcp-brand">
            <img src="{{ asset('images/tapbpa-logo.png') }}" alt="TAPBPA">
            <div>
                <h1>TAPBPA — {{ __('portal.invoices.receipt_title') }}</h1>
                <p>{{ __('portal.assoc') }}</p>
            </div>
        </div>
        <span class="rcp-badge">{{ __('portal.invoices.statuses.paid') }}</span>
    </div>

    <dl class="summary">
        <div><dt>{{ __('portal.invoices.receipt_no') }}</dt><dd>{{ $invoice->receipt_number }}</dd></div>
        <div><dt>{{ __('portal.invoices.reference') }}</dt><dd>{{ $invoice->reference }}</dd></div>
        <div><dt>{{ __('portal.review.applicant') }}</dt><dd>{{ $invoice->user->name }}</dd></div>
        <div><dt>{{ __('portal.fees.fee') }}</dt><dd>{{ $invoice->feeType->name() }}</dd></div>
        <div><dt>{{ __('portal.invoices.amount') }}</dt><dd><strong>{{ number_format($invoice->amount) }} {{ $invoice->currency }}</strong></dd></div>
        <div><dt>{{ __('portal.invoices.paid_at') }}</dt><dd>{{ $invoice->paid_at?->timezone('Africa/Dar_es_Salaam')->format('d M Y, H:i') }}</dd></div>
        @if ($payment?->provider_reference)
            <div><dt>{{ __('portal.invoices.tx_ref') }}</dt><dd>{{ $payment->provider_reference }}</dd></div>
        @endif
    </dl>

    <div class="rcp-verify">
        <strong>{{ __('portal.invoices.verify_label') }}:</strong>
        <a href="{{ $verifyUrl }}">{{ $verifyUrl }}</a>
    </div>

    <div class="rcp-actions">
        <button type="button" class="btn" style="padding: 0 24px;" onclick="window.print()">{{ __('portal.invoices.print') }}</button>
        <a href="{{ $dashboardUrl }}" class="btn btn--ghost" style="padding: 0 24px; text-decoration: none;">{{ __('portal.landing.nav.dashboard') }}</a>
    </div>
</div>
</body>
</html>
