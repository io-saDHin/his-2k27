<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PortalUser;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /** Whether real credentials are configured (otherwise simulated). */
    public function configured(): bool;

    /**
     * Start a payment. Returns one of:
     *  ['redirect' => 'https://gateway/checkout/xyz']  — send patient there
     *  ['instant' => ['txn_id' => ..., 'raw' => ...]]  — already settled (simulated)
     */
    public function initiate(Invoice $invoice, float $amount, PortalUser $user): array;

    /**
     * Handle the gateway's return/callback. Returns:
     *  ['status' => 'success|failed|cancelled', 'txn_id' => ..., 'amount' => ..., 'currency' => ..., 'raw' => array]
     */
    public function handleCallback(Request $request): array;

    /** Record a transaction row for audit trail. */
    public function record(Invoice $invoice, ?PortalUser $user, float $amount, string $status, ?string $txnId = null, ?array $payload = null): PaymentTransaction;
}
