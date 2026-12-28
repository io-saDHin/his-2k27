<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Monthly Roster — {{ $weekStart->format('M Y') }}</title>
<style>
body{font-family:system-ui,sans-serif;padding:20px;color:#111}
h1{font-size:18px;margin-bottom:4px}h2{font-size:14px;color:#555;font-weight:400;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:12px}
th,td{border:1px solid #999;padding:6px;text-align:left}
th{background:#eee}.muted{color:#666}
@media print{.no-print{display:none}body{padding:0}}
</style></head><body>
<h1>Doctor Roster — {{ now()->format('F Y') }}</h1>
<h2>Generated {{ now()->format('d M Y h:i A') }} · Weekly schedule (recurring)</h2>
<table>
<tr><th>Doctor</th><th>Specialization</th><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr>
@foreach($doctors as $doc)
@php $entries = ($schedules[$doc->id] ?? collect())->groupBy('day_of_week'); @endphp
<tr>
 <td><b>{{ $doc->name }}</b></td><td>{{ $doc->specialization }}</td>
 @for($i=0;$i<7;$i++)
 <td style="vertical-align:top">
  @foreach(($entries[$i] ?? []) as $s)
   <div>{{ $s->shift->name ?? ($s->start_time ? "{$s->start_time}–{$s->end_time}" : 'On duty') }}{{ $s->room ? ' · '.$s->room : '' }}</div>
  @endforeach
 </td>
 @endfor
</tr>
@endforeach
</table>
<div class="no-print" style="margin-top:14px"><button onclick="window.print()">Print</button></div>
</body></html>
