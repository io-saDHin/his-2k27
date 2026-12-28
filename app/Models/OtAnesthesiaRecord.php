<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtAnesthesiaRecord extends Model
{
    public function surgery()
    {
        return $this->belongsTo(OtSurgery::class, 'ot_surgery_id');
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }
}
