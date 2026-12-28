<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Refund;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use Illuminate\Support\Facades\DB;

/**
 * Auto-posts billing events into the voucher ledger:
 *  - invoice payment  → Receipt voucher  (Dr cash/bank head, Cr income head by service type)
 *  - processed refund → Payment voucher  (Dr "Refunds" expense, Cr cash/bank head)
 * Idempotent via voucher.reference = "PAY-{id}" / "RF-{id}".
 */
class AccountingService
{
    /** Payment method → asset account head name. */
    private const METHOD_HEADS = [
        'cash' => 'Taka Cash',
        'card' => 'Card Account',
        'bkash' => 'bKash Account',
        'nagad' => 'Nagad Account',
        'bank' => 'Bank Account',
    ];

    /** Invoice service_type → income account head name. */
    private const INCOME_HEADS = [
        'opd' => 'OPD Income',
        'ipd' => 'IPD Income',
        'lab' => 'Pathology Income',
        'pharmacy' => 'Pharmacy Income',
        'consultation' => 'Consultation Income',
        'surgery' => 'OT / Surgery Income',
        'ambulance' => 'Ambulance Income',
        'canteen' => 'Canteen Income',
        'general' => 'General Income',
    ];

    public static function head(string $name, string $type, string $group = ''): AccountHead
    {
        return AccountHead::firstOrCreate(
            ['name' => $name],
            ['type' => $type, 'group' => $group]
        );
    }

    /** Post a receipt voucher for an invoice payment. Returns voucher or null if already posted. */
    public static function postReceipt(InvoicePayment $payment): ?Voucher
    {
        $ref = 'PAY-'.$payment->id;
        if (Voucher::where('reference', $ref)->exists()) {
            return null;
        }

        $invoice = Invoice::with('patient')->find($payment->invoice_id);
        if (! $invoice) {
            return null;
        }

        $debitHead = self::head(self::METHOD_HEADS[$payment->method] ?? 'Taka Cash', 'asset', 'Cash & Bank');
        $creditHead = self::head(self::INCOME_HEADS[$invoice->service_type] ?? 'General Income', 'income', 'Revenue');

        return DB::transaction(function () use ($payment, $invoice, $debitHead, $creditHead, $ref) {
            $voucher = Voucher::create([
                'voucher_no' => self::nextVoucherNo(),
                'type' => 'receipt',
                'patient_id' => $invoice->patient_id,
                'date' => $payment->date ?? now()->toDateString(),
                'reference' => $ref,
                'narration' => "Payment for invoice {$invoice->invoice_no} via ".ucfirst($payment->method)
                    .($payment->reference ? " ({$payment->reference})" : ''),
                'status' => 'posted',
            ]);

            VoucherEntry::create(['voucher_id' => $voucher->id, 'account_head_id' => $debitHead->id,
                'debit' => $payment->amount, 'credit' => 0, 'narration' => 'Receipt '.$payment->method]);
            VoucherEntry::create(['voucher_id' => $voucher->id, 'account_head_id' => $creditHead->id,
                'debit' => 0, 'credit' => $payment->amount, 'narration' => $invoice->invoice_no]);

            return $voucher;
        });
    }

    /** Post a payment voucher for a processed refund. */
    public static function postRefund(Refund $refund): ?Voucher
    {
        if ($refund->status !== 'processed') {
            return null;
        }
        $ref = 'RF-'.$refund->id;
        if (Voucher::where('reference', $ref)->exists()) {
            return null;
        }

        $invoice = Invoice::find($refund->invoice_id);
        $debitHead = self::head('Refunds', 'expense', 'Revenue Adjustments');
        $creditHead = self::head(self::METHOD_HEADS[$refund->method] ?? 'Taka Cash', 'asset', 'Cash & Bank');

        return DB::transaction(function () use ($refund, $invoice, $debitHead, $creditHead, $ref) {
            $voucher = Voucher::create([
                'voucher_no' => self::nextVoucherNo(),
                'type' => 'payment',
                'patient_id' => $refund->patient_id,
                'date' => $refund->processed_at?->toDateString() ?? now()->toDateString(),
                'reference' => $ref,
                'narration' => "Refund {$refund->refund_no} against ".($invoice->invoice_no ?? 'invoice')
                    ." — {$refund->reason}",
                'status' => 'posted',
            ]);

            VoucherEntry::create(['voucher_id' => $voucher->id, 'account_head_id' => $debitHead->id,
                'debit' => $refund->amount, 'credit' => 0, 'narration' => 'Refund payout']);
            VoucherEntry::create(['voucher_id' => $voucher->id, 'account_head_id' => $creditHead->id,
                'debit' => 0, 'credit' => $refund->amount, 'narration' => $refund->refund_no]);

            return $voucher;
        });
    }

    private static function nextVoucherNo(): string
    {
        $next = Voucher::where('voucher_no', 'like', 'VCH-%')->count() + 1;

        return sprintf('VCH-%04d', $next);
    }
}
