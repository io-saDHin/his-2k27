<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\StaffNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/** Weekly check: departments/doctors with unfilled roster shifts → admin alert. */
class RosterWeeklyCheck extends Command
{
    protected $signature = 'his:roster-weekly-check {--week= : Monday date of week to check}';

    protected $description = 'Alert admins about unfilled roster shifts for the coming week';

    public function handle(): int
    {
        $monday = $this->option('week')
            ? Carbon::parse($this->option('week'))->startOfWeek()
            : now()->startOfWeek()->addWeek();

        $days = collect(range(0, 6))->map(fn ($i) => $monday->copy()->addDays($i));
        $schedules = DoctorSchedule::with('doctor:id,name,department_id')->where('is_active', true)->get();

        $covered = $schedules->groupBy(fn ($s) => $s->doctor_id.'-'.$s->day_of_week);
        $activeDoctors = Doctor::where('status', 'active')->get(['id', 'name', 'department_id']);

        $unscheduled = $activeDoctors->reject(fn ($d) => collect(range(0, 6))->contains(
            fn ($dow) => $covered->has($d->id.'-'.$dow)
        ));

        $departments = Department::all();
        $deptUnfilled = $departments->filter(function ($dept) use ($activeDoctors, $covered) {
            $docs = $activeDoctors->where('department_id', $dept->id);
            if ($docs->isEmpty()) {
                return false;
            }

            return $docs->contains(fn ($d) => collect(range(0, 6))->doesntContain(
                fn ($dow) => $covered->has($d->id.'-'.$dow)
            ));
        });

        if ($unscheduled->isEmpty() && $deptUnfilled->isEmpty()) {
            $this->info('Roster complete for '.$monday->format('d M Y').' week.');

            return self::SUCCESS;
        }

        $body = 'Week of '.$monday->format('d M Y').'. ';
        if ($deptUnfilled->isNotEmpty()) {
            $body .= 'Departments with gaps: '.$deptUnfilled->pluck('name')->implode(', ').'. ';
        }
        $body .= 'Doctors with no shift: '.$unscheduled->take(10)->pluck('name')->implode(', ')
            .($unscheduled->count() > 10 ? ' +'.($unscheduled->count() - 10).' more' : '').'.';

        StaffNotification::notifyAdmins(
            'roster_weekly_check',
            'Weekly Roster Check — unfilled shifts',
            $body,
            route('roster.index'),
            null
        );

        $this->info('Alert sent: '.$deptUnfilled->count().' depts, '.$unscheduled->count().' unscheduled doctors.');

        return self::SUCCESS;
    }
}
