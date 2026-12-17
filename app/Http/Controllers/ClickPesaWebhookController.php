<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Services\Payments\ClickPesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives ClickPesa PAYMENT RECEIVED webhooks, verifies signature + server status,
 * and marks the matching invoice Paid idempotently (activating the member immediately).
 */
class ClickPesaWebhookController extends Controller
{
    public function __invoke(Request $request, ClickPesaService $clickpesa): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-ClickPesa-Signature') ?? $request->header('X-Webhook-Signature');

        if (! $clickpesa->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = strtoupper((string) $request->input('event', ''));
        $data = (array) $request->input('data', []);

        if ($event !== 'PAYMENT RECEIVED') {
            return response()->json(['status' => 'ignored']);
        }

        $orderRef = trim((string) ($data['orderReference'] ?? ''));
        if ($orderRef === '') {
            return response()->json(['error' => 'Missing orderReference'], 422);
        }

        $invoice = Invoice::where('reference', $orderRef)->first();
        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        // Server-to-server double verification so forged payloads cannot mark invoices paid.
        $check = $clickpesa->verifyOrderStatus($orderRef, $data);
        if (! $check['verified'] || $check['amount'] < $invoice->amount) {
            return response()->json(['error' => 'Payment not verified or underpaid'], 422);
        }

        if ($invoice->status === InvoiceStatus::Paid) {
            return response()->json(['status' => 'already_paid', 'receipt' => $invoice->receipt_number]);
        }

        $providerRef = trim((string) ($check['paymentReference'] ?: ($data['paymentReference'] ?? $data['id'] ?? '')));
        if ($providerRef !== '' && PaymentSubmission::where('provider_reference', $providerRef)->exists()) {
            return response()->json(['status' => 'duplicate_reference']);
        }

        $channelRaw = strtoupper((string) ($check['channel'] ?: ($data['channel'] ?? '')));
        $channel = str_contains($channelRaw, 'BILLPAY') || str_contains($channelRaw, 'CRDB')
            ? 'clickpesa_billpay'
            : 'clickpesa_ussd';

        $payment = PaymentSubmission::create([
            'invoice_id' => $invoice->id,
            'user_id' => $invoice->user_id,
            'channel' => $channel,
            'provider_reference' => $providerRef ?: ('CP-' . $invoice->reference . '-' . time()),
            'payer_phone' => (string) ($data['paymentPhoneNumber'] ?? $invoice->user->phone),
            'amount' => $check['amount'],
            'paid_date' => now()->toDateString(),
            'status' => 'pending',
            'raw_payload' => $data,
        ]);

        $paid = $invoice->markPaid($payment, null);

        return response()->json([
            'status' => 'paid',
            'reference' => $paid->reference,
            'receipt' => $paid->receipt_number,
        ]);
    }
}
