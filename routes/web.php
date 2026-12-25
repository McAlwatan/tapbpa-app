<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ClickPesaWebhookController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\BoxerTripController;
use App\Http\Controllers\FightPermitController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PromoterFundController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WebsiteController;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Support\Facades\Route;

// Public multi-page TAPBPA website (tapbpa.co.tz & dev.tapbpa.co.tz).
Route::get('/', [WebsiteController::class, 'home'])->name('home');
Route::get('/about', [WebsiteController::class, 'about'])->name('site.about');
Route::get('/members', [WebsiteController::class, 'members'])->name('site.members');
Route::get('/events', [WebsiteController::class, 'events'])->name('site.events');
Route::get('/events/{event:slug}', [WebsiteController::class, 'eventShow'])->name('site.events.show');
Route::get('/news', [WebsiteController::class, 'news'])->name('site.news');
Route::get('/news/{newsPost:slug}', [WebsiteController::class, 'newsShow'])->name('site.news.show');
Route::get('/gallery', [WebsiteController::class, 'gallery'])->name('site.gallery');
Route::get('/contact', [WebsiteController::class, 'contact'])->name('site.contact');
Route::post('/contact', [WebsiteController::class, 'submitContact'])
    ->middleware('throttle:6,1')
    ->name('site.contact.store');

// Convenience alias for staff/CMS admin login.

// Donations, Sponsors & Leadership/Patrons/Advisory Board (M12 & PUB-01..PUB-04).
Route::get('/donate', [SupportController::class, 'donate'])->name('site.donate');
Route::post('/donate', [SupportController::class, 'storeDonation'])->middleware('throttle:6,1')->name('site.donate.store');
Route::get('/donate/track/{token}', [SupportController::class, 'trackDonation'])->name('site.donate.track');
Route::post('/donate/track/{token}/slip', [SupportController::class, 'submitDonationSlip'])->middleware('throttle:6,1')->name('site.donate.slip');

Route::get('/sponsors', [SupportController::class, 'sponsors'])->name('site.sponsors');
Route::post('/sponsors', [SupportController::class, 'storeSponsor'])->middleware('throttle:6,1')->name('site.sponsors.store');
Route::get('/sponsors/track/{token}', [SupportController::class, 'trackSponsor'])->name('site.sponsors.track');
Route::post('/sponsors/track/{token}/slip', [SupportController::class, 'submitSponsorSlip'])->middleware('throttle:6,1')->name('site.sponsors.slip');

Route::get('/leadership', [SupportController::class, 'leadership'])->name('site.leadership');

Route::redirect('/admin', '/office')->name('site.admin');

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
Route::get('/verify', [InvoiceController::class, 'verifyLookup'])->name('invoices.verify.lookup');
Route::get('/verify/{token}', [InvoiceController::class, 'verify'])->name('invoices.verify');
Route::get('/permits/verify/{permitNumber}', [FightPermitController::class, 'verify'])->name('fights.permit.verify');
Route::post('/webhooks/clickpesa', ClickPesaWebhookController::class)->name('webhooks.clickpesa');

// Member & finance invoice screens (Pay, ClickPesa USSD push, manual slip fallback, printable receipt).
Route::middleware(['auth', EnsurePasswordChanged::class])->group(function () {
    Route::post('/member/promoter-fund/pay', [PromoterFundController::class, 'startPayment'])->name('promoter-fund.pay');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/ussd', [InvoiceController::class, 'pushUssd'])->name('invoices.ussd');
    Route::post('/invoices/{invoice}/sandbox-pay', [InvoiceController::class, 'simulateSandboxPay'])->name('invoices.sandbox_pay');
    Route::post('/invoices/{invoice}/manual', [InvoiceController::class, 'submitManualSlip'])->name('invoices.manual');
    Route::get('/invoices/{invoice}/receipt', [InvoiceController::class, 'receipt'])->name('invoices.receipt');
    Route::get('/payments/{payment}/slip', [InvoiceController::class, 'slip'])->name('payments.slip');
    Route::get('/fights/{fightNight}/permit', [FightPermitController::class, 'show'])->name('fights.permit');
    Route::get('/trips/{boxerTrip}/confirmation', [BoxerTripController::class, 'confirmation'])->name('trips.confirmation');
    Route::get('/office/reports/payments.csv', [ReportExportController::class, 'paymentsCsv'])->name('reports.payments.csv');
    Route::get('/office/reports/pass-on.csv', [ReportExportController::class, 'passOnCsv'])->name('reports.pass_on.csv');
});
