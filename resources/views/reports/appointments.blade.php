<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Appointment List Report</title>
<style>
    * { box-sizing:border-box; }
    body { font-family: 'Segoe UI', system-ui, Arial, sans-serif; max-width:1180px; margin:24px auto; color:#1e293b; font-size:12px; background:#f8fafc; }
    .sheet { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:26px 30px; box-shadow:0 1px 4px rgba(15,23,42,.06); }
    .head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px solid #0f766e; padding-bottom:14px; margin-bottom:16px; }
    .head h1 { font-size:19px; color:#0f766e; margin:0; letter-spacing:.5px; }
    .head .sub { color:#64748b; font-size:12px; margin-top:4px; }
    .head .meta { text-align:right; font-size:11px; color:#64748b; line-height:1.6; }
    .filters { display:flex; gap:8px; align-items:center; justify-content:center; flex-wrap:wrap; margin-bottom:14px; font-size:12px; color:#475569; }
    .filters input, .filters select { padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; background:#fff; }
    .filters button { padding:8px 20px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600; }
    .counters { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin:12px 0 16px; }
    .counters span { padding:7px 16px; border-radius:8px; background:#f0fdfa; border:1px solid #99f6e4; font-size:12px; color:#334155; }
    .counters b { color:#0f766e; }
    table { width:100%; border-collapse:collapse; }
    th, td { border-bottom:1px solid #e2e8f0; padding:8px 10px; text-align:left; vertical-align:top; }
    th { background:#f0fdfa; color:#475569; font-size:10px; text-transform:uppercase; letter-spacing:.05em; border-bottom:2px solid #99f6e4; white-space:nowrap; }
    tbody tr:hover { background:#f8fafc; }
    td small { color:#94a3b8; }
    .presc { padding:3px 9px; border-radius:99px; font-size:10px; font-weight:700; display:inline-block; }
    .p-pending { background:#fee2e2; color:#991b1b; }
    .p-done { background:#dcfce7; color:#166534; }
    .p-none { background:#fef3c7; color:#92400e; }
    .st { padding:3px 9px; border-radius:99px; font-size:10px; font-weight:700; display:inline-block; background:#e2e8f0; color:#334155; }
    .st-scheduled { background:#dbeafe; color:#1e40af; }
    .st-completed { background:#dcfce7; color:#166534; }
    .st-cancelled, .st-no_show { background:#fee2e2; color:#991b1b; }
    .note { color:#94a3b8; font-size:11px; margin-top:14px; text-align:center; }
    .no-print { text-align:center; margin-bottom:16px; }
    .no-print button, .no-print a { padding:9px 22px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block; }
    .no-print a { background:#fff; color:#0f766e; border:1px solid #0f766e; margin-left:8px; }
    @media print { body { background:#fff; margin:0; } .sheet { border:none; box-shadow:none; padding:0; } .no-print,.filters { display:none; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">🖨 Print Report</button>
    <a href="{{ url()->previous() ?: '/' }}">← Back</a>
</div>
<div class="sheet">
    <div class="head">
        <div>
            <h1>APPOINTMENT LIST</h1>
            <div class="sub">{{ $from }} → {{ $to }}@if($status) · Status: {{ ucfirst(str_replace('_',' ',$status)) }}@endif</div>
        </div>
        <div class="meta">
            {{ \App\Models\Setting::get('hospital.name','Hospital') }}<br>
            {{ \App\Models\Setting::get('hospital.address','') }}<br>
            Printed: {{ now()->format('d M Y H:i') }}<br>
            By: {{ auth()->user()->name ?? 'Admin' }}
        </div>
    </div>
    <form class="filters" method="GET">
        From <input type="date" name="from" value="{{ $from }}">
        To <input type="date" name="to" value="{{ $to }}">
        Consultant <select name="doctor_id"><option value="">All</option>
            @foreach($doctors as $d)<option value="{{ $d->id }}" {{ $doctorId == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>@endforeach
        </select>
        Status <select name="status"><option value="">All</option>
            @foreach(['scheduled','completed','cancelled','no_show'] as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach
        </select>
        <button type="submit">Apply</button>
    </form>
    <div class="counters">
        <span>Total: <b>{{ $appointments->count() }}</b></span>
        <span>Male: <b>{{ $male }}</b></span>
        <span>Female: <b>{{ $female }}</b></span>
        <span>Scheduled: <b>{{ $appointments->where('status','scheduled')->count() }}</b></span>
        <span>Completed: <b>{{ $appointments->where('status','completed')->count() }}</b></span>
        <span>Cancelled/No-show: <b>{{ $appointments->whereIn('status',['cancelled','no_show'])->count() }}</b></span>
    </div>
    <table>
        <thead><tr><th>SN</th><th>Patient (UHID)</th><th>Age/Sex</th><th>Serial</th><th>Contact</th><th>Mobile</th><th>Prescription</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($appointments as $i => $a)
        @php
            $p = $a->patient;
            $age = $p?->dob ? \Carbon\Carbon::parse($p->dob)->age : '—';
            $hasRx = $p ? \App\Models\Visit::where('patient_id', $p->id)->whereNotNull('prescription')->where('prescription','!=','')->exists() : false;
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><b>{{ $p->full_name ?? '—' }}</b><br><small>{{ $p->patient_no ?? '' }}</small></td>
            <td>{{ $age }}/{{ strtoupper(substr($p->gender ?? 'u',0,1)) }}</td>
            <td>{{ $p ? (\App\Models\OpdToken::where('patient_id', $p->id)->where('doctor_id', $a->doctor_id)->whereDate('date', $a->appointment_date)->value('token_no') ?? '—') : '—' }}</td>
            <td>{{ $p->contact_name ?? $p->emergency_contact ?? '—' }}</td>
            <td>{{ $p->phone ?? '—' }}</td>
            <td><span class="presc {{ $hasRx ? 'p-done' : ($a->status === 'completed' ? 'p-none' : 'p-pending') }}">{{ $hasRx ? 'Prescribed' : ($a->status === 'completed' ? 'Unprescribed' : 'Pending') }}</span></td>
            <td>{{ \Carbon\Carbon::parse($a->appointment_date)->format('d M Y') }}</td>
            <td>{{ $a->time ?? '—' }}</td>
            <td><span class="st st-{{ $a->status }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @if($appointments->isEmpty())<p class="note">No appointments in this period.</p>@endif
</div>
</body>
</html>
