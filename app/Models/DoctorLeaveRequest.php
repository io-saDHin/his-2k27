<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorLeaveRequest extends Model
{
    protected $fillable = [
        'doctor_id', 'type', 'from_date', 'to_date', 'proposed',
        'reason', 'status', 'reviewed_by', 'review_note',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'proposed' => 'array',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected static function booted(): void
    {
        static::updated(function (DoctorLeaveRequest $r) {
            if (! $r->wasChanged('status') || $r->status === 'pending') {
                return;
            }

            $doctor = $r->doctor;
            if (! $doctor) {
                return;
            }

            $label = $r->type === 'leave' ? 'Leave request' : 'Schedule change request';
            $when = $r->from_date->format('d M').' → '.$r->to_date->format('d M Y');
            $note = $r->review_note ? " Note: {$r->review_note}" : '';

            DoctorNotification::notify(
                $doctor->id,
                'leave_'.$r->status,
                "{$label} {$r->status}",
                "{$when} has been {$r->status}.{$note}",
                route('doctor.leaves')
            );

            // Approved schedule change → apply proposed times/room to matching weekday schedules
            if ($r->status === 'approved' && $r->type === 'schedule_change' && $r->proposed) {
                $p = $r->proposed;
                if (! empty($p['day_of_week'])) {
                    DoctorSchedule::where('doctor_id', $doctor->id)
                        ->where('day_of_week', $p['day_of_week'])->get()
                        ->each(function ($s) use ($p) {
                            $s->fill(array_filter([
                                'start_time' => $p['start_time'] ?? null,
                                'end_time' => $p['end_time'] ?? null,
                                'room' => $p['room'] ?? null,
                            ], fn ($v) => $v !== null && $v !== ''))->save();
                        });
                }
            }
        });
    }
}
