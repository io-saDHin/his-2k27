<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyzerResult extends Model
{
    public function machine()
    {
        return $this->belongsTo(LabMachine::class, 'machine_id');
    }

    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class);
    }
}
