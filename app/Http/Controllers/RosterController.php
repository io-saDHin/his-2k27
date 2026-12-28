<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\RosterConflict;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RosterController extends Controller
{
    /** Weekly roster grid — doctors × days of the selected week. */
    public function index(Request $request)
    {
        $weekStart = $request->filled('week')
            ? Carbon::parse($request->input('week'))->startOfWeek()
            : now()->startOfWeek();

        $schedules = DoctorSchedule::with(['doctor:id,name,specialization,department_id', 'shift:id,name,start_time,end_time', 'department:id,name'])
            ->where('is_active', true)
            ->orderBy('day_of_week')->orderBy('start_time')
            ->get()
            ->groupBy('doctor_id');

        $allIds = $schedules->flatten(1)->pluck('id');
        $conflicts = RosterConflict::whereIn('doctor_schedule_id', $allIds)
            ->orWhereIn('conflicting_schedule_id', $allIds)->get()
            ->groupBy(fn ($c) => $c->doctor_schedule_id.'-'.$c->conflicting_schedule_id);

        // schedule_id => [messages] for cells involved in any conflict
        $conflictMap = [];
        foreach ($conflicts as $pair) {
            foreach ($pair as $c) {
                foreach ([$c->doctor_schedule_id, $c->conflicting_schedule_id] as $sid) {
                    $conflictMap[$sid][] = $c->message.($c->suggestion ? " → {$c->suggestion}" : '');
                }
            }
        }

        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));
        $doctors = Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name', 'specialization', 'department_id']);

        if ($request->boolean('print')) {
            return view('roster.print', compact('schedules', 'weekStart', 'doctors', 'conflictMap'));
        }

        return view('roster.index', compact('schedules', 'days', 'weekStart', 'doctors', 'conflictMap'));
    }
}
