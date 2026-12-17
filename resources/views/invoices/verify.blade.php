<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('portal.invoices.verify_title') }} | TAPBPA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tapbpa-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v=9">
</head>
<body>
<main class="stage">
    <div style="width:100%; max-width:560px; background:#fff; border:1px solid #d9d9d9; padding:36px;">
        <div class="brand" style="margin-bottom:20px;">
            <img src="{{ asset('images/tapbpa-logo.png') }}" alt="TAPBPA" width="42" height="42">
            <span>{{ __('portal.assoc') }}</span>
        </div>

        @if ($invoice)
            <div class="notice notice--ok">
                <b>{{ __('portal.invoices.verify_valid') }}</b>
                <p>{{ $invoice->receipt_number }}</p>
            </div>
            <dl class="summary">
                <div><dt>{{ __('portal.review.applicant') }}</dt><dd>{{ $invoice->user->name }}</dd></div>
                <div><dt>{{ __('portal.fees.fee') }}</dt><dd>{{ $invoice->feeType->name() }}</dd></div>
                <div><dt>{{ __('portal.invoices.amount') }}</dt><dd>{{ number_format($invoice->amount) }} {{ $invoice->currency }}</dd></div>
                <div><dt>{{ __('portal.invoices.paid_at') }}</dt><dd>{{ $invoice->paid_at?->timezone('Africa/Dar_es_Salaam')->format('d M Y, H:i') }}</dd></div>
            </dl>
        @else
            <div class="notice notice--warn">
                <b>{{ __('portal.invoices.verify_invalid') }}</b>
            </div>
        @endif

        <p class="switch"><a href="{{ url('/') }}">TAPBPA</a></p>
    </div>
</main>
</body>
</html>
