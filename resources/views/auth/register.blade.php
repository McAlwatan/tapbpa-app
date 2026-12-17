@extends('layouts.auth')

@section('title', __('portal.register.title'))
@section('card_class', 'card--wide')

@section('content')
    <div class="intro intro--row">
        <img class="intro-logo" src="{{ asset('images/tapbpa-logo.png') }}" alt="" width="52" height="52">
        <div>
            <h1>{{ __('portal.register.heading') }}</h1>
            <p>{{ __('portal.register.intro') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="form form--grid" novalidate>
        @csrf

        <div class="field">
            <label for="name">{{ __('portal.register.name') }}</label>
            <input id="name" name="name" type="text" autocomplete="name"
                   value="{{ old('name') }}" required autofocus
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')
                <p class="error" id="name-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="phone">{{ __('portal.phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                   placeholder="{{ __('portal.phone_placeholder') }}" value="{{ old('phone') }}" required
                   @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone')
                <p class="error" id="phone-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="field span-2">
            <legend>{{ __('portal.register.i_am') }}</legend>
            <div class="choices">
                <label class="choice">
                    <input type="radio" name="type" value="promoter" @checked(old('type', request('type')) === 'promoter') required>
                    <span class="opt"><b>{{ __('portal.register.promoter') }}</b><small>{{ __('portal.register.promoter_hint') }}</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="type" value="agent" @checked(old('type', request('type')) === 'agent')>
                    <span class="opt"><b>{{ __('portal.register.agent') }}</b><small>{{ __('portal.register.agent_hint') }}</small></span>
                </label>
            </div>
            @error('type')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="field">
            <label for="password">{{ __('portal.password') }}</label>
            <div class="pw">
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       placeholder="{{ __('portal.register.password_placeholder') }}"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="pw-toggle" data-toggle="password" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" aria-controls="password">{{ __('portal.show') }}</button>
            </div>
            @error('password')
                <p class="error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">{{ __('portal.register.repeat') }}</label>
            <div class="pw">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" data-toggle="password_confirmation" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" aria-controls="password_confirmation">{{ __('portal.show') }}</button>
            </div>
        </div>

        <button type="submit" class="btn span-2">{{ __('portal.register.submit') }}</button>
    </form>

    <p class="switch">{{ __('portal.register.have_account') }} <a href="{{ route('login') }}">{{ __('portal.register.login_link') }}</a></p>
@endsection
