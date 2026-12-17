<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * ClickPesa Collection Gateway adapter (USSD Push + Order BillPay Control Numbers + Webhook verification).
 * Runs in "sandbox" mode on dev/staging until live CLICKPESA_CLIENT_ID & CLICKPESA_API_KEY are set in .env.
 */
class ClickPesaService
{
    public function isSandbox(): bool
    {
        return config('services.clickpesa.mode', 'sandbox') !== 'live'
            || blank(config('services.clickpesa.client_id'))
            || blank(config('services.clickpesa.api_key'));
    }

    /** Generate or reuse a ClickPesa Order BillPay Control Number for this invoice. */
    public function ensureControlNumber(Invoice $invoice): string
    {
        if (filled($invoice->control_number)) {
            return $invoice->control_number;
        }

        if ($this->isSandbox()) {
            // Deterministic 12-digit sandbox control number (991 + year + padded id)
            $cn = sprintf('991%s%07d', now()->format('y'), $invoice->id);
            $invoice->forceFill(['control_number' => $cn])->save();

            return $cn;
        }

        $token = $this->generateToken();
        $res = Http::withToken($token)
            ->timeout(15)
            ->post($this->baseUrl() . '/third-party/v1/billpay/create-order-control-number', [
                'billDescription' => $invoice->feeType->name() . ' (' . $invoice->reference . ')',
                'billPaymentMode' => 'EXACT',
                'billAmount' => $invoice->amount,
                'billReference' => $invoice->reference,
            ]);

        if (! $res->successful() || blank($res->json('billPayNumber'))) {
            throw new RuntimeException('ClickPesa BillPay error: ' . $res->body());
        }

        $cn = (string) $res->json('billPayNumber');
        $invoice->forceFill(['control_number' => $cn])->save();

        return $cn;
    }

    /** Initiate a Mobile Money USSD Push (M-Pesa / Mixx / Airtel / HaloPesa) directly to the payer's phone. */
    public function initiateUssdPush(Invoice $invoice, string $normalizedPhone): array
    {
        $msisdn = ltrim($normalizedPhone, '+');

        if ($this->isSandbox()) {
            return [
                'mode' => 'sandbox',
                'id' => 'SBX-' . strtoupper(substr(md5($invoice->reference . microtime()), 0, 10)),
                'status' => 'PROCESSING',
                'orderReference' => $invoice->reference,
                'phone' => $msisdn,
            ];
        }

        $token = $this->generateToken();
        $res = Http::withToken($token)
            ->timeout(15)
            ->post($this->baseUrl() . '/third-party/v1/payments/initiate-ussd-push-request', [
                'amount' => (string) $invoice->amount,
                'currency' => $invoice->currency,
                'orderReference' => $invoice->reference,
                'phoneNumber' => $msisdn,
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('ClickPesa USSD Push error: ' . $res->body());
        }

        return $res->json();
    }

    /** Verify ClickPesa webhook HMAC-SHA256 signature when webhook_secret is configured. */
    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        $secret = (string) config('services.clickpesa.webhook_secret', '');

        if ($secret === '') {
            // In sandbox/dev without a configured secret, only allow if sandbox mode is active.
            return $this->isSandbox();
        }

        if (blank($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, trim($signature));
    }

    /** Server-to-server verification of an orderReference so forged webhooks cannot mark an invoice paid. */
    public function verifyOrderStatus(string $orderReference, array $webhookData = []): array
    {
        if ($this->isSandbox()) {
            return [
                'verified' => strtoupper((string) ($webhookData['status'] ?? '')) === 'SUCCESS',
                'amount' => (int) ($webhookData['collectedAmount'] ?? 0),
                'paymentReference' => (string) ($webhookData['paymentReference'] ?? ''),
                'channel' => (string) ($webhookData['channel'] ?? 'CLICKPESA SANDBOX'),
            ];
        }

        $token = $this->generateToken();
        $res = Http::withToken($token)
            ->timeout(15)
            ->get($this->baseUrl() . '/third-party/v1/payments/' . urlencode($orderReference));

        if (! $res->successful()) {
            return ['verified' => false, 'amount' => 0, 'paymentReference' => '', 'channel' => ''];
        }

        $items = $res->json();
        $tx = is_array($items) && isset($items[0]) ? $items[0] : (is_array($items) ? $items : []);

        return [
            'verified' => strtoupper((string) ($tx['status'] ?? '')) === 'SUCCESS',
            'amount' => (int) ($tx['collectedAmount'] ?? 0),
            'paymentReference' => (string) ($tx['paymentReference'] ?? ''),
            'channel' => (string) ($tx['channel'] ?? 'CLICKPESA'),
        ];
    }

    private function generateToken(): string
    {
        $res = Http::withHeaders([
            'client-id' => config('services.clickpesa.client_id'),
            'api-key' => config('services.clickpesa.api_key'),
        ])->timeout(15)->post($this->baseUrl() . '/third-party/v1/generate-token');

        if (! $res->successful() || blank($res->json('token'))) {
            throw new RuntimeException('ClickPesa auth error: ' . $res->body());
        }

        return ltrim(str_replace('Bearer ', '', (string) $res->json('token')));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.clickpesa.base_url', 'https://api.clickpesa.com'), '/');
    }
}
