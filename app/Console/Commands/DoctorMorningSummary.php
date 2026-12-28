<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Employee;
use App\Models\OpdToken;
use App\Models\StaffNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/** Daily morning summary for admins: doctors on duty, OPD load, attendance snapshot. */
class DoctorMorningSummary extends Command
{
    protected $signature = 'his:morning-summary {--date= : YYYY-MM-DD (default today)}';

    protected $description = 'Send daily morning roster/OPD summary notification to admins';

    public function handle(): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today();
        $dow = $date->dayOfWeek;

        $onDuty = DoctorSchedule::with('doctor:id,name')->where('day_of_week', $dow)->where('is_active', true)->get();
        $doctorIds = $onDuty->pluck('doctor_id')->unique();
        $doctors = Doctor::whereIn('id', $doctorIds)->get();

        $opdToday = OpdToken::whereDate('date', $date)->count();
        $apptsToday = Appointment::whereDate('appointment_date', $date)->where('status', '!=', 'cancelled')->count();
        $present = Attendance::whereDate('date', $date)->where('status', 'present')->count();
        $late = Attendance::whereDate('date', $date)->where('status', 'late')->count();
        $activeStaff = Employee::where('status', 'active')->count();
        $absent = max(0, $activeStaff - $present - $late);

        $names = $doctors->pluck('name')->take(8)->implode(', ').($doctors->count() > 8 ? ' +'.($doctors->count() - 8).' more' : '');
        $body = "Doctors on duty: {$doctors->count()} ({$names}). OPD tokens: {$opdToday}, appointments: {$apptsToday}. Staff present: {$present}, absent: {$absent}.";

        StaffNotification::notifyAdmins(
            'morning_summary',
            'Morning Summary — '.$date->format('D d M'),
            $body,
            route('roster.index'),
            null
        );

        $this->info("Summary sent: {$doctors->count()} doctors, {$opdToday} tokens, {$apptsToday} appointments.");

        return self::SUCCESS;
    }
}
