<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRawLog;
use App\Models\Employee;
use App\Models\ZkDevice;
use App\Models\ZkSyncLog;
use App\Support\AttendanceProcessor;
use App\Support\ZkClient;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ZktecoController extends Controller
{
    public function dashboard()
    {
        $devices = ZkDevice::withCount('punches')->latest()->get();
        $alerts = ZkSyncLog::with('device')->where('status', 'fail')->latest()->limit(10)->get();

        $today = today()->toDateString();
        $stats = [
            'devices_online' => $devices->filter->isOnline()->count(),
            'devices_total' => $devices->count(),
            'punches_today' => AttendanceRawLog::whereDate('punch_time', $today)->count(),
            'unprocessed' => AttendanceRawLog::whereNull('processed_at')->count(),
            'attended_today' => Attendance::whereDate('date', $today)->where('source', 'zkteco')->count(),
            'late_today' => Attendance::whereDate('date', $today)->where('late_minutes', '>', 0)->count(),
            'overtime_today' => Attendance::whereDate('date', $today)->where('overtime_hours', '>', 0)->count(),
        ];

        $enrolled = Employee::whereNotNull('zk_user_id')->with('hrDepartment')->orderBy('name')->get();
        $unenrolled = Employee::where('status', 'active')->whereNull('zk_user_id')->count();
        $recentLogs = ZkSyncLog::with('device')->latest()->limit(15)->get();

        return view('zk.dashboard', compact('devices', 'alerts', 'stats', 'enrolled', 'unenrolled', 'recentLogs'));
    }

    public function testConnection(int $id)
    {
        $device = ZkDevice::findOrFail($id);
        ZkClient::for($device)->testConnection();
        $device->refresh();
        $msg = $device->status === 'online' ? "Connected to {$device->name}." : "Connection to {$device->name} failed — check IP/port or enable simulator.";

        return back()->with($device->status === 'online' ? 'success' : 'error', $msg);
    }

    public function sync(int $id)
    {
        $device = ZkDevice::findOrFail($id);
        $since = $device->last_sync_at ? Carbon::parse($device->last_sync_at) : now()->subDays(2);
        $n = ZkClient::for($device)->pull($since);
        $proc = app(AttendanceProcessor::class)->process();

        return back()->with('success', "Synced {$device->name}: {$n} new punch(es); attendance processed ({$proc['created']} new, {$proc['updated']} updated).");
    }

    public function syncAll()
    {
        $total = 0;
        foreach (ZkDevice::where('enabled', true)->get() as $d) {
            $since = $d->last_sync_at ? Carbon::parse($d->last_sync_at) : now()->subDays(2);
            $total += ZkClient::for($d)->pull($since);
        }
        $proc = app(AttendanceProcessor::class)->process();

        return back()->with('success', "All devices synced: {$total} new punch(es); attendance processed ({$proc['created']} new, {$proc['updated']} updated).");
    }

    public function processAttendance(Request $request)
    {
        $date = $request->input('date') ? Carbon::parse($request->input('date')) : null;
        $proc = app(AttendanceProcessor::class)->process($date);

        return back()->with('success', "Attendance processed: {$proc['created']} created, {$proc['updated']} updated.");
    }

    // Push employee names / enroll biometrics on a device (simulated SDK commands)
    public function pushNames(int $id)
    {
        $device = ZkDevice::findOrFail($id);
        $client = ZkClient::for($device);
        $count = $client->pushNames();
        foreach (Employee::where('status', 'active')->whereNotNull('zk_user_id')->get() as $e) {
            $client->enroll($e);
        }

        return back()->with('success', "Pushed {$count} employee record(s) to {$device->name}.");
    }

    public function unenroll(int $deviceId, int $employeeId)
    {
        $device = ZkDevice::findOrFail($deviceId);
        $employee = Employee::findOrFail($employeeId);
        ZkClient::for($device)->unenroll($employee);

        return back()->with('success', "Removed {$employee->name} from {$device->name}.");
    }
}
