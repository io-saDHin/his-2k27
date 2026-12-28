<?php

namespace App\Services;

use App\Models\DoctorLeaveRequest;
use App\Models\DoctorSchedule;
use App\Models\RosterConflict;
use Carbon\Carbon;

/**
 * Detects roster conflicts for a doctor_schedules row:
 *  - double_booking : same doctor, same weekday, overlapping hours
 *  - room_conflict  : same room, same weekday, overlapping hours (different doctor)
 *  - leave_conflict : doctor has approved leave covering that weekday soon
 *
 * Conflicts are stored once per unordered pair; the roster view highlights
 * BOTH schedules involved.
 */
class RosterConflictService
{
    public static function refresh(DoctorSchedule $schedule): void
    {
        // Remove conflicts touching this schedule, then re-detect
        RosterConflict::where('doctor_schedule_id', $schedule->id)
            ->orWhere('conflicting_schedule_id', $schedule->id)
            ->delete();

        foreach (self::detect($schedule) as $c) {
            [$a, $b, $type, $message, $suggestion] = $c;
            RosterConflict::create([
                'doctor_schedule_id' => min($a->id, $b->id),
                'conflicting_schedule_id' => max($a->id, $b->id),
                'conflict_type' => $type,
                'message' => $message,
                'suggestion' => $suggestion,
            ]);
        }
    }

    /** @return array<int, array{DoctorSchedule,DoctorSchedule,string,string,string}> */
    public static function detect(DoctorSchedule $s): array
    {
        $found = [];
        $others = DoctorSchedule::where('is_active', true)
            ->where('day_of_week', $s->day_of_week)
            ->where('id', '!=', $s->id)
            ->with('doctor:id,name')->get();

        foreach ($others as $o) {
            if (! self::overlaps($s, $o)) {
                continue;
            }

            if ($o->doctor_id === $s->doctor_id) {
                $found[] = [$s, $o, 'double_booking',
                    "{$s->doctor->name} is scheduled twice on this day with overlapping hours.",
                    'Assign a substitute doctor or move one slot to a different time/day.'];
            }

            if ($s->room && $o->room === $s->room && $o->doctor_id !== $s->doctor_id) {
                $found[] = [$s, $o, 'room_conflict',
                    "Room {$s->room} is double-booked: {$s->doctor->name} and {$o->doctor->name} overlap.",
                    'Move one consultation to a different room or shift the timing.'];
            }
        }

        // Approved leave covering this weekday within the next 8 weeks
        $leave = DoctorLeaveRequest::where('doctor_id', $s->doctor_id)
            ->where('type', 'leave')->where('status', 'approved')
            ->where('from_date', '<=', now()->addWeeks(8))
            ->where('to_date', '>=', now())
            ->get();
        foreach ($leave as $lv) {
            // does the leave range contain a date falling on this weekday?
            $d = Carbon::parse($lv->from_date);
            while ($d->lte($lv->to_date) && $d->lte(now()->addWeeks(8))) {
                if ($d->dayOfWeek === $s->day_of_week) {
                    $found[] = [$s, $s, 'leave_conflict',
                        "{$s->doctor->name} is rostered on {$s->dayName()} but has approved leave {$lv->from_date->format('d M')}–{$lv->to_date->format('d M')}.",
                        'Reassign this slot to the substitute doctor or another day.'];
                    break 2;
                }
                $d->addDay();
            }
        }

        return $found;
    }

    private static function overlaps(DoctorSchedule $a, DoctorSchedule $b): bool
    {
        // Missing times are treated as all-day → always overlap
        if (! $a->start_time || ! $a->end_time || ! $b->start_time || ! $b->end_time) {
            return true;
        }
        $aS = self::mins($a->start_time);
        $aE = self::mins($a->end_time);
        $bS = self::mins($b->start_time);
        $bE = self::mins($b->end_time);

        return $aS < $bE && $bS < $aE;
    }

    private static function mins(string $t): int
    {
        [$h, $m] = array_pad(explode(':', $t), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }
}
