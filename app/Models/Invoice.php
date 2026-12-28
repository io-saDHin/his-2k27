<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $casts = [
        'date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'float', 'tax' => 'float', 'discount' => 'float',
        'total' => 'float', 'amount_received' => 'float',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function guarantor()
    {
        return $this->belongsTo(Guarantor::class);
    }

    public function healthCard()
    {
        return $this->belongsTo(HealthCard::class);
    }

    public function discountType()
    {
        return $this->belongsTo(DiscountType::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }
}
