<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenanceSchedule extends Model
{
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    protected function casts(): array
    {
        return [
            'last_done' => 'date',
            'next_due' => 'date',
        ];
    }
}
