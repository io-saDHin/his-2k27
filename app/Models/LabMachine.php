<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabMachine extends Model
{
    public function results()
    {
        return $this->hasMany(AnalyzerResult::class, 'machine_id');
    }

    public function logs()
    {
        return $this->hasMany(IntegrationLog::class, 'machine_id');
    }
}
