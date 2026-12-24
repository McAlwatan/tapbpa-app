@extends('layouts.auth')

@section('title', __('portal.onboarding.title'))
@section('card_class', 'card--wide')

@section('content')
    <div class="intro intro--row">
        <img class="intro-logo" src="{{ asset('images/tapbpa-logo.png') }}" alt="" width="52" height="52">
        <div>
            <h1>{{ __('portal.onboarding.heading') }}</h1>
            <p>{{ __('portal.onboarding.intro') }}</p>
        </div>
    </div>

    <ol class="steps" aria-label="{{ $statusLabel }}">
        @foreach ($steps as $i => $label)
            <li class="{{ $i + 1 < $step ? 'is-done' : ($i + 1 === $step ? 'is-current' : '') }}"><span>{{ $i + 1 }}</span>{{ $label }}</li>
        @endforeach
    </ol>

    @if (session('saved'))
        <div class="notice notice--ok" role="status"><p>{{ __('portal.onboarding.saved') }}</p></div>
    @endif

    @if (session('missing'))
        <div class="notice notice--warn" role="alert"><p>{{ session('missing') }}</p></div>
    @endif

    @if ($status === 'submitted')
        <div class="notice"><b>{{ __('portal.onboarding.submitted_heading') }}</b><p>{{ __('portal.onboarding.submitted_text') }}</p></div>
    @elseif ($status === 'needs_correction')
        <div class="notice notice--warn"><b>{{ __('portal.onboarding.needs_heading') }}</b><p>{{ __('portal.onboarding.needs_text') }}</p>
            @if ($note)
                <p class="notice-note"><span>{{ __('portal.onboarding.note_label') }}:</span> {{ $note }}</p>
            @endif
        </div>
    @elseif ($status === 'rejected')
        <div class="notice notice--warn"><b>{{ __('portal.onboarding.rejected_heading') }}</b><p>{{ __('portal.onboarding.rejected_text') }}</p>
            @if ($note)
                <p class="notice-note"><span>{{ __('portal.onboarding.note_label') }}:</span> {{ $note }}</p>
            @endif
        </div>
    @elseif ($status === 'approved')
        <div class="notice notice--ok"><b>{{ __('portal.onboarding.approved_heading') }}</b><p>{{ __('portal.onboarding.approved_text') }}</p>@if(!empty($registrationInvoice))<p style="margin-top:10px;"><a href="{{ route('invoices.show', $registrationInvoice) }}" class="btn" style="display:inline-flex;padding:0 20px;height:44px;text-decoration:none;">{{ __('portal.invoices.pay_now') }} ({{ number_format($registrationInvoice->amount) }} TZS)</a></p>@endif</div>
    @elseif ($status === 'payment_pending')
        <div class="notice"><b>{{ __('portal.onboarding.pending_heading') }}</b><p>{{ __('portal.onboarding.pending_text') }}</p></div>
    @endif

    @if ($editable)
        <form method="POST" action="{{ route('onboarding.save') }}" enctype="multipart/form-data" class="form form--grid" novalidate>
            @csrf

                        <div class="field" style="grid-column: 1 / -1; padding: 14px 16px; border: 1px solid #d1d5db; background: #f8fafc;">
                <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-weight:600;">
                    <input type="checkbox" name="is_existing_member" value="1" {{ old('is_existing_member', $values['is_existing_member'] ?? false) ? 'checked' : '' }} style="width:auto; margin-top:3px;">
                    <span>
                        {{ app()->getLocale() === 'en'
                            ? 'I am an existing TAPBPA member (already registered and paid 280,000 TZS before this system)'
                            : 'Mimi ni mwanachama wa zamani wa TAPBPA (tayari nilishasajiliwa na kulipa TZS 280,000 kabla ya mfumo huu)' }}
                    </span>
                </label>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-top:12px;">
                    <div>
                        <label for="legacy_member_number" style="font-size:12px;">{{ app()->getLocale() === 'en' ? 'Old TAPBPA Number / Receipt Ref (optional)' : 'Namba ya Zamani / Risiti (hiari)' }}</label>
                        <input id="legacy_member_number" name="legacy_member_number" type="text" value="{{ old('legacy_member_number', $values['legacy_member_number'] ?? '') }}" maxlength="80">
                    </div>
                    <div>
                        <label for="legacy_joined_year" style="font-size:12px;">{{ app()->getLocale() === 'en' ? 'Year Joined (optional, e.g. 2024)' : 'Mwaka Uliojiunga (hiari, mf. 2024)' }}</label>
                        <input id="legacy_joined_year" name="legacy_joined_year" type="text" value="{{ old('legacy_joined_year', $values['legacy_joined_year'] ?? '') }}" maxlength="10">
                    </div>
                </div>
            </div>

            <div class="field">
                <label for="brela_number">{{ __('portal.onboarding.brela') }}</label>
                <input id="brela_number" name="brela_number" type="text" value="{{ old('brela_number', $values['brela_number']) }}" maxlength="60"
                       @error('brela_number') aria-invalid="true" @enderror>
                @error('brela_number')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="region">{{ __('portal.onboarding.region') }}</label>
                <input id="region" name="region" type="text" value="{{ old('region', $values['region']) }}" maxlength="80" autocomplete="address-level1"
                       @error('region') aria-invalid="true" @enderror>
                @error('region')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="bmt_number">{{ __('portal.onboarding.bmt') }}</label>
                <input id="bmt_number" name="bmt_number" type="text" value="{{ old('bmt_number', $values['bmt_number']) }}" maxlength="60"
                       @error('bmt_number') aria-invalid="true" @enderror>
                @error('bmt_number')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="address">{{ __('portal.onboarding.address') }}</label>
                <input id="address" name="address" type="text" value="{{ old('address', $values['address']) }}" maxlength="255" autocomplete="street-address"
                       @error('address') aria-invalid="true" @enderror>
                @error('address')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @foreach ($rows as $row)
                <div class="field span-2 doc">
                    <div class="doc-head">
                        <label for="doc-{{ $row['id'] }}">{{ $row['name'] }}</label>
                        <span class="chip {{ $row['file'] ? 'chip--ok' : ($row['required'] ? 'chip--req' : '') }}">{{ $row['file'] ? __('portal.onboarding.uploaded') : ($row['required'] ? __('portal.onboarding.required') : __('portal.onboarding.optional')) }}</span>
                    </div>
                    @if ($row['file'])
                        <p class="doc-file">{{ $row['file'] }} <a href="{{ $row['url'] }}" target="_blank" rel="noopener">{{ __('portal.onboarding.view') }}</a></p>
                    @endif
                    <input id="doc-{{ $row['id'] }}" type="file" name="documents[{{ $row['id'] }}]" accept=".pdf,.jpg,.jpeg,.png,image/*" data-compress>
                    @error('documents.' . $row['id'])
                        <p class="error" role="alert">{{ $message }}</p>
                    @else
                        <p class="hint">{{ __('portal.onboarding.file_hint') }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="btn-row span-2">
                <button type="submit" name="action" value="save" class="btn btn--ghost">{{ __('portal.onboarding.save') }}</button>
                <button type="submit" name="action" value="submit" class="btn">{{ __('portal.onboarding.submit') }}</button>
            </div>
        </form>
    @else
        <dl class="summary">
            <div><dt>{{ __('portal.onboarding.brela') }}</dt><dd>{{ $values['brela_number'] ?: __('portal.onboarding.not_set') }}</dd></div>
            <div><dt>{{ __('portal.onboarding.region') }}</dt><dd>{{ $values['region'] ?: __('portal.onboarding.not_set') }}</dd></div>
            @foreach ($rows as $row)
                <div><dt>{{ $row['name'] }}</dt><dd>{{ $row['file'] ?: __('portal.onboarding.not_set') }}</dd></div>
            @endforeach
        </dl>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="switch">
        @csrf
        <button type="submit" class="link-btn">{{ __('portal.onboarding.signout') }}</button>
    </form>
@endsection

@section('scripts')
    <script>
        // Shrink big phone photos before they are sent, so uploads are quick on slow connections.
        document.querySelectorAll('input[type=file][data-compress]').forEach(function (input) {
            input.addEventListener('change', function () {
                var file = input.files[0];
                if (!file || !/^image\/(jpeg|png)$/.test(file.type) || file.size < 1500000) { return; }

                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    var scale = Math.min(1, 1800 / Math.max(img.width, img.height));
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(function (blob) {
                        URL.revokeObjectURL(url);
                        if (!blob || blob.size >= file.size) { return; }
                        var smaller = new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
                        var transfer = new DataTransfer();
                        transfer.items.add(smaller);
                        input.files = transfer.files;
                    }, 'image/jpeg', 0.82);
                };
                img.onerror = function () { URL.revokeObjectURL(url); };
                img.src = url;
            });
        });
    </script>
@endsection
