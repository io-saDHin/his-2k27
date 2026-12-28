<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use Carbon\Carbon;

class SalarySlipController extends Controller
{
    // P19 — printable salary slip
    public function slip(int $id)
    {
        $payroll = Payroll::with('employee.hrDepartment')->findOrFail($id);
        $monthName = Carbon::create($payroll->year, $payroll->month, 1)->format('F Y');

        $attendance = $payroll->employee->attendances()
            ->whereMonth('date', $payroll->month)->whereYear('date', $payroll->year)
            ->get();

        $present = $attendance->where('status', 'present')->count();
        $absent = $attendance->where('status', 'absent')->count();
        $leave = $attendance->whereIn('status', ['leave', 'half_day'])->count();

        return view('hrm.salary-slip', compact('payroll', 'monthName', 'present', 'absent', 'leave'));
    }
}
