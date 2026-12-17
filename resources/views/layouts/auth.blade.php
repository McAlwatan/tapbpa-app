<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f6ccc">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme') || 'light';
                var dark = saved === 'dark' || (saved === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) { document.documentElement.classList.add('dark'); }
            } catch (e) {}
        })();
    </script>
    <title>@yield('title') | TAPBPA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tapbpa-logo.png') }}">
    <link rel="preload" href="{{ asset('fonts/barlow-condensed-800.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v=9">
</head>
<body>
<main class="stage">
    <div class="lang-corner">
        @include('components.lang-switch')
    </div>

    <div class="card @yield('card_class')">
        <section class="form-side">
            <header class="brand">
                <img src="{{ asset('images/tapbpa-logo.png') }}" alt="TAPBPA" width="56" height="56">
                <span>{{ __('portal.system') }}</span>
            </header>

            @yield('content')
        </section>

        <aside class="art" aria-hidden="true">
            <div>
                <p class="assoc">{{ __('portal.assoc') }}</p>
                <p class="tagline">{{ __('portal.tagline') }}</p>
            </div>

            <svg class="wordmark" viewBox="0 -12 520 204" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <g transform="translate(40 -40)"><text class="echo" x="0" y="170" textLength="480" lengthAdjust="spacingAndGlyphs" style="opacity:.16">TAPBPA</text></g>
                <g transform="translate(28 -28)"><text class="echo" x="0" y="170" textLength="480" lengthAdjust="spacingAndGlyphs" style="opacity:.3">TAPBPA</text></g>
                <g transform="translate(14 -14)"><text class="echo" x="0" y="170" textLength="480" lengthAdjust="spacingAndGlyphs" style="opacity:.55">TAPBPA</text></g>
                <text class="front" x="0" y="170" textLength="480" lengthAdjust="spacingAndGlyphs">TAPBPA</text>
            </svg>
        </aside>
    </div>

    <p class="foot">{{ __('portal.footer') }}</p>
</main>

<script>
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.toggle);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? btn.dataset.hide : btn.dataset.show;
        });
    });

    document.querySelectorAll('form').forEach(function (form) {
        var clickedBtn = null;
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (btn) {
            btn.addEventListener('click', function () { clickedBtn = btn; });
        });
        form.addEventListener('submit', function () {
            var btn = clickedBtn || form.querySelector('button[type="submit"], .btn');
            if (btn && !btn.classList.contains('is-loading')) {
                btn.classList.add('is-loading');
                btn.setAttribute('aria-busy', 'true');
            }
        });
    });
</script>
@yield('scripts')
</body>
</html>
