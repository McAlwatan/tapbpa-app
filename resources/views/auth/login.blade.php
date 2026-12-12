@extends('layouts.auth')

@section('title', __('portal.login.title'))

@section('content')
    <div class="intro">
        <h1>{{ __('portal.login.heading') }}</h1>
        <p>{{ __('portal.login.intro') }}</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="form" novalidate>
        @csrf

        <div class="field">
            <label for="phone">{{ __('portal.phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                   placeholder="{{ __('portal.phone_placeholder') }}" value="{{ old('phone') }}" required autofocus
                   @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone')
                <p class="error" id="phone-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">{{ __('portal.password') }}</label>
            <div class="pw">
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="pw-toggle" data-toggle="password" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" aria-controls="password">{{ __('portal.show') }}</button>
            </div>
            @error('password')
                <p class="error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>{{ __('portal.login.remember') }}</span>
        </label>

        <button type="submit" class="btn">{{ __('portal.login.submit') }}</button>
    </form>

    <p class="switch">{{ __('portal.login.no_account') }} <a href="{{ route('register') }}">{{ __('portal.login.register_link') }}</a></p>
    <p class="note">{{ __('portal.login.forgot') }}</p>
@endsection
