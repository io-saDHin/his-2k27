<?php

namespace App\Services\Payments\Gateways;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PortalUser;
use App\Models\Setting;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * bKash tokenized checkout (sandbox).
 * Settings: bkash.username, bkash.password, bkash.app_key, bkash.app_secret
 * Docs: developer.bka.sh — token/grant → payment/create → checkout redirect → execute
 */
class BkashGateway implements PaymentGateway
{
    private function base(): string
    {
        return Setting::get('bkash.sandbox', '1') === '1'
            ? 'https://tokenized.sandbox.bka.sh/v1.9.6/tokenized/checkout'
            : 'https://tokenized.pay.bka.sh/v1.9.6/tokenized/checkout';
    }

    public function name(): string
    {
        return 'bkash';
    }

    public function configured(): bool
    {
        return (bool) (Setting::get('bkash.username') && Setting::get('bkash.password')
            && Setting::get('bkash.app_key') && Setting::get('bkash.app_secret'));
    }

    private function token(): string
    {
        $res = Http::timeout(15)->asJson()->post($this->base().'/token/grant', [
            'app_key' => Setting::get('bkash.app_key'),
            'app_secret' => Setting::get('bkash.app_secret'),
        ]);
        $res->throw();
        $idToken = $res->json('id_token');
        if (! $idToken) {
            throw new \RuntimeException('bKash token grant failed: '.$res->body());
        }

        return $idToken;
    }

    public function initiate(Invoice $invoice, float $amount, PortalUser $user): array
    {
        $idToken = $this->token();
        $invoiceNo = 'HIS-'.$invoice->id.'-'.strtoupper(Str::random(6));

        $res = Http::timeout(15)->withHeaders([
            'Authorization' => $idToken,
            'X-APP-Key' => Setting::get('bkash.app_key'),
        ])->asJson()->post($this->base().'/payment/create', [
            'mode' => '0011', // checkout
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $invoiceNo,
        ]);
        $res->throw();
        $paymentId = $res->json('paymentID');
        if (! $paymentId) {
            throw new \RuntimeException('bKash payment create failed: '.$res->body());
        }

        return ['redirect' => $this->base()."/payment/checkout/{$paymentId}", 'txn_id' => $paymentId, 'invoice_no' => $invoiceNo];
    }

    public function handleCallback(Request $request): array
    {
        $paymentId = $request->query('paymentID') ?? $request->input('paymentID');
        if (! $paymentId) {
            return ['status' => 'failed', 'txn_id' => null, 'amount' => 0, 'currency' => 'BDT', 'raw' => $request->all()];
        }

        $idToken = $this->token();
        $res = Http::timeout(15)->withHeaders([
            'Authorization' => $idToken,
            'X-APP-Key' => Setting::get('bkash.app_key'),
        ])->asJson()->post($this->base()."/payment/execute/{$paymentId}");

        $code = $res->json('code');
        $status = $code === '0000' ? 'success' : 'failed';

        return [
            'status' => $status,
            'txn_id' => $paymentId,
            'amount' => (float) $res->json('amount', 0),
            'currency' => $res->json('currency', 'BDT'),
            'raw' => $res->json() ?? [],
        ];
    }

    public function record(Invoice $invoice, ?PortalUser $user, float $amount, string $status, ?string $txnId = null, ?array $payload = null): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'portal_user_id' => $user?->id,
            'gateway' => $this->name(),
            'txn_id' => $txnId,
            'amount' => $amount,
            'status' => $status,
            'payload' => $payload,
            'paid_at' => $status === 'success' ? now() : null,
        ]);
    }
}
