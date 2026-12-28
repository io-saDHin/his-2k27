<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $casts = [
        'joining_date' => 'date',
        'contract_end' => 'date',
    ];

    public function hrDepartment()
    {
        return $this->belongsTo(HrDepartment::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    public function loans()
    {
        return $this->hasMany(EmployeeLoan::class);
    }

    public function shifts()
    {
        return $this->hasMany(EmployeeShift::class);
    }
}
