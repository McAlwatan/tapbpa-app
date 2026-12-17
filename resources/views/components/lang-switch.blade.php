<link rel="stylesheet" href="{{ asset('css/lang-switch.css') }}?v=5">
<div class="tp-controls">
    <nav class="tp-lang" aria-label="{{ __('portal.lang_label') }}">
        <a href="{{ url('/lang/sw') }}" lang="sw" hreflang="sw" aria-current="{{ app()->getLocale() === 'sw' ? 'true' : 'false' }}">SW</a>
        <a href="{{ url('/lang/en') }}" lang="en" hreflang="en" aria-current="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">EN</a>
    </nav>
    <button type="button" class="tp-theme" data-theme-toggle aria-label="{{ __('portal.theme.toggle') }}" title="{{ __('portal.theme.toggle') }}">
        <svg class="sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    </button>
</div>
<script>
    (function () {
        if (window.__tpThemeBound) { return; }
        window.__tpThemeBound = true;

        function apply(theme) {
            try { localStorage.setItem('theme', theme); } catch (e) {}
            document.documentElement.classList.toggle('dark', theme === 'dark');
        }

        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-theme-toggle]');
            if (!button) { return; }
            var next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            apply(next);
            // Filament listens for this event, so its own menu stays in step.
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: next }));
        });
    })();
</script>
