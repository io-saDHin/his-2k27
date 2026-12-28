<?php

namespace App\Http\Controllers;

use App\Models\AccountHead;
use App\Models\AmbulanceTrip;
use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\HrDepartment;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrderItem;
use App\Models\PharmacySale;
use App\Models\Visit;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // P05 — Financial Daybook
    public function daybook(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());

        // Income heads mapped to real data sources
        $income = [
            ['head' => 'Consultation Fee', 'invoiced' => Visit::whereBetween('visit_date', [$from, $to])->sum('fee'), 'discount' => 0, 'due' => 0, 'received' => 0],
            ['head' => 'Pathology / LIS', 'invoiced' => LabOrderItem::whereHas('labOrder', fn ($q) => $q->whereBetween('order_date', [$from, $to]))->sum('price'), 'discount' => 0, 'due' => 0, 'received' => 0],
            ['head' => 'Pharmacy', 'invoiced' => PharmacySale::whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')->sum('total'), 'discount' => PharmacySale::whereBetween('date', [$from, $to])->sum('discount'), 'due' => 0, 'received' => PharmacySale::whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')->sum('total')],
            ['head' => 'IPD / Bed Charges', 'invoiced' => Invoice::whereHas('admission', fn ($q) => $q->whereBetween('admission_date', [$from, $to]))->sum('total'), 'discount' => 0, 'due' => Invoice::whereHas('admission', fn ($q) => $q->whereBetween('admission_date', [$from, $to]))->sum(DB::raw('total - amount_received')), 'received' => 0],
            ['head' => 'Ambulance', 'invoiced' => AmbulanceTrip::whereBetween('trip_date', [$from, $to])->sum('fare'), 'discount' => 0, 'due' => 0, 'received' => 0],
        ];

        $incomeTotals = ['invoiced' => collect($income)->sum('invoiced'), 'discount' => collect($income)->sum('discount'), 'due' => collect($income)->sum('due'), 'received' => InvoicePayment::whereBetween('date', [$from, $to])->sum('amount') + collect($income)->sum('received')];

        // Expenses from voucher entries on expense heads
        $expenseHeads = AccountHead::where('type', 'expense')->get();
        $expenses = $expenseHeads->map(function ($h) use ($from, $to) {
            $bill = VoucherEntry::where('account_head_id', $h->id)
                ->whereHas('voucher', fn ($q) => $q->whereBetween('date', [$from, $to]))
                ->sum(DB::raw('debit - credit'));

            return ['head' => $h->name, 'bill' => $bill, 'payable' => $bill, 'paid' => $bill];
        })->filter(fn ($e) => $e['bill'] != 0)->values();

        if ($expenses->isEmpty()) {
            $expenses = collect([
                ['head' => 'OPD Expenses', 'bill' => 0, 'payable' => 0, 'paid' => 0],
                ['head' => 'Public Relation Expenses', 'bill' => 0, 'payable' => 0, 'paid' => 0],
            ]);
        }

        $expenseTotal = $expenses->sum('bill');
        $netBalance = $incomeTotals['received'] - $expenseTotal;

        // Balance sheet-ish: asset heads with voucher movements
        $assetHeads = AccountHead::where('type', 'asset')->get();
        $closing = $assetHeads->map(function ($h) use ($to) {
            $bal = VoucherEntry::where('account_head_id', $h->id)
                ->whereHas('voucher', fn ($q) => $q->where('date', '<=', $to))
                ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
                ->value('bal');

            return ['head' => $h->name, 'balance' => $bal];
        })->values();

        return view('reports.daybook', compact('from', 'to', 'income', 'incomeTotals', 'expenses', 'expenseTotal', 'netBalance', 'closing'));
    }

    // P08 — Appointment List Report
    public function appointments(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->endOfMonth()->toDateString());
        $doctorId = $request->query('doctor_id');
        $status = $request->query('status');

        $query = Appointment::with(['patient', 'doctor', 'department'])
            ->whereBetween('appointment_date', [$from, $to]);
        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        $appointments = $query->orderBy('appointment_date')->orderBy('time')->get();

        $doctors = Doctor::orderBy('name')->get();
        $male = $appointments->filter(fn ($a) => $a->patient?->gender === 'male')->count();
        $female = $appointments->filter(fn ($a) => $a->patient?->gender === 'female')->count();

        return view('reports.appointments', compact('appointments', 'from', 'to', 'doctorId', 'status', 'doctors', 'male', 'female'));
    }

    // P17 — Monthly Attendance Sheet
    public function attendanceSheet(Request $request)
    {
        $month = $request->query('month', now()->month);
        $year = $request->query('year', now()->year);
        $deptId = $request->query('dept_id');
        $employeeId = $request->query('employee_id');

        $start = sprintf('%04d-%02d-01', $year, $month);
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $query = Employee::with('hrDepartment')->where('status', 'active');
        if ($deptId) {
            $query->where('hr_department_id', $deptId);
        }
        if ($employeeId) {
            $query->where('id', $employeeId);
        }
        $employees = $query->orderBy('name')->get();

        $attendances = Attendance::whereBetween('date', [$start, sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth)])
            ->get()
            ->groupBy(fn ($a) => $a->employee_id.'-'.Carbon::parse($a->date)->day);

        $departments = HrDepartment::orderBy('name')->get();
        $allEmployees = Employee::orderBy('name')->get(['id', 'name', 'employee_no']);

        return view('reports.attendance-sheet', compact('month', 'year', 'daysInMonth', 'employees', 'attendances', 'departments', 'allEmployees', 'deptId', 'employeeId', 'start'));
    }

    // Audit log viewer (P31)
    public function auditLog(Request $request)
    {
        $logs = AuditLog::with('user')->latest()->paginate(30);

        return view('reports.audit', compact('logs'));
    }
}
