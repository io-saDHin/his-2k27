<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerfMetric extends Model
{
    public $timestamps = false;

    protected $fillable = ['method', 'path', 'ms', 'slow'];

    protected $casts = ['slow' => 'boolean', 'created_at' => 'datetime'];
}
