<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Report {{ $labOrder->order_no }}</title>
<style>
body{font-family:system-ui,sans-serif;max-width:800px;margin:24px auto;padding:0 16px;color:#111}
h1{font-size:20px}.muted{color:#666;font-size:13px}
table{width:100%;border-collapse:collapse;margin-top:12px;font-size:14px}
th,td{border:1px solid #ccc;padding:8px;text-align:left}
th{background:#f0f4f8}.h{color:#b45309;font-weight:700}.l{color:#1d4ed8;font-weight:700}.n{color:#166534}
.head{border-bottom:3px solid #0e6ba8;padding-bottom:10px;margin-bottom:14px}
@media print{.no-print{display:none}body{margin:0}}
</style></head><body>
<div class="head"><h1>{{ \App\Models\Setting::get('hospital.name','Hospital') }}</h1>
<div class="muted">{{ \App\Models\Setting::get('hospital.address','') }}@if(\App\Models\Setting::get('hospital.phone')) · Tel: {{ \App\Models\Setting::get('hospital.phone') }}@endif</div>
<div class="muted" style="margin-top:4px">LABORATORY REPORT · Order: <b>{{ $labOrder->order_no }}</b> · Date: {{ $labOrder->order_date->format('d M Y') }} · Status: {{ str_replace('_',' ',$labOrder->status) }}</div></div>
<p><b>Patient:</b> {{ $labOrder->patient->full_name }} ({{ $labOrder->patient->patient_no }})
&nbsp;·&nbsp;<b>Doctor:</b> Dr. {{ $labOrder->doctor->name ?? '—' }}{{ $labOrder->doctor?->department ? ' — '.$labOrder->doctor->department->name : '' }}</p>
<table><tr><th>Test</th><th>Result</th><th>Unit</th><th>Reference</th><th>Flag</th></tr>
@foreach($labOrder->results as $r)
<tr>
 <td>{{ $r->labTest->name ?? 'Test #'.$r->lab_test_id }}</td>
 <td><b>{{ $r->result_value ?? '—' }}</b></td>
 <td>{{ $r->unit ?? $r->labTest->unit ?? '' }}</td>
 <td>{{ $r->normal_range ?? '—' }}</td>
 <td>@php $f = strtolower((string)$r->remarks); @endphp
  @if(str_contains($f,'high')||str_contains($f,'h'))<span class="h">HIGH</span>
  @elseif(str_contains($f,'low')||str_contains($f,'l'))<span class="l">LOW</span>
  @else<span class="n">OK</span>@endif</td>
</tr>
@endforeach
</table>
@if($labOrder->notes)<p class="muted">Notes: {{ $labOrder->notes }}</p>@endif
<p class="muted" style="margin-top:24px">Verified electronically · {{ now()->format('d M Y h:i A') }} · This is a computer-generated report.</p>
<div class="no-print" style="margin-top:16px"><button onclick="window.print()">Print / Save PDF</button> <a href="{{ route('portal.reports') }}">← Back</a></div>
</body></html>
