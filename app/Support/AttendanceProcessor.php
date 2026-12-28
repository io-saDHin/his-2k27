<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\AttendanceRawLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;

/**
 * Converts raw ZKTeco punches into attendance records (P15).
 *
 * Punches are paired into work sessions per employee: an `in` punch opens a
 * session, the next `out` punch closes it. Sessions therefore span midnight
 * naturally (night shifts). Sessions are grouped by employee + check-in
 * date; when several sessions share a date (e.g. lunch break) the longest
 * one wins. The record is compared against the employee's assigned shift
 * for late / early-leave / overtime.
 */
class AttendanceProcessor
{
    /**
     * Process unprocessed punches. Returns ['created' => n, 'updated' => n].
     */
    public function process(?Carbon $date = null): array
    {
        $dayStart = ($date ?: now())->copy()->startOfDay();

        // generous window (±2 days) so missed days and night-shift tails backfill;
        // processed_at prevents reprocessing
        $punches = AttendanceRawLog::with('employee.shifts.shift')
            ->whereNull('processed_at')
            ->whereNotNull('employee_id')
            ->where('punch_time', '>=', $dayStart->copy()->subDays(2))
            ->where('punch_time', '<', $dayStart->copy()->addDays(2))
            ->orderBy('employee_id')->orderBy('punch_time')
            ->get();

        // build sessions per employee
        $sessions = []; // empId => list of ['in'=>Carbon,'out'=>?Carbon,'punches'=>[ids]]
        $open = [];     // empId => current session index
        foreach ($punches as $p) {
            $empId = $p->employee_id;
            $isIn = in_array($p->punch_type, ['in', 'ot_in'], true);
            $isOut = in_array($p->punch_type, ['out', 'ot_out'], true);

            if ($isIn) {
                if (isset($open[$empId])) {
                    // re-entry while a session is open (missed out-punch): close it
                    $sessions[$empId][$open[$empId]]['out'] = $p->punch_time;
                    $sessions[$empId][$open[$empId]]['punches'][] = $p->id;
                }
                $sessions[$empId][] = ['in' => $p->punch_time, 'out' => null, 'punches' => [$p->id]];
                $open[$empId] = count($sessions[$empId]) - 1;
            } elseif ($isOut && isset($open[$empId])) {
                $idx = $open[$empId];
                $sessions[$empId][$idx]['out'] = $p->punch_time;
                $sessions[$empId][$idx]['punches'][] = $p->id;
                unset($open[$empId]);
            } else {
                // stray out-punch or unknown type — attach to open session or ignore
                if (isset($open[$empId])) {
                    $sessions[$empId][$open[$empId]]['punches'][] = $p->id;
                }
            }
        }

        // group sessions by employee + check-in date; merge sessions separated
        // by short gaps (<4h, e.g. lunch breaks) into one effective session
        $byDate = [];
        foreach ($sessions as $empId => $list) {
            $perDate = [];
            foreach ($list as $s) {
                $perDate[$s['in']->toDateString()][] = $s;
            }
            foreach ($perDate as $d => $daySessions) {
                usort($daySessions, fn ($a, $b) => $a['in']->lt($b['in']) ? -1 : 1);
                // merge sessions with <4h gaps
                $merged = [];
                foreach ($daySessions as $s) {
                    $last = count($merged) - 1;
                    if ($last >= 0 && $merged[$last]['out'] && $s['in']->diffInMinutes($merged[$last]['out']) < 240) {
                        $merged[$last]['out'] = $s['out'] ?? $merged[$last]['out'];
                        if ($s['out'] && (! $merged[$last]['out'] || $s['out'] > $merged[$last]['out'])) {
                            $merged[$last]['out'] = $s['out'];
                        }
                        $merged[$last]['punches'] = array_merge($merged[$last]['punches'], $s['punches']);
                    } else {
                        $merged[] = $s;
                    }
                }
                // pick the longest merged session for this date
                $winner = null;
                $allPunches = [];
                foreach ($merged as $s) {
                    $allPunches = array_merge($allPunches, $s['punches']);
                    $dur = $s['out'] ? $s['in']->diffInMinutes($s['out']) : 0;
                    if (! $winner || $dur > $winner['dur']) {
                        $winner = ['session' => $s, 'dur' => $dur];
                    }
                }
                $key = $empId.'|'.$d;
                $byDate[$key] = ['emp' => $empId, 'session' => $winner['session'], 'all_punches' => $allPunches];
            }
        }

        $created = 0;
        $updated = 0;
        $processedIds = [];

        foreach ($byDate as $entry) {
            $emp = Employee::with('shifts.shift')->find($entry['emp']);
            if (! $emp) {
                continue;
            }
            $s = $entry['session'];
            $attDate = $s['in']->toDateString();
            $shift = $this->shiftFor($emp, Carbon::parse($attDate));
            $result = $this->evaluate($s['in'], $s['out'], $shift);

            $attendance = Attendance::updateOrCreate(
                ['employee_id' => $emp->id, 'date' => $attDate],
                [
                    'check_in' => $s['in']->format('H:i'),
                    'check_out' => $s['out']?->format('H:i'),
                    'status' => $result['status'],
                    'source' => 'zkteco',
                    'working_hours' => $result['working_hours'],
                    'late_minutes' => $result['late_minutes'],
                    'overtime_hours' => $result['overtime_hours'],
                    'processed' => true,
                ]
            );
            $attendance->wasRecentlyCreated ? $created++ : $updated++;
            $processedIds = array_merge($processedIds, $entry['all_punches']);
        }

        if ($processedIds) {
            AttendanceRawLog::whereIn('id', $processedIds)->update(['processed_at' => now()]);
        }

        // approved leaves with no attendance record → mark as leave
        LeaveRequest::where('status', 'approved')
            ->whereDate('from_date', '<=', $dayStart)
            ->whereDate('to_date', '>=', $dayStart)
            ->get()
            ->each(function (LeaveRequest $lv) use (&$created, $dayStart) {
                $exists = Attendance::where('employee_id', $lv->employee_id)
                    ->whereDate('date', $dayStart)->exists();
                if (! $exists) {
                    Attendance::create([
                        'employee_id' => $lv->employee_id,
                        'date' => $dayStart->toDateString(),
                        'status' => 'leave',
                        'source' => 'leave',
                        'processed' => true,
                    ]);
                    $created++;
                }
            });

        return ['created' => $created, 'updated' => $updated];
    }

