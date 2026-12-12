<link rel="stylesheet" href="{{ asset('css/lang-switch.css') }}?v=1">
<nav class="tp-lang" aria-label="{{ __('portal.lang_label') }}">
    <a href="{{ url('/lang/sw') }}" lang="sw" hreflang="sw" aria-current="{{ app()->getLocale() === 'sw' ? 'true' : 'false' }}">SW</a>
    <a href="{{ url('/lang/en') }}" lang="en" hreflang="en" aria-current="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">EN</a>
</nav>
