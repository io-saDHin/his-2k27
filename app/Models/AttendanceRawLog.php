<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRawLog extends Model
{
    protected $table = 'attendance_raw_log';

    protected $casts = [
        'punch_time' => 'datetime',
        'synced_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(ZkDevice::class, 'device_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
