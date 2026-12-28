<?php

namespace App\Services\Payments\Gateways;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PortalUser;
use App\Models\Setting;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Nagad sandbox (Remote Payment Gateway).
 * Settings:
 *   nagad.merchant_id, nagad.api_key (public key), nagad.private_key (path to PEM),
 *   nagad.ip (client public IP reported in X-KM-IP-V4)
 * Flow: initialize → complete (RSA-encrypted sensitiveData) → redirect → verify.
 */
class NagadGateway implements PaymentGateway
{
    private function base(): string
    {
        return Setting::get('nagad.sandbox', '1') === '1'
            ? 'https://sandbox.mynagad.com:10080/remote-payment-gateway-1.0'
            : 'https://api.mynagad.com/api/dfs';
    }

    public function name(): string
    {
        return 'nagad';
    }

    public function configured(): bool
    {
        return (bool) (Setting::get('nagad.merchant_id') && Setting::get('nagad.api_key')
            && Setting::get('nagad.private_key') && is_file(Setting::get('nagad.private_key')));
    }

    private function headers(): array
    {
        return [
            'X-KM-IP-V4' => Setting::get('nagad.ip', request()?->ip() ?? '127.0.0.1'),
            'X-KM-Client-Id' => Setting::get('nagad.merchant_id'),
            'X-KM-Api-Key' => Setting::get('nagad.api_key'),
        ];
    }

    public function initiate(Invoice $invoice, float $amount, PortalUser $user): array
    {
        $merchant = Setting::get('nagad.merchant_id');

        $init = Http::timeout(15)->withHeaders($this->headers())
            ->post("{$this->base()}/api/dfs/checkout/initialize/{$merchant}/envs");
        $init->throw();
        $orderToken = $init->json('orderAccessToken');
        if (! $orderToken) {
            throw new \RuntimeException('Nagad initialize failed: '.$init->body());
        }

        // sensitiveData = RSA-encrypted {accountNumber, dateTime} signed JSON
        $sensitive = [
            'accountNumber' => '',
            'dateTime' => now()->format('Y-m-d\TH:i:s.000\Z'),
            'challenge' => (string) random_int(100000, 999999),
        ];
        $encrypted = $this->encrypt(json_encode($sensitive));

        $complete = Http::timeout(15)->withHeaders($this->headers())->asJson()
            ->post("{$this->base()}/api/dfs/checkout/complete/{$merchant}/envs", [
                'accountNumber' => '',
                'dateTime' => $sensitive['dateTime'],
                'sensitiveData' => $encrypted,
                'orderAmount' => number_format($amount, 2, '.', ''),
                'challenge' => $sensitive['challenge'],
                'locale' => 'en',
            ]);
        $complete->throw();
        $data = $complete->json();
        $paymentRef = $data['paymentReferenceId'] ?? null;
        $redirectData = $data['sensitiveData'] ?? null;
        if (! $paymentRef || ! $redirectData) {
            throw new \RuntimeException('Nagad complete failed: '.$complete->body());
        }

        $redirect = "{$this->base()}/api/dfs/checkout/payment/{$merchant}/envs"
            .'?data='.urlencode($redirectData)
            .'&signature='.urlencode($this->sign($redirectData));

        return ['redirect' => $redirect, 'txn_id' => $paymentRef, 'order_token' => $orderToken];
    }

    public function handleCallback(Request $request): array
    {
        // Nagad appends payment_ref_id; verification needs the order token stored
        // in payload — the controller resolves the transaction first.
        $paymentRef = $request->query('payment_ref_id') ?? $request->input('payment_ref_id');
        $status = $request->query('status') ?? $request->input('status');

        return [
            'status' => $status === 'Success' ? 'success' : ($status ? 'failed' : 'failed'),
            'txn_id' => $paymentRef,
            'amount' => 0,
            'currency' => 'BDT',
            'raw' => $request->all(),
        ];
    }

    /** Verify a completed order server-side (call from controller with stored token). */
    public function verify(string $orderToken): array
    {
        $merchant = Setting::get('nagad.merchant_id');
        $res = Http::timeout(15)->withHeaders($this->headers())->asJson()
            ->post("{$this->base()}/api/dfs/checkout/verify/payment/{$merchant}/envs", [
                'orderAccessToken' => $orderToken,
            ]);

        return $res->json() ?? [];
    }

    private function encrypt(string $data): string
    {
        // RSA-OAEP with Nagad's public key (distributed by Nagad for the merchant)
        $pub = Setting::get('nagad.public_key_pem') ?? Setting::get('nagad.public_key');
        $key = openssl_pkey_get_public($pub);
        if (! $key) {
            throw new \RuntimeException('Invalid Nagad public key');
        }
        openssl_public_encrypt($data, $out, $key, OPENSSL_PKCS1_OAEP_PADDING);

        return base64_encode($out);
    }

    private function sign(string $data): string
    {
        $key = openssl_pkey_get_private(file_get_contents(Setting::get('nagad.private_key')));
        openssl_sign($data, $sig, $key, OPENSSL_ALGO_SHA256);

        return base64_encode($sig);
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
