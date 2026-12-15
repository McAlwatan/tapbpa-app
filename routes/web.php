<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Support\Home;
use Illuminate\Support\Facades\Route;

// The front door: signed-in people go to their dashboard, everyone else to the login page.
Route::get('/', function () {
    return auth()->check()
        ? redirect(Home::for(auth()->user()))
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');
});

Route::get('/lang/{locale}', LanguageController::class)
    ->whereIn('locale', ['sw', 'en'])
    ->name('lang');

Route::middleware('auth')->group(function () {
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.update');
});

// Promoters and agents finish their application here before they can use their dashboard.
Route::middleware(['auth', EnsurePasswordChanged::class])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'save'])->name('onboarding.save');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
