<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Models\PaymentSubmission;
use App\Models\Setting;
use App\Services\Payments\ClickPesaService;
use App\Support\Audit;
use App\Support\Home;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function show(Request $request, Invoice $invoice, ClickPesaService $clickpesa): View
    {
        $this->authorizeInvoice($request, $invoice);
        $invoice->load(['user', 'feeType', 'payments']);

        if ($invoice->status->isPayable()) {
            try {
                $clickpesa->ensureControlNumber($invoice);
            } catch (\Throwable) {
                // Keep page usable with manual bank fallback if provider is unreachable.
            }
        }

        return view('invoices.show', [
            'invoice' => $invoice,
            'isSandbox' => $clickpesa->isSandbox(),
            'bankName' => Setting::where('key', 'bank_name')->value('value') ?: 'CRDB Bank',
            'bankAccountName' => Setting::where('key', 'bank_account_name')->value('value') ?: 'TAPBPA',
            'bankAccountNumber' => Setting::where('key', 'bank_account_number')->value('value'),
            'dashboardUrl' => Home::for($request->user()),
        ]);
    }

    public function pushUssd(Request $request, Invoice $invoice, ClickPesaService $clickpesa): RedirectResponse
    {
        $this->authorizeOwner($request, $invoice);
        abort_unless($invoice->status->isPayable(), 422);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $phone = Phone::normalize($data['phone']);
        if (! Phone::isValid($phone)) {
            return back()->withErrors(['phone' => __('portal.register.phone_invalid')])->withInput();
        }

        try {
            $resp = $clickpesa->initiateUssdPush($invoice, $phone);
        } catch (\Throwable $e) {
            return back()->withErrors(['ussd' => __('portal.invoices.ussd_failed')])->withInput();
        }

        Audit::record('ussd_push_sent', $invoice->reference . ' -> ' . $phone, $invoice, [
            'reference' => $invoice->reference,
            'phone' => $phone,
            'mode' => $resp['mode'] ?? 'live',
        ], $request->user());

        return back()->with('ussd_sent', __('portal.invoices.ussd_sent', ['phone' => $phone]));
    }

    /** Sandbox-only instant confirmation button for staging/demo (strictly blocked in live mode). */
    public function simulateSandboxPay(Request $request, Invoice $invoice, ClickPesaService $clickpesa): RedirectResponse
    {
        abort_unless($clickpesa->isSandbox(), 403);
        $this->authorizeOwner($request, $invoice);

        if ($invoice->status === InvoiceStatus::Paid) {
            return redirect()->route('invoices.receipt', $invoice);
        }

        $payment = PaymentSubmission::create([
            'invoice_id' => $invoice->id,
            'user_id' => $invoice->user_id,
            'channel' => 'clickpesa_ussd',
            'provider_reference' => 'SBX-' . strtoupper(Str::random(10)),
            'payer_phone' => $invoice->user->phone,
            'amount' => $invoice->amount,
            'paid_date' => now()->toDateString(),
            'status' => 'pending',
            'raw_payload' => ['mode' => 'sandbox', 'simulated' => true],
        ]);

        $invoice->markPaid($payment, null);

        return redirect()->route('invoices.receipt', $invoice)
            ->with('paid_now', __('portal.invoices.paid_instant'));
    }

    /** Manual CRDB bank slip submission fallback (with duplicate transaction ID & SHA-256 slip hash blocking). */
    public function submitManualSlip(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorizeOwner($request, $invoice);
        abort_unless($invoice->status->isPayable(), 422);

        $data = $request->validate([
            'provider_reference' => ['required', 'string', 'min:4', 'max:80'],
            'paid_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1'],
            'slip' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $ref = strtoupper(preg_replace('/\s+/', '', trim($data['provider_reference'])));
        if (PaymentSubmission::where('provider_reference', $ref)->exists()) {
            return back()->withErrors(['provider_reference' => __('portal.invoices.duplicate_ref')])->withInput();
        }

        $file = $request->file('slip');
        $hash = hash_file('sha256', $file->getRealPath());
        if (PaymentSubmission::where('slip_hash', $hash)->exists()) {
            return back()->withErrors(['slip' => __('portal.invoices.duplicate_slip')])->withInput();
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs('payment-slips/' . $invoice->user_id, $invoice->reference . '-' . Str::random(8) . '.' . $ext, 'local');

        $submission = PaymentSubmission::create([
            'invoice_id' => $invoice->id,
            'user_id' => $invoice->user_id,
            'channel' => 'manual_bank',
            'provider_reference' => $ref,
            'payer_phone' => $invoice->user->phone,
            'amount' => (int) $data['amount'],
            'paid_date' => $data['paid_date'],
            'slip_path' => $path,
            'slip_hash' => $hash,
            'status' => 'pending',
        ]);

        $invoice->forceFill(['status' => InvoiceStatus::PendingConfirmation])->save();

        if ($invoice->feeType?->code === 'registration') {
            $profile = MemberProfile::forUser($invoice->user);
            if ($profile->status === MemberStatus::Approved) {
                $profile->forceFill(['status' => MemberStatus::PaymentPending])->save();
            }
        }

        Audit::record('payment_submitted', $invoice->reference . ' · ' . $ref, $submission, [
            'invoice_reference' => $invoice->reference,
            'provider_reference' => $ref,
            'amount' => (int) $data['amount'],
        ], $request->user());

        return redirect()->route('invoices.show', $invoice)
            ->with('slip_saved', __('portal.invoices.slip_saved'));
    }

    public function slip(Request $request, PaymentSubmission $payment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($payment->user_id === $user->id || $user->role->canViewPayments(), 403);
        abort_unless($payment->slip_path && Storage::disk('local')->exists($payment->slip_path), 404);

        return Storage::disk('local')->response($payment->slip_path);
    }

    public function receipt(Request $request, Invoice $invoice): View
    {
        $this->authorizeInvoice($request, $invoice);
        abort_unless($invoice->status === InvoiceStatus::Paid && $invoice->receipt_number, 404);

        $invoice->load(['user', 'feeType', 'payments']);

        return view('invoices.receipt', [
            'invoice' => $invoice,
            'payment' => $invoice->payments->firstWhere('status', 'confirmed'),
            'verifyUrl' => route('invoices.verify', $invoice->verify_token),
            'dashboardUrl' => Home::for($request->user()),
        ]);
    }

    /** Public receipt verification page (exposes only validity, receipt #, name, purpose, and date). */

    /** Public /verify lookup page so visiting /verify without a token lets anyone enter RCP-..., PRM-..., or a token. */
    public function verifyLookup(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code !== '') {
            if (str_starts_with(strtoupper($code), 'PRM-')) {
                return redirect()->route('fights.permit.verify', strtoupper($code));
            }

            $invoice = Invoice::where('verify_token', $code)
                ->orWhere('receipt_number', strtoupper($code))
                ->orWhere('reference', strtoupper($code))
                ->first();

            if ($invoice) {
                return redirect()->route('invoices.verify', $invoice->verify_token);
            }
        }

        return view('website.verify-lookup', [
            'code' => $code,
            'dashboardUrl' => auth()->check() ? \App\Support\Home::for(auth()->user()) : null,
        ]);
    }

    public function verify(string $token): View
    {
        $invoice = Invoice::with(['user', 'feeType'])
            ->where('verify_token', $token)
            ->where('status', InvoiceStatus::Paid->value)
            ->first();

        return view('invoices.verify', ['invoice' => $invoice]);
    }

    private function authorizeInvoice(Request $request, Invoice $invoice): void
    {
        $user = $request->user();
        abort_unless($invoice->user_id === $user->id || $user->role->canViewPayments(), 403);
    }

    private function authorizeOwner(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);
    }
}
