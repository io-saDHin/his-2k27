<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RosterConflict extends Model
{
    protected $fillable = [
        'doctor_schedule_id', 'conflicting_schedule_id', 'conflict_type',
        'message', 'suggestion', 'resolved',
    ];

    protected $casts = ['resolved' => 'boolean'];

    public function schedule()
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }

    public function conflicting()
    {
        return $this->belongsTo(DoctorSchedule::class, 'conflicting_schedule_id');
    }
}
