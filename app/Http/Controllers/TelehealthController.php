<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TelehealthSession;
use Illuminate\Http\Request;

class TelehealthController extends Controller
{
    private const STATUS_FLOW = [
        'scheduled' => ['in_progress', 'cancelled', 'no_show'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
        'no_show' => [],
    ];

    public function index()
    {
        $today = today()->toDateString();

        $sessions = TelehealthSession::with(['patient:id,full_name,patient_no,phone', 'doctor:id,name'])
            ->whereDate('scheduled_at', $today)
            ->orderBy('scheduled_at')->get();

        $stats = [
            'today' => $sessions->where('status', '!=', 'cancelled')->count(),
            'in_progress' => $sessions->where('status', 'in_progress')->count(),
            'completed' => TelehealthSession::where('status', 'completed')->whereDate('ended_at', $today)->count(),
            'upcoming' => TelehealthSession::where('status', 'scheduled')->where('scheduled_at', '>', now())->count(),
        ];

        $upcoming = TelehealthSession::with(['patient:id,full_name,patient_no', 'doctor:id,name'])
            ->where('status', 'scheduled')->where('scheduled_at', '>', now())
            ->orderBy('scheduled_at')->limit(10)->get();

        return view('telehealth.index', compact('sessions', 'stats', 'upcoming', 'today'));
    }

    public function schedule(Request $request)
    {
        $date = $request->query('date', today()->toDateString());

        $sessions = TelehealthSession::with(['patient:id,full_name,patient_no', 'doctor:id,name'])
            ->whereDate('scheduled_at', $date)
            ->orderBy('scheduled_at')->get();

        $patients = Patient::orderBy('full_name')->get(['id', 'full_name', 'patient_no']);
        $doctors = Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('telehealth.schedule', compact('sessions', 'patients', 'doctors', 'date'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $next = TelehealthSession::where('session_no', 'like', 'THL-%')->count() + 1;
        $data['session_no'] = sprintf('THL-%04d', $next);
        $data['status'] = 'scheduled';

        $session = TelehealthSession::create($data);

        return redirect()->route('telehealth.show', $session)
            ->with('success', "Tele-consult {$session->session_no} scheduled.");
    }

    public function show(TelehealthSession $session)
    {
        $session->load(['patient', 'doctor']);

        $allowedStatuses = self::STATUS_FLOW[$session->status] ?? [];

        return view('telehealth.show', compact('session', 'allowedStatuses'));
    }

    public function update(Request $request, TelehealthSession $session)
    {
        abort_if(in_array($session->status, ['completed', 'cancelled', 'no_show']), 422, 'Session is closed.');

        $session->update($this->validated($request));

        return redirect()->route('telehealth.show', $session)->with('success', 'Session updated.');
    }

    public function updateStatus(Request $request, TelehealthSession $session)
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $allowed = self::STATUS_FLOW[$session->status] ?? [];
        abort_unless(in_array($data['status'], $allowed), 422, 'Invalid status transition.');

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'in_progress' && ! $session->started_at) {
            $updates['started_at'] = now();
        }
        if (in_array($data['status'], ['completed', 'cancelled', 'no_show'])) {
            $updates['ended_at'] = $updates['ended_at'] ?? now();
        }
        if (! empty($data['notes'])) {
            $updates['notes'] = trim(($session->notes ? $session->notes."\n" : '').$data['notes']);
        }
        $session->update($updates);

        return back()->with('success', 'Status updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'scheduled_at' => ['required', 'date'],
            'duration_mins' => ['nullable', 'integer', 'min:5', 'max:480'],
            'type' => ['nullable', 'string', 'in:video,phone,follow_up'],
            'reason' => ['nullable', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
