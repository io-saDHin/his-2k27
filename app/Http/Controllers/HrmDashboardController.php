<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\HrDepartment;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Shift;
use App\Models\ZkDevice;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmDashboardController extends Controller
{
    public function index()
    {
        $today = today();
        $month = now()->month;
        $year = now()->year;

        // ---- KPI cards ----
        $activeStaff = Employee::where('status', 'active')->count();

        $attToday = Attendance::whereDate('date', $today);
        $todayPresent = (clone $attToday)->where('status', 'present')->count();
        $todayAbsent = (clone $attToday)->where('status', 'absent')->count();
        $todayLate = (clone $attToday)->where('status', 'late')->count();

        $payrolls = Payroll::where('month', $month)->where('year', $year);
        $payrollDraft = (clone $payrolls)->whereIn('status', ['pending', 'draft'])->count();
        $payrollApproved = (clone $payrolls)->where('status', 'approved')->count();
        $payrollDisbursed = (clone $payrolls)->whereIn('status', ['paid', 'disbursed'])->count();
        $payrollTotal = (clone $payrolls)->whereNotIn('status', ['cancelled'])->sum('net_salary');

        $pendingLeaveCount = LeaveRequest::where('status', 'pending')->count();

        $weekDays = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek()->addDays($i)->dayOfWeek);
        $doctorsOnDuty = DoctorSchedule::where('is_active', true)
            ->whereIn('day_of_week', $weekDays)->whereIn('doctor_id',
                Doctor::where('status', 'active')->pluck('id'))->distinct('doctor_id')->count('doctor_id');

        // Unfilled roster shifts this week: active doctors with NO schedule entry this week
        $scheduledDoctorIds = DoctorSchedule::where('is_active', true)
            ->whereIn('day_of_week', $weekDays)->distinct()->pluck('doctor_id');
        $activeDoctorIds = Doctor::where('status', 'active')->pluck('id');
        $doctorsNoSchedule = $activeDoctorIds->diff($scheduledDoctorIds);
        $unfilledRosterShifts = $doctorsNoSchedule->count()
            + max(0, Shift::count() - EmployeeShift::where('effective_from', '<=', $today)->distinct('shift_id')->count('shift_id'));

        // ---- Charts ----
        // 1. Department-wise headcount (donut)
        $deptHeadcount = HrDepartment::withCount(['employees' => fn ($q) => $q->where('status', 'active')])
            ->get()->map(fn ($d) => ['name' => $d->name, 'count' => $d->employees_count])->values();

        // 2. Monthly payroll trend — last 6 months
        $payrollTrend = collect(range(5, 0))->map(function ($back) {
            $d = now()->subMonths($back);

            return [
                'label' => $d->format('M y'),
                'total' => (float) Payroll::where('month', $d->month)->where('year', $d->year)->sum('net_salary'),
                'count' => Payroll::where('month', $d->month)->where('year', $d->year)->count(),
            ];
        });

        // 3. Attendance rate this month by department
        $deptAttendance = HrDepartment::with(['employees' => fn ($q) => $q->where('status', 'active')->with('attendances', fn ($a) => $a->where('date', '>=', now()->startOfMonth())->where('date', '<=', now()->endOfMonth()))])
            ->get()->map(function ($d) {
                $present = 0;
                $total = 0;
                foreach ($d->employees as $e) {
                    foreach ($e->attendances as $a) {
                        $total++;
                        if (in_array($a->status, ['present', 'late'])) {
                            $present++;
                        }
                    }
                }

                return ['name' => $d->name, 'rate' => $total ? round($present / $total * 100) : null, 'records' => $total];
            })->filter(fn ($r) => $r['records'] > 0)->values();

        // 4. Doctor OPD load today — appointments per doctor
        $doctorLoad = Appointment::with('doctor:id,name')
            ->whereDate('appointment_date', $today)
            ->select('doctor_id', DB::raw('count(*) as c'))->groupBy('doctor_id')
            ->get()->map(fn ($r) => ['name' => $r->doctor->name ?? "Dr #{$r->doctor_id}", 'count' => $r->c])
            ->sortByDesc('count')->values();

        // ---- Alerts ----
        $alerts = [];

        $expiring = Employee::where('status', 'active')->whereNotNull('contract_end')
            ->whereBetween('contract_end', [$today, $today->copy()->addDays(30)])->get(['id', 'name', 'contract_end']);
        foreach ($expiring as $e) {
            $alerts[] = ['level' => 'warn', 'text' => "{$e->name} — contract ends {$e->contract_end->format('d M Y')}"];
        }

        $noScheduleNames = Doctor::whereIn('id', $doctorsNoSchedule)->pluck('name');
        foreach ($noScheduleNames as $n) {
            $alerts[] = ['level' => 'warn', 'text' => "Dr. {$n} has no roster entry this week"];
        }

        foreach ($deptAttendance as $d) {
            if ($d['rate'] !== null && $d['rate'] < 80) {
                $alerts[] = ['level' => 'bad', 'text' => "{$d['name']} attendance at {$d['rate']}% this month"];
            }
        }

        if (now()->day > 25 && $payrollDraft > 0) {
            $alerts[] = ['level' => 'bad', 'text' => "{$payrollDraft} payroll(s) still unapproved after the 25th"];
        }

        $offlineDevices = ZkDevice::where('enabled', true)->where('status', 'offline')->pluck('name');
        foreach ($offlineDevices as $n) {
            $alerts[] = ['level' => 'bad', 'text' => "Biometric device {$n} is offline"];
        }

        // ---- Recent activity ----
        $recentActivity = AuditLog::with('user')
            ->whereIn('module', ['employees', 'attendances', 'leave_requests', 'payrolls', 'doctor_schedules', 'employee_shifts'])
            ->latest()->limit(10)->get();

        $pendingLeaves = LeaveRequest::where('status', 'pending')->with('employee')->latest()->limit(8)->get();
        $byDept = HrDepartment::withCount(['employees' => fn ($q) => $q->where('status', 'active')])->get();
        $maxDept = max(1, $byDept->max('employees_count'));
        $attendanceSubmitted = Attendance::whereDate('date', $today)->count();

        return view('hrm.dashboard', compact(
            'activeStaff', 'todayPresent', 'todayAbsent', 'todayLate',
            'payrollDraft', 'payrollApproved', 'payrollDisbursed', 'payrollTotal',
            'pendingLeaveCount', 'pendingLeaves', 'doctorsOnDuty', 'unfilledRosterShifts',
            'deptHeadcount', 'payrollTrend', 'deptAttendance', 'doctorLoad',
            'alerts', 'recentActivity', 'byDept', 'maxDept', 'attendanceSubmitted'
        ));
    }

    /** Quick action — generate this month's payroll for active employees lacking one. */
    public function generatePayroll()
    {
        $month = now()->month;
        $year = now()->year;
        $created = 0;

        Employee::where('status', 'active')->chunk(100, function ($employees) use ($month, $year, &$created) {
            $existing = Payroll::where('month', $month)->where('year', $year)
                ->pluck('employee_id')->all();

            foreach ($employees as $e) {
                if (in_array($e->id, $existing)) {
                    continue;
                }
                $basic = (float) $e->basic_salary;
                Payroll::unguarded(fn () => Payroll::create([
                    'employee_id' => $e->id,
                    'month' => $month,
                    'year' => $year,
                    'basic_salary' => $basic,
                    'allowances' => 0,
                    'deductions' => 0,
                    'net_salary' => $basic,
                    'status' => 'pending',
                ]));
                $created++;
            }
        });

        return back()->with('saved', "Generated {$created} payroll record(s) for ".now()->format('F Y').'.');
    }

    /** Quick action — approve all pending leave requests. */
    public function approveLeaves()
    {
        $count = LeaveRequest::where('status', 'pending')->update(['status' => 'approved']);

        return back()->with('saved', "Approved {$count} leave request(s).");
    }

    /** Quick action — export this month's payroll as CSV. */
    public function exportPayroll(): StreamedResponse
    {
        $rows = Payroll::with('employee:id,name,employee_no')->where('month', now()->month)->where('year', now()->year)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee No', 'Name', 'Basic', 'Allowances', 'Deductions', 'Net Salary', 'Status', 'Paid At']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->employee->employee_no ?? '', $p->employee->name ?? '',
                    $p->basic_salary, $p->allowances, $p->deductions, $p->net_salary,
                    $p->status, $p->paid_at,
                ]);
            }
            fclose($out);
        }, 'payroll-'.now()->format('Y-m').'.csv', ['Content-Type' => 'text/csv']);
    }
}
