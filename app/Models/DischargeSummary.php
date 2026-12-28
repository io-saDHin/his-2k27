<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DischargeSummary extends Model
{
    protected $casts = [
        'admission_date' => 'date',
        'discharge_date' => 'date',
    ];

    //
}
