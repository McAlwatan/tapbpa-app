<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ClickPesaWebhookController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OnboardingController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Models\FeeType;
use App\Models\Setting;
use App\Support\Home;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Public landing page at / with portal overview, fees, and sign-in/register links.
Route::get('/', function () {
    $fees = Schema::hasTable('fee_types')
        ? FeeType::where('is_active', true)->whereNotNull('amount')->orderBy('id')->get()
        : collect();

    $bankName = null;
    $bankAccountName = null;
    if (Schema::hasTable('settings')) {
        $bankName = Setting::where('key', 'bank_name')->value('value');
        $bankAccountName = Setting::where('key', 'bank_account_name')->value('value');
    }

    return view('landing', [
        'fees' => $fees,
        'registrationFee' => $fees->firstWhere('code', 'registration')?->amount,
        'bankName' => $bankName,
        'bankAccountName' => $bankAccountName,
        'dashboardUrl' => auth()->check() ? Home::for(auth()->user()) : null,
    ]);
})->name('home');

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


// Public receipt verification & ClickPesa payment webhook.
Route::get('/verify/{token}', [InvoiceController::class, 'verify'])->name('invoices.verify');
Route::post('/webhooks/clickpesa', ClickPesaWebhookController::class)->name('webhooks.clickpesa');

// Member & finance invoice screens (Pay, ClickPesa USSD push, manual slip fallback, printable receipt).
Route::middleware(['auth', EnsurePasswordChanged::class])->group(function () {
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/ussd', [InvoiceController::class, 'pushUssd'])->name('invoices.ussd');
    Route::post('/invoices/{invoice}/sandbox-pay', [InvoiceController::class, 'simulateSandboxPay'])->name('invoices.sandbox_pay');
    Route::post('/invoices/{invoice}/manual', [InvoiceController::class, 'submitManualSlip'])->name('invoices.manual');
    Route::get('/invoices/{invoice}/receipt', [InvoiceController::class, 'receipt'])->name('invoices.receipt');
    Route::get('/payments/{payment}/slip', [InvoiceController::class, 'slip'])->name('payments.slip');
});
