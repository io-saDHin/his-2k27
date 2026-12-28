<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthCard extends Model
{
    protected $guarded = [];

    protected $casts = ['valid_from' => 'date', 'valid_to' => 'date'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && (! $this->valid_to || $this->valid_to->isFuture());
    }
}
