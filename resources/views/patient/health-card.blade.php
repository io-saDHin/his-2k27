<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Health Card — {{ $patient->full_name }}</title>
<style>
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family: Arial, sans-serif; background:#e5e7eb; padding:30px; }
    .toolbar { text-align:center; margin-bottom:20px; }
    .toolbar button, .toolbar a { padding:8px 16px; margin:0 4px; border:none; border-radius:6px; background:#0f766e; color:#fff; cursor:pointer; text-decoration:none; font-size:13px; }
    .cards { display:flex; flex-wrap:wrap; gap:24px; justify-content:center; }
    .card-wrap { background:#fff; border-radius:14px; padding:18px; box-shadow:0 4px 16px rgba(0,0,0,.12); }
    .hcard { width:340px; height:214px; border-radius:12px; overflow:hidden; position:relative; color:#fff; display:flex; }
    .hcard * { color:inherit; }
    .hcard .left { width:45%; padding:14px; display:flex; flex-direction:column; }
    .hcard .right { flex:1; padding:12px 14px; font-size:11px; background:rgba(255,255,255,.12); }
    .hcard h2 { font-size:15px; margin-bottom:2px; }
    .hcard .hosp { font-size:10px; opacity:.85; }
    .hcard .name { font-size:16px; font-weight:700; margin-top:8px; }
    .hcard .uhid { font-size:11px; font-family:monospace; background:rgba(0,0,0,.2); display:inline-block; padding:2px 8px; border-radius:4px; margin-top:6px; }
    .hcard .kv { display:flex; justify-content:space-between; margin-top:5px; }
    .hcard .kv b { font-weight:600; }
    .hcard .stripe { position:absolute; bottom:0; left:0; right:0; height:6px; background:rgba(255,255,255,.35); }
    .v1 { background:linear-gradient(135deg,#0f766e,#134e4a); }
    .v2 { background:linear-gradient(135deg,#7c3aed,#4c1d95); }
    .v3 { background:linear-gradient(135deg,#b45309,#78350f); }
    .v4 { background:linear-gradient(135deg,#1d4ed8,#1e3a8a); }
    .small { width:250px; height:160px; }
    .small .name { font-size:13px; margin-top:4px; }
    .small .kv { font-size:10px; margin-top:3px; }
    table.fm { width:100%; border-collapse:collapse; font-size:10px; margin-top:6px; }
    table.fm td, table.fm th { border:1px solid rgba(255,255,255,.4); padding:2px 4px; text-align:left; }
    table.fm th { background:rgba(0,0,0,.15); }
    .variant-label { text-align:center; font-size:12px; margin-top:8px; color:#374151; font-weight:600; }
    @media print { .toolbar { display:none; } body { background:#fff; padding:10px; } .card-wrap { box-shadow:none; border:1px solid #ddd; } .cards { gap:10px; } }
</style>
</head>
<body>
@php
    $age = $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age : '—';
    $regDate = $patient->created_at?->format('d M Y') ?? '—';
    $issueDate = now()->format('d M Y');
    $expiryDate = now()->addYear()->format('d M Y');
    $activeWard = $patient->admissions()->where('status','admitted')->with('ward','bed')->latest()->first();
    $wardNo = $activeWard?->ward?->name ?? '—';
    $bedNo = $activeWard?->bed?->bed_no ?? '—';
@endphp
<div class="toolbar">
    <button onclick="window.print()">Print</button>
    <a href="{{ route('patient.dashboard', $patient->id) }}">Back to Dashboard</a>
    @for($i=1;$i<=4;$i++)<a href="?variant={{ $i }}" style="{{ $variant===$i?'background:#111':'' }}">Variant {{ $i }}</a>@endfor
</div>
<div class="cards">
    {{-- Variant 1: Patient ID Card --}}
    <div class="card-wrap">
        <div class="hcard v1">
            <div class="left">
                <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
                <h2>PATIENT ID CARD</h2>
                <div class="name">{{ $patient->full_name }}</div>
                <span class="uhid">{{ $patient->patient_no }}</span>
            </div>
            <div class="right">
                <div class="kv"><span>Age/Sex</span><b>{{ $age }}/{{ strtoupper(substr($patient->gender,0,1)) }}</b></div>
                <div class="kv"><span>DOB</span><b>{{ $patient->dob }}</b></div>
                <div class="kv"><span>Blood</span><b>{{ $patient->blood_group ?? '—' }}</b></div>
                <div class="kv"><span>Mobile</span><b>{{ $patient->phone ?? '—' }}</b></div>
                <div class="kv"><span>Reg. Date</span><b>{{ $regDate }}</b></div>
                <div class="kv"><span>Ward/Bed</span><b>{{ $wardNo }} / {{ $bedNo }}</b></div>
            </div>
            <div class="stripe"></div>
        </div>
        <div class="variant-label">Variant 1 — Patient ID Card</div>
    </div>

    {{-- Variant 2: Membership Card --}}
    <div class="card-wrap">
        <div class="hcard v2 small">
            <div class="left">
                <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
                <h2>MEMBERSHIP</h2>
                <div class="name">{{ $patient->full_name }}</div>
                <span class="uhid">{{ $patient->patient_no }}</span>
            </div>
            <div class="right">
                <div class="kv"><span>Family #</span><b>{{ $patient->family_no ?? '—' }}</b></div>
                <div class="kv"><span>House #</span><b>{{ $patient->house_no ?? '—' }}</b></div>
                <div class="kv"><span>Address</span><b>{{ \Illuminate\Support\Str::limit($patient->address, 30) }}</b></div>
                <div class="kv"><span>Status</span><b style="color:#4ade80">● ACTIVE</b></div>
            </div>
            <div class="stripe"></div>
        </div>
        <div class="variant-label">Variant 2 — Membership Card (pocket)</div>
    </div>

    {{-- Variant 3 & 4: compact cards with family table --}}
    <div class="card-wrap" style="flex:1;min-width:300px">
        <div class="hcard v3" style="height:auto;min-height:214px">
            <div class="left">
                <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }} — FAMILY HEALTH CARD</div>
                <h2>{{ $patient->full_name }}</h2>
                <div class="name" style="font-size:13px">UHID: {{ $patient->patient_no }} · {{ $age }}Y/{{ strtoupper(substr($patient->gender,0,1)) }}</div>
                <div style="font-size:10px;margin-top:6px;opacity:.9">
                    {{ $patient->profession ?? '' }}<br>
                    {{ $patient->contact_name ?? '—' }}: {{ $patient->contact_number ?? $patient->phone ?? '—' }}<br>
                    {{ $patient->address ?? '' }}
                </div>
                <div class="kv" style="margin-top:8px"><span>Issue</span><b>{{ $issueDate }}</b></div>
                <div class="kv"><span>Expiry</span><b>{{ $expiryDate }}</b></div>
            </div>
        </div>
        <table class="fm" style="color:#111">
            <tr><th>SN</th><th>Name</th><th>UHID</th><th>Age/Sex</th><th>Occupation</th><th>Relation</th></tr>
            <tr>
                <td>1</td><td>{{ $patient->full_name }} (self)</td><td>{{ $patient->patient_no }}</td><td>{{ $age }}/{{ strtoupper(substr($patient->gender,0,1)) }}</td><td>{{ $patient->profession ?? '—' }}</td><td>Self</td>
            </tr>
            @foreach($patient->familyMembers->take(4) as $i => $f)
            <tr>
                <td>{{ $i + 2 }}</td><td>{{ $f->name }}</td><td>{{ $f->uhid ?? '—' }}</td><td>{{ $f->age ?? '—' }}/{{ strtoupper(substr($f->sex ?? 'u',0,1)) }}</td><td>{{ $f->occupation ?? '—' }}</td><td>{{ $f->relation ?? '—' }}</td>
            </tr>
            @endforeach
        </table>
        <div class="variant-label">Variant 3 — Family Health Card (A5 landscape)</div>
    </div>

    <div class="card-wrap">
        <div class="hcard v4 small" style="flex-direction:column">
            <div style="padding:10px 12px">
                <div class="hosp">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
                <h2 style="font-size:13px">PATIENT CARD</h2>
            </div>
            <div style="padding:8px 12px;font-size:10px;flex:1">
                <div class="kv"><span>Name</span><b>{{ \Illuminate\Support\Str::limit($patient->full_name, 22) }}</b></div>
                <div class="kv"><span>UHID</span><b>{{ $patient->patient_no }}</b></div>
                <div class="kv"><span>Age/Sex</span><b>{{ $age }}/{{ strtoupper(substr($patient->gender,0,1)) }}</b></div>
                <div class="kv"><span>Mobile</span><b>{{ $patient->phone ?? '—' }}</b></div>
                <div class="kv"><span>Valid</span><b>{{ $issueDate }} – {{ $expiryDate }}</b></div>
            </div>
            <div class="stripe"></div>
        </div>
        <div class="variant-label">Variant 4 — Pocket-size Card</div>
    </div>
</div>
</body>
</html>
