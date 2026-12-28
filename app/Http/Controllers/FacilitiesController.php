<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceSchedule;
use App\Models\OfficeTicket;
use App\Models\SanitationLog;
use Illuminate\Http\Request;

class FacilitiesController extends Controller
{
    public function index()
    {
        $today = today()->toDateString();

        $assets = Asset::withCount(['maintenanceSchedules' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('asset_no')->get();

        $schedules = MaintenanceSchedule::with('asset:id,asset_no,name,location')
            ->where('status', 'active')
            ->orderBy('next_due')->get();

        $dueSoon = $schedules->filter(fn ($s) => $s->next_due && $s->next_due->lte(today()->addDays(14)));
        $overdue = $dueSoon->filter(fn ($s) => $s->next_due->isPast());

        $sanitation = SanitationLog::whereDate('scheduled_date', $today)
            ->orderBy('shift')->get();

        $openTickets = OfficeTicket::whereIn('department', ['Maintenance', 'Housekeeping', 'Biomedical'])
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('id')->limit(15)->get();

        $stats = [
            'assets' => $assets->count(),
            'in_maintenance' => $assets->where('status', 'maintenance')->count(),
            'schedules_due' => $dueSoon->count(),
            'overdue' => $overdue->count(),
            'sanitation_today' => $sanitation->count(),
            'sanitation_done' => $sanitation->where('status', 'done')->count(),
            'open_tickets' => $openTickets->count(),
        ];

        return view('facilities.index', compact(
            'assets', 'schedules', 'dueSoon', 'overdue', 'sanitation', 'openTickets', 'stats', 'today'
        ));
    }

    public function storeSchedule(Request $request)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'title' => ['required', 'string', 'max:190'],
            'type' => ['nullable', 'string', 'in:preventive,calibration,inspection'],
            'frequency_days' => ['nullable', 'integer', 'min:1'],
            'next_due' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        MaintenanceSchedule::create($data + ['status' => 'active']);

        return back()->with('success', 'Maintenance schedule created.');
    }

    public function completeSchedule(MaintenanceSchedule $schedule)
    {
        abort_if($schedule->status !== 'active', 422, 'Schedule is not active.');

        $updates = ['last_done' => today()->toDateString()];
        if ($schedule->frequency_days) {
            $updates['next_due'] = today()->addDays($schedule->frequency_days)->toDateString();
        } else {
            $updates['status'] = 'completed';
        }
        $schedule->update($updates);

        return back()->with('success', 'Maintenance logged.');
    }

    public function destroySchedule(MaintenanceSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'Schedule removed.');
    }

    public function storeSanitation(Request $request)
    {
        $data = $request->validate([
            'area' => ['required', 'string', 'max:120'],
            'task_type' => ['nullable', 'string', 'in:cleaning,disinfection,waste,pest_control,other'],
            'scheduled_date' => ['required', 'date'],
            'shift' => ['nullable', 'string', 'in:morning,evening,night'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        SanitationLog::create($data + ['status' => 'scheduled']);

        return back()->with('success', 'Sanitation task scheduled.');
    }

    public function updateSanitation(Request $request, SanitationLog $log)
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:scheduled,in_progress,done,missed'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'done') {
            $updates['done_at'] = now();
        }
        if (! empty($data['notes'])) {
            $updates['notes'] = trim(($log->notes ? $log->notes."\n" : '').$data['notes']);
        }
        $log->update($updates);

        return back()->with('success', 'Sanitation log updated.');
    }

    public function destroySanitation(SanitationLog $log)
    {
        $log->delete();

        return back()->with('success', 'Sanitation log removed.');
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'department' => ['nullable', 'string', 'in:Maintenance,Housekeeping,Biomedical'],
            'priority' => ['nullable', 'string', 'in:low,normal,high,urgent'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $next = OfficeTicket::where('ticket_no', 'like', 'TKT-%')->count() + 1;
        OfficeTicket::create([
            'ticket_no' => sprintf('TKT-%04d', $next),
            'title' => $data['title'],
            'department' => $data['department'] ?? 'Maintenance',
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
            'raised_by' => auth()->user()->name ?? 'Facilities',
            'assigned_to' => $data['assigned_to'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Work order ticket created.');
    }
}
