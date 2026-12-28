<?php

namespace App\Models;

use App\Services\RosterConflictService;
use Illuminate\Database\Eloquent\Model;

class DoctorSchedule extends Model
{
    protected $fillable = [
        'doctor_id', 'department_id', 'day_of_week', 'shift_id',
        'start_time', 'end_time', 'room', 'substitute_doctor_id', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function dayName(): string
    {
        return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][$this->day_of_week] ?? '?';
    }

    public function substitute()
    {
        return $this->belongsTo(Doctor::class, 'substitute_doctor_id');
    }

    protected static function booted(): void
    {
        static::saved(function (DoctorSchedule $s) {
            RosterConflictService::refresh($s);
            if ($s->wasChanged('substitute_doctor_id') && $s->substitute_doctor_id) {
                $sub = $s->substitute;
                $primary = $s->doctor;
                if ($sub) {
                    DoctorNotification::notify($sub->id, 'substitute_assigned',
                        'You are covering a shift',
                        "Covering {$primary?->name}'s {$s->dayName()} shift ({$s->start_time}–{$s->end_time}".($s->room ? ", room {$s->room}" : '').').',
                        route('doctor.schedule'));
                }
            }
            if ($s->wasRecentlyCreated || $s->wasChanged(['start_time', 'end_time', 'room', 'shift_id', 'day_of_week'])) {
                $doc = $s->doctor;
                if ($doc) {
                    DoctorNotification::notify($doc->id, 'schedule_updated',
                        'Schedule updated',
                        "Your {$s->dayName()} shift was ".($s->wasRecentlyCreated ? 'added' : 'changed')
                            ." ({$s->start_time}–{$s->end_time}".($s->room ? ", room {$s->room}" : '').').',
                        route('doctor.schedule'));
                }
            }
        });
        static::deleted(fn (DoctorSchedule $s) => RosterConflict::where('doctor_schedule_id', $s->id)
            ->orWhere('conflicting_schedule_id', $s->id)->delete());
    }
}
