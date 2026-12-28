<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationLog extends Model
{
    public function machine()
    {
        return $this->belongsTo(LabMachine::class, 'machine_id');
    }
}
