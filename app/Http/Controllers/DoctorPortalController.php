<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorLeaveRequest;
use App\Models\DoctorNotification;
use App\Models\DoctorSchedule;
use App\Models\OpdToken;
use App\Models\StaffNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DoctorPortalController extends Controller
{
    private function doctor()
    {
        return Auth::guard('doctor')->user()->doctor;
    }

    // ---------- dashboard ----------

    public function dashboard()
    {
        $doctor = $this->doctor();
        $today = today();
        $dow = $today->dayOfWeek;

        $todaySchedule = DoctorSchedule::with(['shift:id,name,start_time,end_time', 'room', 'substitute:id,name'])
            ->where('doctor_id', $doctor->id)->where('day_of_week', $dow)->where('is_active', true)->get();

        // Today's appointments with patient names + serial (token_no)
        $tokens = OpdToken::with(['patient:id,full_name,patient_no', 'department:id,name'])
            ->where('doctor_id', $doctor->id)->where('date', $today)->orderBy('token_no')->get();
        $appointments = Appointment::with('patient:id,full_name,patient_no')
            ->where('doctor_id', $doctor->id)->whereDate('appointment_date', $today)
            ->orderBy('time')->get();

        $leaveBalance = $this->leaveBalance($doctor->id);
        $pendingRequests = DoctorLeaveRequest::where('doctor_id', $doctor->id)->where('status', 'pending')->count();
        $notifications = DoctorNotification::where('doctor_id', $doctor->id)->latest()->limit(6)->get();
        $unread = DoctorNotification::where('doctor_id', $doctor->id)->whereNull('read_at')->count();

        // upcoming schedule this week
        $weekDays = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek()->addDays($i)->dayOfWeek);
        $weekSchedule = DoctorSchedule::where('doctor_id', $doctor->id)
            ->whereIn('day_of_week', $weekDays)->where('is_active', true)
            ->with('shift:id,name')->orderBy('day_of_week')->orderBy('start_time')->get();

        return view('doctor.dashboard', compact(
            'doctor', 'todaySchedule', 'tokens', 'appointments',
            'leaveBalance', 'pendingRequests', 'notifications', 'unread', 'weekSchedule'
        ));
    }

    // ---------- monthly schedule ----------

    public function schedule(Request $request)
    {
        $doctor = $this->doctor();
        $month = $request->filled('month') ? Carbon::parse($request->month.'-01') : now();

        $schedules = DoctorSchedule::with(['shift:id,name,start_time,end_time', 'substitute:id,name'])
            ->where('doctor_id', $doctor->id)->where('is_active', true)->get()
            ->groupBy('day_of_week');

        $daysInMonth = $month->daysInMonth;
        $grid = collect(range(1, $daysInMonth))->map(function ($d) use ($month, $schedules) {
            $date = $month->copy()->day($d);
            $dow = $date->dayOfWeek;

            return [
                'date' => $date,
                'entries' => $schedules->get($dow, collect()),
                'is_today' => $date->isToday(),
            ];
        });

        return view('doctor.schedule', compact('doctor', 'month', 'grid', 'schedules'));
    }

    // ---------- leave & schedule change requests ----------

    public function leaveForm()
    {
        return view('doctor.leave-form');
    }

    public function storeLeave(Request $request)
    {
        $doctor = $this->doctor();
        $data = $request->validate([
            'type' => 'required|in:leave,schedule_change',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'nullable|string|max:1000',
            'proposed_day' => 'nullable|integer|between:0,6',
            'proposed_start' => 'nullable|string|max:10',
            'proposed_end' => 'nullable|string|max:10',
            'proposed_room' => 'nullable|string|max:50',
        ]);

        $proposed = null;
        if ($data['type'] === 'schedule_change') {
            $proposed = [
                'day_of_week' => $data['proposed_day'] ?? null,
                'start_time' => $data['proposed_start'] ?? null,
                'end_time' => $data['proposed_end'] ?? null,
                'room' => $data['proposed_room'] ?? null,
            ];
        }

        DoctorLeaveRequest::create([
            'doctor_id' => $doctor->id,
            'type' => $data['type'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'reason' => $data['reason'],
            'proposed' => $proposed,
            'status' => 'pending',
        ]);

        // In-charge alert
        StaffNotification::notifyAdmins(
            'leave_request',
            "Leave request: {$doctor->name}",
            "{$data['type']} request {$data['from_date']} → {$data['to_date']} pending approval.",
            route('his.index', 'doctor_leave_requests'),
            $doctor->department_id
        );

        return redirect()->route('doctor.leaves')->with('saved', 'Request submitted for approval.');
    }

    public function leaves()
    {
        $doctor = $this->doctor();
        $requests = DoctorLeaveRequest::where('doctor_id', $doctor->id)->latest()->paginate(15);
        $leaveBalance = $this->leaveBalance($doctor->id);

        return view('doctor.leaves', compact('requests', 'leaveBalance', 'doctor'));
    }

    /** Annual leave entitlement 18 days; used = approved leave days this year. */
    private function leaveBalance(int $doctorId): array
    {
        $yearStart = now()->startOfYear();
        $used = 0;
        DoctorLeaveRequest::where('doctor_id', $doctorId)->where('type', 'leave')
            ->where('status', 'approved')
            ->where('from_date', '>=', $yearStart)->get()
            ->each(function ($r) use (&$used) {
                $used += max(1, $r->from_date->diffInDays($r->to_date) + 1);
            });

        return ['entitled' => 18, 'used' => $used, 'remaining' => max(0, 18 - $used)];
    }

    // ---------- notifications ----------

    public function notifications()
    {
        $doctor = $this->doctor();
        $notifications = DoctorNotification::where('doctor_id', $doctor->id)->latest()->paginate(20);

        return view('doctor.notifications', compact('notifications'));
    }

    public function readNotification(DoctorNotification $notification)
    {
        abort_unless($notification->doctor_id === $this->doctor()->id, 403);
        $notification->update(['read_at' => now()]);

        return $notification->link ? redirect($notification->link) : back();
    }

    public function readAll()
    {
        DoctorNotification::where('doctor_id', $this->doctor()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('saved', 'All notifications marked read.');
    }

    public function deviceToken(Request $request)
    {
        $data = $request->validate(['device_token' => 'required|string|max:512']);
        Auth::guard('doctor')->user()->update(['device_token' => $data['device_token']]);

        return response()->json(['ok' => true]);
    }

    public function profile()
    {
        $account = Auth::guard('doctor')->user();
        $doctor = $account->doctor()->with('department:id,name')->first();

        return view('doctor.profile', compact('account', 'doctor'));
    }

    public function updateProfile(Request $request)
    {
        $account = Auth::guard('doctor')->user();
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6|confirmed',
        ]);
        $account->fill(collect($data)->except('password')->filter()->all());
        if (! empty($data['password'])) {
            $account->password = $data['password'];
        }
        $account->save();
        $account->doctor()->update(collect($data)->except('password')->filter()->only(['name', 'email', 'phone'])->all());

        return back()->with('saved', 'Profile updated.');
    }
}
