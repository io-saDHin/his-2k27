<?php

namespace App\Console\Commands;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\StaffNotification;
use Illuminate\Console\Command;

/** Monthly prompt (25th): if next month has few roster entries, remind admins to generate it. */
class MonthlyRosterReminder extends Command
{
    protected $signature = 'his:roster-monthly-reminder';

    protected $description = 'Prompt admins to generate next month\'s doctor roster';

    public function handle(): int
    {
        $nextMonth = now()->addMonth();
        $count = DoctorSchedule::where('is_active', true)->count();

        // Roster is weekday-based (recurring), so "generated" = any active entries exist
        // for doctors; warn only when the roster looks empty or it is late in the month cycle.
        $threshold = max(5, (int) Doctor::where('status', 'active')->count() * 2);

        if ($count >= $threshold) {
            $this->info("Roster has {$count} entries — OK.");

            return self::SUCCESS;
        }

        StaffNotification::notifyAdmins(
            'roster_monthly',
            'Monthly Roster Generation Due',
            "Only {$count} active roster entries for ".$nextMonth->format('F Y')
                ." (expected ≥{$threshold}). Please review/generate the doctor roster.",
            route('his.index', 'doctor_schedules'),
            null
        );

        $this->info("Reminder sent — {$count} entries vs threshold {$threshold}.");

        return self::SUCCESS;
    }
}
