@extends('layouts.auth')

@section('title', __('portal.invoices.pay_title') . ' · ' . $invoice->reference)
@section('card_class', 'card--wide')

@section('content')
    <div class="intro intro--row">
        <img class="intro-logo" src="{{ asset('images/tapbpa-logo.png') }}" alt="" width="46" height="46">
        <div>
            <h1>{{ $invoice->feeType->name() }}</h1>
            <p>{{ $invoice->reference }} · <strong>{{ number_format($invoice->amount) }} {{ $invoice->currency }}</strong> · {{ $invoice->status->label() }}</p>
        </div>
    </div>

    @if (session('ussd_sent'))
        <div class="notice notice--ok" role="status"><p>{{ session('ussd_sent') }}</p></div>
    @endif
    @if (session('slip_saved'))
        <div class="notice notice--ok" role="status"><p>{{ session('slip_saved') }}</p></div>
    @endif
    @if ($errors->any())
        <div class="notice notice--warn" role="alert"><p>{{ $errors->first() }}</p></div>
    @endif

    @if ($invoice->status === \App\Enums\InvoiceStatus::Paid)
        <div class="notice notice--ok">
            <b>{{ __('portal.invoices.paid_heading') }}</b>
            <p>{{ __('portal.invoices.receipt_no') }}: <strong>{{ $invoice->receipt_number }}</strong></p>
        </div>
        <div class="btn-row">
            <a href="{{ $dashboardUrl }}" class="btn btn--ghost" style="text-decoration:none;">{{ __('portal.landing.nav.dashboard') }}</a>
            <a href="{{ route('invoices.receipt', $invoice) }}" class="btn" style="text-decoration:none;">{{ __('portal.invoices.view_receipt') }}</a>
        </div>
    @elseif ($invoice->status === \App\Enums\InvoiceStatus::PendingConfirmation)
        <div class="notice">
            <b>{{ __('portal.onboarding.pending_heading') }}</b>
            <p>{{ __('portal.onboarding.pending_text') }}</p>
        </div>
        <p class="switch"><a href="{{ $dashboardUrl }}">{{ __('portal.invoices.back') }}</a></p>
    @else
        {{-- 1. Instant Pay via ClickPesa (USSD Push + BillPay Control Number) --}}
        <div class="doc" style="margin-bottom: 16px;">
            <div class="doc-head" style="margin-bottom: 10px;">
                <strong>{{ __('portal.invoices.instant_heading') }}</strong>
                <span class="chip chip--ok">ClickPesa</span>
            </div>

            @if ($invoice->control_number)
                <dl class="summary" style="margin-bottom: 12px;">
                    <div>
                        <dt>{{ __('portal.invoices.control_number') }}</dt>
                        <dd>
                            <code id="cn-val">{{ $invoice->control_number }}</code>
                            <button type="button" class="link-btn" style="margin-left:8px;" onclick="navigator.clipboard?.writeText('{{ $invoice->control_number }}')">{{ __('portal.invoices.copy') }}</button>
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('portal.invoices.amount') }}</dt>
                        <dd>{{ number_format($invoice->amount) }} {{ $invoice->currency }}</dd>
                    </div>
                </dl>
            @endif

            <form method="POST" action="{{ route('invoices.ussd', $invoice) }}" class="form">
                @csrf
                <div class="field">
                    <label for="ussd_phone">{{ __('portal.invoices.ussd_phone') }}</label>
                    <input id="ussd_phone" name="phone" type="tel" value="{{ old('phone', $invoice->user->phone) }}" required>
                </div>
                <button type="submit" class="btn">{{ __('portal.invoices.ussd_btn') }}</button>
            </form>

            @if ($isSandbox)
                <form method="POST" action="{{ route('invoices.sandbox_pay', $invoice) }}" style="margin-top: 10px;">
                    @csrf
                    <button type="submit" class="btn btn--ghost" style="width:100%;">
                        {{ __('portal.invoices.sandbox_simulate') }}
                    </button>
                </form>
            @endif
        </div>

        {{-- 2. Manual CRDB Bank Slip Fallback --}}
        <details class="doc">
            <summary style="cursor:pointer; font-weight:600;">{{ __('portal.invoices.manual_heading') }}</summary>
            <dl class="summary" style="margin: 12px 0;">
                <div><dt>{{ __('portal.invoices.bank') }}</dt><dd>{{ $bankName }}</dd></div>
                <div><dt>{{ __('portal.invoices.account_name') }}</dt><dd>{{ $bankAccountName }}</dd></div>
                @if ($bankAccountNumber)
                    <div><dt>{{ __('portal.invoices.account_number') }}</dt><dd>{{ $bankAccountNumber }}</dd></div>
                @endif
                <div><dt>{{ __('portal.invoices.reference') }}</dt><dd>{{ $invoice->reference }}</dd></div>
            </dl>

            <form method="POST" action="{{ route('invoices.manual', $invoice) }}" enctype="multipart/form-data" class="form form--grid">
                @csrf
                <div class="field">
                    <label for="provider_reference">{{ __('portal.invoices.tx_ref') }}</label>
                    <input id="provider_reference" name="provider_reference" type="text" value="{{ old('provider_reference') }}" required>
                </div>
                <div class="field">
                    <label for="paid_date">{{ __('portal.invoices.paid_date') }}</label>
                    <input id="paid_date" name="paid_date" type="date" value="{{ old('paid_date', now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label for="amount">{{ __('portal.invoices.amount') }}</label>
                    <input id="amount" name="amount" type="text" inputmode="numeric" value="{{ old('amount', $invoice->amount) }}" required>
                </div>
                <div class="field">
                    <label for="slip">{{ __('portal.invoices.slip') }}</label>
                    <input id="slip" name="slip" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
                <button type="submit" class="btn btn--ghost span-2">{{ __('portal.invoices.submit_slip') }}</button>
            </form>
        </details>

        <p class="switch"><a href="{{ $dashboardUrl }}">{{ __('portal.invoices.back') }}</a></p>
    @endif
@endsection
