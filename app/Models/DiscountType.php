<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountType extends Model
{
    protected $fillable = ['name', 'code', 'kind', 'value', 'requires_approval', 'active'];

    protected $casts = ['requires_approval' => 'boolean', 'active' => 'boolean', 'value' => 'float'];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
