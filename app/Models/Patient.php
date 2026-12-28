<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    public function familyMembers()
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function labOrders()
    {
        return $this->hasMany(LabOrder::class);
    }
}
