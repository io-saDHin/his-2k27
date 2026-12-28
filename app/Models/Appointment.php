<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $casts = [
        'appointment_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    protected static function booted(): void
    {
        static::created(function (Appointment $a) {
            if (! $a->doctor_id) {
                return;
            }
            $patient = $a->patient;
            $when = $a->appointment_date?->format('d M Y').' '.($a->time ?? '');
            DoctorNotification::notify(
                $a->doctor_id, 'appointment_booked',
                'New appointment booked',
                trim(($patient->full_name ?? 'Patient')." ({$patient->patient_no}) on {$when}"),
                null
            );
            if ($patient?->id) {
                PortalUser::notifyPatient($patient->id, 'appointment', 'Appointment booked',
                    "Appointment with your doctor on {$when} confirmed.", '/portal/appointments');
            }
        });
    }
}
