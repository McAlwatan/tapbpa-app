<?php

namespace App\Providers;

use App\Support\Audit;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const LOCALES = ['sw', 'en'];
    private const DEFAULT_LOCALE = 'sw';

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->applyLocale();

        // SW / EN switch in the top bar of both dashboards.
        FilamentView::registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn (): string => view('components.lang-switch')->render(),
        );

        // Dashboard look: TAPBPA fonts, and light mode for people who have not chosen one yet.
        $hook = fn (string $name): ?string => defined(PanelsRenderHook::class . '::' . $name)
            ? constant(PanelsRenderHook::class . '::' . $name)
            : null;

        if ($headEnd = $hook('HEAD_END')) {
            FilamentView::registerRenderHook(
                $headEnd,
                fn (): string => '<link rel="stylesheet" href="' . asset('css/panel.css') . '?v=3">',
            );
        }

        // Welcome banner at the top of each dashboard (replaces Filament's demo cards).
        $top = $hook('CONTENT_START') ?? $hook('PAGE_START');
        if ($top) {
            FilamentView::registerRenderHook(
                $top,
                fn (): string => request()->routeIs('filament.*.pages.dashboard')
                    ? view('components.panel-welcome')->render()
                    : '',
            );
        }

        if ($headStart = $hook('HEAD_START')) {
            FilamentView::registerRenderHook(
                $headStart,
                fn (): string => '<script>try{if(!localStorage.getItem("theme")){localStorage.setItem("theme","light")}}catch(e){}</script>',
            );
        }

        Event::listen(Login::class, function (Login $event) {
            Audit::record('login', 'Signed in', null, [], $event->user);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                Audit::record('logout', 'Signed out', null, [], $event->user);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            // Only the phone number is stored, never the password.
            Audit::record('login_failed', 'Failed sign-in attempt', null, [
                'phone' => $event->credentials['phone'] ?? null,
            ], $event->user);
        });
    }

    /**
     * Pick the language for this request: ?lang=en wins, then the saved "lang" cookie,
     * otherwise Swahili. Done here so sign-in pages and both dashboards always agree.
     */
    private function applyLocale(): void
    {
        // Skip for artisan commands (there is no browser), but not for tests.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            return;
        }

        // The language cookie is a harmless preference, so it is stored in plain text.
        EncryptCookies::except(['lang']);

        $request = request();
        $asked = $request->query('lang');

        if (is_string($asked) && in_array($asked, self::LOCALES, true)) {
            $locale = $asked;
            Cookie::queue('lang', $locale, 60 * 24 * 365);
        } else {
            $saved = $request->cookie('lang');
            $locale = is_string($saved) && in_array($saved, self::LOCALES, true)
                ? $saved
                : self::DEFAULT_LOCALE;
        }

        $this->app->setLocale($locale);
    }
}
