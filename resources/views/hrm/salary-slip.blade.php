<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Salary Slip — {{ $monthName }}</title>
<style>
    body { font-family: Arial, sans-serif; max-width:800px; margin:30px auto; color:#111; font-size:13px; }
    .head { display:flex; justify-content:space-between; border-bottom:3px solid #0f766e; padding-bottom:10px; }
    .hosp { font-size:16px; font-weight:700; }
    h2 { text-align:center; letter-spacing:3px; margin:16px 0; font-size:16px; }
    .emp { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; border:1px solid #999; padding:10px; margin:12px 0; }
    .emp div { font-size:12px; }
    .emp b { display:block; font-size:10px; color:#666; text-transform:uppercase; }
    .att { display:flex; gap:10px; border:1px solid #999; padding:10px; margin-bottom:12px; justify-content:space-around; text-align:center; }
    .att b { display:block; font-size:18px; }
    table { width:100%; border-collapse:collapse; }
    th, td { border:1px solid #999; padding:8px 10px; }
    th { background:#f0fdfa; }
    .num { text-align:right; }
    .gross td { font-weight:700; background:#f8fafc; }
    .net { text-align:center; font-size:18px; font-weight:700; margin:18px 0; padding:12px; background:#dcfce7; border-radius:8px; }
    .sign { display:flex; justify-content:space-between; margin-top:50px; }
    .sign div { text-align:center; width:220px; }
    .sign .line { border-top:1px solid #333; padding-top:6px; margin-top:50px; font-size:12px; }
    .no-print { text-align:center; margin-bottom:16px; }
    .no-print button { padding:8px 20px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; }
    @media print { .no-print { display:none; } body { margin:0; font-size:11px; } }
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()">Print Salary Slip</button></div>
<div class="head">
    <div>
        <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
        <div style="color:#555;font-size:11px">{{ \App\Models\Setting::get('hospital.address','') }}@if(\App\Models\Setting::get('hospital.phone')) · Tel: {{ \App\Models\Setting::get('hospital.phone') }}@endif</div>
    </div>
    <div style="text-align:right;font-size:11px">Payslip #SLP-{{ $payroll->id }}<br>{{ now()->format('d M Y') }}</div>
</div>
<h2>SALARY SLIP — {{ strtoupper($monthName) }}</h2>

<div class="emp">
    <div><b>Name</b>{{ $payroll->employee->name }}</div>
    <div><b>Employee ID</b>{{ $payroll->employee->employee_no }}</div>
    <div><b>Designation</b>{{ $payroll->employee->position }}</div>
    <div><b>Department</b>{{ $payroll->employee->hrDepartment->name ?? '—' }}</div>
    <div><b>Joined</b>{{ $payroll->employee->joining_date }}</div>
    <div><b>Status</b>{{ ucfirst($payroll->employee->status) }}</div>
    <div><b>Payment</b>Bank Transfer</div>
    <div><b>Payroll Status</b>{{ ucfirst($payroll->status) }}</div>
</div>

<div class="att">
    <div><b>{{ max(0, 26 - $absent - $leave) }}</b>Present Days</div>
    <div><b>{{ $absent }}</b>Absent Days</div>
    <div><b>{{ $leave }}</b>Leave Days</div>
    <div><b>{{ $present }}</b>Recorded</div>
</div>

<table>
    <tr><th>EARNINGS</th><th class="num">Amount</th><th>DEDUCTIONS</th><th class="num">Amount</th></tr>
    <tr>
        <td>Basic Salary</td><td class="num">{{ number_format($payroll->basic_salary,2) }}</td>
        <td>Absent Deduction</td><td class="num">{{ number_format($payroll->deductions * 0.5,2) }}</td>
    </tr>
    <tr>
        <td>Allowances (HRA, Medical, Transport, etc.)</td><td class="num">{{ number_format($payroll->allowances,2) }}</td>
        <td>Tax / PF / Other</td><td class="num">{{ number_format($payroll->deductions * 0.5,2) }}</td>
    </tr>
    <tr class="gross">
        <td>GROSS EARNINGS</td><td class="num">{{ number_format($payroll->basic_salary + $payroll->allowances,2) }}</td>
        <td>TOTAL DEDUCTIONS</td><td class="num">{{ number_format($payroll->deductions,2) }}</td>
    </tr>
</table>

<div class="net">NET PAY: {{ number_format($payroll->net_salary,2) }}</div>

<div class="sign">
    <div><div class="line">Prepared By<br>HR Department</div></div>
    <div><div class="line">Authorized By<br>{{ auth()->user()->name ?? 'Management' }}</div></div>
    <div><div class="line">Employee Signature<br>{{ $payroll->employee->name }}</div></div>
</div>
</body>
</html>
