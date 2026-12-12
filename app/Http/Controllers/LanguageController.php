<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LanguageController extends Controller
{
    /** Remember the chosen language for a year, then return to the page the person was on. */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['sw', 'en'], true), 404);

        Cookie::queue('lang', $locale, 60 * 24 * 365);

        return redirect()->back(302, [], '/');
    }
}