    private function shiftFor(Employee $emp, Carbon $date): ?object
    {
        return $emp->shifts()
            ->where('effective_from', '<=', $date->toDateString())
            ->with('shift')
            ->latest('effective_from')
            ->first()?->shift;
    }

    private function evaluate(Carbon $in, ?Carbon $out, ?object $shift): array
    {
        $lateMinutes = 0;
        $overtimeHours = 0.0;
        $earlyLeave = false;
        $workingHours = null;
        $lateTolerance = (int) ($shift->late_tolerance ?? 0);
        $earlyTolerance = (int) ($shift->early_leave_tolerance ?? 0);

        if ($shift) {
            $shiftStart = Carbon::parse($in->toDateString().' '.$shift->start_time);
            $shiftEnd = Carbon::parse($in->toDateString().' '.$shift->end_time);
            if ($shiftEnd->lte($shiftStart)) {
                $shiftEnd->addDay(); // night shift crosses midnight
            }

            $lateMinutes = max(0, (int) $shiftStart->diffInMinutes($in, false) - $lateTolerance);

            if ($out) {
                $expectedOut = $shiftEnd;
                if ($out->lt($expectedOut->copy()->subMinutes($earlyTolerance))) {
                    $earlyLeave = true;
                }
                if ($out->gt($expectedOut)) {
                    $overtimeHours = round($expectedOut->diffInMinutes($out) / 60, 2);
                }
                $workingHours = round(abs($in->diffInMinutes($out)) / 60, 2);
            }
        } elseif ($out) {
            $workingHours = round(abs($in->diffInMinutes($out)) / 60, 2);
        }

        $status = match (true) {
            $lateMinutes > 0 => 'late',
            $earlyLeave => 'early_leave',
            $overtimeHours > 0 => 'overtime',
            default => 'present',
        };

        return [
            'status' => $status,
            'working_hours' => $workingHours,
            'late_minutes' => $lateMinutes,
            'overtime_hours' => $overtimeHours,
        ];
    }
}
