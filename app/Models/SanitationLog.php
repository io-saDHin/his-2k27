<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SanitationLog extends Model
{
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'done_at' => 'datetime',
        ];
    }
}
