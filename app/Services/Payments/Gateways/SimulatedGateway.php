<?php

namespace App\Services\Payments\Gateways;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PortalUser;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Fallback gateway — instantly "approves" the payment (demo/dev mode). */
class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function configured(): bool
    {
        return true;
    }

    public function initiate(Invoice $invoice, float $amount, PortalUser $user): array
    {
        $txnId = 'SIM-'.strtoupper(Str::random(10));

        return ['instant' => ['txn_id' => $txnId, 'raw' => ['mode' => 'simulated']]];
    }

    public function handleCallback(Request $request): array
    {
        return ['status' => 'failed', 'txn_id' => null, 'amount' => 0, 'currency' => 'BDT', 'raw' => []];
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
