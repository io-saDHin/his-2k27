<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $fillable = ['refund_no', 'invoice_id', 'invoice_payment_id', 'patient_id',
        'amount', 'reason', 'method', 'status', 'requested_by', 'approved_by', 'processed_by', 'processed_at'];

    protected $casts = ['processed_at' => 'datetime', 'amount' => 'float'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payment()
    {
        return $this->belongsTo(InvoicePayment::class, 'invoice_payment_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    protected static function booted(): void
    {
        static::updated(function (Refund $r) {
            if ($r->wasChanged('status') && $r->status === 'processed') {
                AccountingService::postRefund($r);
            }
        });
    }
}
