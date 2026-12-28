<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
    protected $fillable = ['counter', 'cashier_id', 'opened_at', 'closed_at', 'opening_balance',
        'expected_closing', 'actual_closing', 'variance', 'status', 'notes'];

    protected $casts = [
        'opened_at' => 'datetime', 'closed_at' => 'datetime',
        'opening_balance' => 'float', 'expected_closing' => 'float',
        'actual_closing' => 'float', 'variance' => 'float',
    ];

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    /** Cash receipts during this session (method=cash, non-refunded). */
    public function cashReceived(): float
    {
        return (float) $this->payments()->where('method', 'cash')->sum('amount');
    }

    public function expectedBalance(): float
    {
        $refunds = Refund::where('status', 'processed')->where('method', 'cash')
            ->whereBetween('processed_at', [$this->opened_at, $this->closed_at ?? now()])->sum('amount');

        return $this->opening_balance + $this->cashReceived() - $refunds;
    }
}
