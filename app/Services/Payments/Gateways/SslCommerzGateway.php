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
 * SSLCommerz (sandbox) — simplest hosted-checkout flow.
 * Settings: sslcommerz.store_id, sslcommerz.store_password, sslcommerz.sandbox=1
 */
class SslCommerzGateway implements PaymentGateway
{
    private function api(): string
    {
        return Setting::get('sslcommerz.sandbox', '1') === '1'
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    public function name(): string
    {
        return 'sslcommerz';
    }

    public function configured(): bool
    {
        return (bool) (Setting::get('sslcommerz.store_id') && Setting::get('sslcommerz.store_password'));
    }

    public function initiate(Invoice $invoice, float $amount, PortalUser $user): array
    {
        $base = url('/');
        $tranId = 'HIS'.$invoice->id.strtoupper(Str::random(6));

        $res = Http::timeout(20)->asForm()->post($this->api().'/gwprocess/v4/api.php', [
            'store_id' => Setting::get('sslcommerz.store_id'),
            'store_passwd' => Setting::get('sslcommerz.store_password'),
            'total_amount' => number_format($amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $tranId,
            'success_url' => $base.'portal/pay/callback/sslcommerz/success',
            'fail_url' => $base.'portal/pay/callback/sslcommerz/fail',
            'cancel_url' => $base.'portal/pay/callback/sslcommerz/cancel',
            'cus_name' => $user->name,
            'cus_email' => $user->email ?? 'portal@hospital.local',
            'cus_phone' => $user->phone ?? '01700000000',
            'product_name' => "Invoice {$invoice->invoice_no}",
            'product_category' => 'hospital',
        ]);

        $data = $res->json();
        if (($data['status'] ?? '') !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            throw new \RuntimeException('SSLCommerz initiate failed: '.$res->body());
        }

        return ['redirect' => $data['GatewayPageURL'], 'txn_id' => $tranId];
    }

    public function handleCallback(Request $request): array
    {
        $valId = $request->query('val_id');
        $tranId = $request->query('tran_id');

        if (! $valId) {
            return ['status' => 'failed', 'txn_id' => $tranId, 'amount' => 0, 'currency' => 'BDT', 'raw' => $request->all()];
        }

        $res = Http::timeout(15)->get($this->api().'/validator/api/validate_server_side.php', [
            'val_id' => $valId,
            'store_id' => Setting::get('sslcommerz.store_id'),
            'store_passwd' => Setting::get('sslcommerz.store_password'),
            'format' => 'json',
            'v' => 1,
        ]);
        $data = $res->json();

        $valid = in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($data['tran_id'] ?? null) === $tranId;

        return [
            'status' => $valid ? 'success' : 'failed',
            'txn_id' => $tranId,
            'amount' => (float) ($data['amount'] ?? 0),
            'currency' => $data['currency'] ?? 'BDT',
            'raw' => $data,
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
