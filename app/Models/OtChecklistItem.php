<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtChecklistItem extends Model
{
    public function surgery()
    {
        return $this->belongsTo(OtSurgery::class, 'ot_surgery_id');
    }

    public function doneBy()
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'done_at' => 'datetime',
        ];
    }
}
