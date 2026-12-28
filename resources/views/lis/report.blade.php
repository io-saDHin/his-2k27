<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Lab Report — {{ $order->order_no }}</title>
<style>
    body { font-family: Arial, sans-serif; max-width:800px; margin:30px auto; color:#111; font-size:13px; }
    .head { display:flex; justify-content:space-between; border-bottom:3px solid #0f766e; padding-bottom:12px; }
    h1 { font-size:18px; color:#0f766e; }
    .hosp { font-size:15px; font-weight:700; }
    .info { display:grid; grid-template-columns:1fr 1fr; gap:4px 30px; margin:16px 0; font-size:12px; }
    .info b { color:#555; font-weight:600; }
    table { width:100%; border-collapse:collapse; margin-top:10px; }
    th, td { border:1px solid #999; padding:8px 10px; text-align:left; }
    th { background:#f0fdfa; }
    .flag-high { color:#dc2626; font-weight:700; }
    .flag-low { color:#2563eb; font-weight:700; }
    .flag-normal { color:#166534; }
    .sign { display:flex; justify-content:space-between; margin-top:60px; }
    .sign div { text-align:center; width:220px; }
    .sign .line { border-top:1px solid #333; padding-top:6px; margin-top:50px; font-size:12px; }
    .status { display:inline-block; padding:4px 14px; border-radius:6px; font-weight:700; font-size:12px; }
    .s-verified { background:#dcfce7; color:#166534; }
    .s-pending { background:#fef3c7; color:#92400e; }
    .no-print { text-align:center; margin-bottom:16px; }
    .no-print button { padding:8px 20px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; }
    @media print { .no-print { display:none; } body { margin:0; font-size:11px; } }
</style>
</head>
<body>
<div class="no-print">
    <span class="status {{ $reportStatus === 'delivered' ? 's-verified' : ($reportStatus === 'verified' ? 's-verified' : 's-pending') }}" style="margin-right:10px">{{ strtoupper($reportStatus) }}</span>
    <button onclick="window.print()">Print Report</button>
    @if($reportStatus !== 'verified' && $reportStatus !== 'delivered')
    <form method="POST" action="{{ route('lab.verify', $order->id) }}" style="display:inline">@csrf
        <button type="submit" style="background:#2563eb">Verify (Pathologist)</button>
    </form>
    @endif
    @if($reportStatus === 'verified')
    <form method="POST" action="{{ route('lab.deliver', $order->id) }}" style="display:inline">@csrf
        <button type="submit" style="background:#16a34a">Deliver + SMS Patient</button>
    </form>
    @endif
</div>
<div class="head">
    <div>
        <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
        <div style="color:#555;font-size:12px">Laboratory Medicine — {{ $order->doctor?->department?->name ?? 'Department of Laboratory' }}</div>
    </div>
    <div style="text-align:right;font-size:12px">
        <strong>LAB REPORT</strong><br>
        Order: {{ $order->order_no }}<br>
        Report printed: {{ now()->format('d M Y H:i') }}
    </div>
</div>

<div class="info">
    <div><b>Patient:</b> {{ $order->patient->full_name ?? '—' }} ({{ $order->patient->patient_no ?? '—' }})</div>
    <div><b>Age/Sex:</b> {{ $order->patient?->dob ? \Carbon\Carbon::parse($order->patient->dob)->age : '—' }} / {{ strtoupper(substr($order->patient->gender ?? 'u',0,1)) }}</div>
    <div><b>DOB:</b> {{ $order->patient->dob ?? '—' }}</div>
    <div><b>Referred Doctor:</b> {{ $order->doctor->name ?? '—' }} ({{ $order->doctor?->specialization ?? '' }})</div>
    <div><b>Sample Collected:</b> {{ $order->order_date }}</div>
    <div><b>Report Status:</b> <span class="status {{ $reportStatus === 'delivered' || $reportStatus === 'verified' ? 's-verified' : 's-pending' }}">{{ strtoupper($reportStatus) }}</span></div>
</div>

<table>
    <tr><th>#</th><th>Test Name</th><th>Result</th><th>Unit</th><th>Reference Range</th><th>Flag</th></tr>
    @php $i = 1; @endphp
    @forelse($results as $r)
    @php
        // flag stored by analyzer sync in remarks, else compare value to range
        $flag = 'pending';
        if ($r->remarks && preg_match('/flag:(\w+)/', $r->remarks, $fm)) {
            $flag = $fm[1];
        } elseif ($r->result_value !== null && $r->result_value !== '') {
            $v = (float) $r->result_value;
            $nr = (string) $r->normal_range;
            if (str_contains($nr, '-')) {
                [$lo, $hi] = array_map('floatval', explode('-', $nr, 2));
                $flag = $v > $hi ? 'high' : ($v < $lo ? 'low' : 'normal');
            } elseif (str_starts_with($nr, '<')) {
                $flag = $v > (float) substr($nr, 1) ? 'high' : 'normal';
            } elseif (str_starts_with($nr, '>')) {
                $flag = $v < (float) substr($nr, 1) ? 'low' : 'normal';
            } else {
                $flag = 'normal';
            }
        }
        $cls = $flag === 'high' ? 'flag-high' : ($flag === 'low' ? 'flag-low' : ($flag === 'normal' ? 'flag-normal' : ''));
    @endphp
    <tr>
        <td>{{ $i++ }}</td>
        <td>{{ $r->labTest->name ?? 'Test #'.$r->lab_test_id }}</td>
        <td class="{{ $cls }}">{{ $r->result_value ?? 'Pending' }}</td>
        <td>{{ $r->unit }}</td>
        <td>{{ $r->normal_range }}</td>
        <td class="{{ $cls }}">{{ $flag === 'pending' ? '—' : strtoupper($flag) }}</td>
    </tr>
    @empty
        @foreach($testNames as $t)
        <tr><td>{{ $i++ }}</td><td>{{ $t }}</td><td colspan="4" style="color:#999">Awaiting result…</td></tr>
        @endforeach
    @endforelse
</table>

@if($order->notes)<p style="margin-top:12px"><b>Notes:</b> {{ $order->notes }}</p>@endif

<div class="sign">
    <div><div class="line">Lab Technician<br>{{ $results->first()?->tested_by ?? '—' }}</div></div>
    <div><div class="line">Pathologist (Digital Signature)<br>Verified: {{ $results->where('status','verified')->isNotEmpty() ? 'YES' : 'PENDING' }}</div></div>
    <div><div class="line">{{ auth()->user()->name ?? 'Admin' }}<br>Printed {{ now()->format('d M Y') }}</div></div>
</div>
</body>
</html>
