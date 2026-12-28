<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guarantor extends Model
{
    protected $fillable = ['name', 'company', 'phone', 'email', 'credit_limit', 'address', 'active'];

    protected $casts = ['active' => 'boolean', 'credit_limit' => 'float'];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
