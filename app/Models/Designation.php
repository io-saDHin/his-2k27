<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    public function hrDepartment()
    {
        return $this->belongsTo(HrDepartment::class);
    }

    public function salaryStructures()
    {
        return $this->hasMany(SalaryStructure::class);
    }
}
