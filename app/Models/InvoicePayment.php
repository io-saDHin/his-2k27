<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Model;

class InvoicePayment extends Model
{
    protected $casts = [
        'date' => 'date',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    protected static function booted(): void
    {
        static::creating(function (InvoicePayment $p) {
            if (empty($p->receipt_no)) {
                $next = static::where('receipt_no', 'like', 'RCP-%')->count() + 1;
                $p->receipt_no = sprintf('RCP-%04d', $next);
            }
        });
        static::created(fn (InvoicePayment $p) => AccountingService::postReceipt($p));
    }
}
