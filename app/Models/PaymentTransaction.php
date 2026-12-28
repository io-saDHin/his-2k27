<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'invoice_id', 'portal_user_id', 'gateway', 'txn_id', 'amount',
        'currency', 'status', 'payload', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'paid_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function portalUser()
    {
        return $this->belongsTo(PortalUser::class);
    }
}
