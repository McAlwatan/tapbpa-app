@extends('layouts.auth')

@section('title', __('portal.password_change.title'))

@section('content')
    <div class="intro">
        <h1>{{ __('portal.password_change.heading') }}</h1>
        <p>{{ __('portal.password_change.intro') }}</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="form" novalidate>
        @csrf

        <div class="field">
            <label for="password">{{ __('portal.password_change.new') }}</label>
            <div class="pw">
                <input id="password" name="password" type="password" autocomplete="new-password" required autofocus
                       placeholder="{{ __('portal.register.password_placeholder') }}"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="pw-toggle" data-toggle="password" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" aria-controls="password">{{ __('portal.show') }}</button>
            </div>
            @error('password')
                <p class="error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">{{ __('portal.password_change.repeat') }}</label>
            <div class="pw">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" data-toggle="password_confirmation" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" aria-controls="password_confirmation">{{ __('portal.show') }}</button>
            </div>
        </div>

        <button type="submit" class="btn">{{ __('portal.password_change.submit') }}</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="switch">
        @csrf
        <button type="submit" class="link-btn">{{ __('portal.password_change.signout') }}</button>
    </form>
@endsection
