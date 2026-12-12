<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Home;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ], [
            'phone.required' => __('portal.login.phone_required'),
            'password.required' => __('portal.login.password_required'),
        ]);

        $phone = Phone::normalize($data['phone']);
        $key = 'login:' . sha1($phone . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'phone' => __('portal.login.throttle', ['seconds' => $seconds]),
            ]);
        }

        $signedIn = Auth::attempt(
            ['phone' => $phone, 'password' => $data['password'], 'is_active' => true],
            $request->boolean('remember'),
        );

        if (! $signedIn) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'phone' => __('portal.login.failed'),
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect(Home::for($request->user()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
