<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Monthly Attendance Sheet — {{ \Carbon\Carbon::create($year,$month,1)->format('F Y') }}</title>
<style>
    body { font-family: Arial, sans-serif; margin:20px; font-size:10px; }
    h1 { text-align:center; font-size:16px; }
    .filters { text-align:center; margin:12px 0; }
    .filters select, .filters input { padding:5px; margin:0 3px; font-size:12px; }
    .filters button { padding:6px 14px; background:#0f766e; color:#fff; border:none; border-radius:4px; cursor:pointer; }
    table { border-collapse:collapse; width:100%; }
    th, td { border:1px solid #999; padding:3px 5px; text-align:center; min-width:24px; }
    th { background:#f0fdfa; position:sticky; top:0; }
    td.emp { text-align:left; min-width:140px; font-weight:600; }
    td.sum { font-weight:700; background:#f8fafc; }
    .c-P { background:#dcfce7; color:#166534; }
    .c-A { background:#fee2e2; color:#991b1b; }
    .c-L { background:#fef9c3; color:#854d0e; }
    .c-LV { background:#dbeafe; color:#1e40af; }
    .c-WK { background:#fff; color:#94a3b8; }
    .c-H { background:#ffedd5; color:#9a3412; }
    .c-HD { background:#ede9fe; color:#5b21b6; }
    .no-print { text-align:center; margin-bottom:12px; }
    .no-print button, .no-print a { padding:7px 16px; margin:0 3px; border:none; border-radius:5px; background:#0f766e; color:#fff; cursor:pointer; text-decoration:none; font-size:12px; }
    @media print { .no-print,.filters { display:none; } body { margin:0; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">Print</button>
    <a href="javascript:window.print()">PDF (print dialog)</a>
</div>
<h1>MONTHLY ATTENDANCE SHEET — {{ \Carbon\Carbon::create($year,$month,1)->format('F Y') }}</h1>
<form class="filters" method="GET">
    Month <select name="month">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" {{ $month==$m?'selected':'' }}>{{ \Carbon\Carbon::create(null,$m,1)->format('F') }}</option>@endfor</select>
    Year <input type="number" name="year" value="{{ $year }}" style="width:70px">
    Dept <select name="dept_id"><option value="">All</option>@foreach($departments as $d)<option value="{{ $d->id }}" {{ $deptId==$d->id?'selected':'' }}>{{ $d->name }}</option>@endforeach</select>
    Employee <select name="employee_id"><option value="">All</option>@foreach($allEmployees as $e)<option value="{{ $e->id }}" {{ $employeeId==$e->id?'selected':'' }}>{{ $e->name }}</option>@endforeach</select>
    <button type="submit">Apply</button>
</form>
<table>
    <tr>
        <th>Employee</th><th>Dept</th>
        @for($d=1;$d<=$daysInMonth;$d++)<th>{{ $d }}</th>@endfor
        <th>P</th><th>A</th><th>L</th><th>LV</th><th>WK</th><th>HD</th>
    </tr>
    @foreach($employees as $emp)
    @php
        $row = [];
        for ($d=1;$d<=$daysInMonth;$d++) { $row[$d] = null; }
        $counts = ['P'=>0,'A'=>0,'L'=>0,'LV'=>0,'WK'=>0,'H'=>0,'HD'=>0];
        foreach ($attendances as $key => $group) {
            [$eid, $day] = explode('-', $key);
            if ((int)$eid === $emp->id && isset($row[(int)$day])) {
                $row[(int)$day] = $group->first();
            }
        }
    @endphp
    <tr>
        <td class="emp">{{ $emp->name }}<br><small style="font-weight:400;color:#666">{{ $emp->employee_no }}</small></td>
        <td>{{ $emp->hrDepartment->name ?? '—' }}</td>
        @for($d=1;$d<=$daysInMonth;$d++)
            @php
                $a = $row[$d];
                $code = '—'; $cls = '';
                if ($a) {
                    $s = $a->status;
                    $code = match($s) { 'present'=>'P', 'absent'=>'A', 'late'=>'L', 'leave'=>'LV', 'half_day'=>'HD', 'holiday'=>'H', 'weekend'=>'WK', default=>'P' };
                    $cls = 'c-'.$code;
                    if (isset($counts[$code])) $counts[$code]++;
                } else {
                    // weekends: Sat/Sun = WK
                    $dow = \Carbon\Carbon::create($year,$month,$d)->dayOfWeek;
                    if ($dow === 0 || $dow === 6) { $code = 'WK'; $cls = 'c-WK'; $counts['WK']++; }
                }
            @endphp
            <td class="{{ $cls }}" @if($a && $a->check_in) title="In: {{ $a->check_in }} Out: {{ $a->check_out ?? '—' }}" @endif>{{ $code }}</td>
        @endfor
        <td class="sum">{{ $counts['P'] }}</td><td class="sum">{{ $counts['A'] }}</td><td class="sum">{{ $counts['L'] }}</td>
        <td class="sum">{{ $counts['LV'] }}</td><td class="sum">{{ $counts['WK'] }}</td><td class="sum">{{ $counts['HD'] }}</td>
    </tr>
    @endforeach
</table>
<p style="margin-top:10px;font-size:11px;color:#555">P=Present · A=Absent · L=Late · LV=Leave · WK=Weekly Off · H=Holiday · HD=Half Day · —=No record</p>
</body>
</html>
