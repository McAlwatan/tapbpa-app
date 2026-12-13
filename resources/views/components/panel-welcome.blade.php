@php($user = auth()->user())
@if ($user)
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v=3">
    <section class="tp-welcome">
        <div class="tp-welcome__text">
            <p class="tp-welcome__role">{{ $user->role->label() }}</p>
            <h2>{{ __('portal.welcome.hello', ['name' => $user->name]) }}</h2>
            <p>{{ $user->role->isOffice() ? __('portal.welcome.office_note') : __('portal.welcome.member_note') }}</p>
        </div>
        <div class="tp-welcome__art" aria-hidden="true"><span>TAPBPA</span></div>
    </section>
@endif
