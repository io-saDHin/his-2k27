@extends('layouts.app')
@section('title', 'Emergency')
@section('content')
@php
    $waiting = $tokens->where('status', 'waiting')->count();
    $active  = $tokens->whereIn('status', ['called', 'with_doctor', 'in_consultation'])->count();
    $done    = $tokens->where('status', 'done')->count();
@endphp

<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#dc2626,#b91c1c);border:none">
    <div>
        <h2 style="margin:0;color:#fff">🚑 Emergency Department</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">Triage & rapid registration · {{ now()->format('l, d F Y') }}</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" style="background:#fff;color:#b91c1c" href="{{ route('billing.create') }}">+ New Invoice</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('his.index','opd_tokens') }}">OPD Tokens</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('ot.schedule') }}">OT Schedule</a>
    </div>
</div>

<div class="stats">
    <div class="stat" style="border-left:4px solid #dc2626"><div class="num" style="color:#dc2626">{{ $tokens->count() }}</div><div class="lbl">ER Cases Today</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $waiting }}</div><div class="lbl">Waiting</div></div>
    <div class="stat" style="border-left:4px solid #3b82f6"><div class="num" style="color:#3b82f6">{{ $active }}</div><div class="lbl">In Consultation</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">{{ $done }}</div><div class="lbl">Completed</div></div>
    <div class="stat" style="border-left:4px solid #7c3aed"><div class="num" style="color:#7c3aed">{{ $surgeries->count() }}</div><div class="lbl">Emergency Surgeries</div></div>
    <div class="stat" style="border-left:4px solid #ef4444"><div class="num" style="color:#ef4444">{{ $unbilled }}</div><div class="lbl">Unpaid Invoices</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px">
    <div class="card">
        <h3>⚡ Quick Emergency Registration</h3>
        <form method="POST" action="{{ route('emergency.store') }}" class="form-grid">
            @csrf
            <div class="field"><label>Patient Name *</label><input name="patient_name" required></div>
            <div class="field"><label>Phone</label><input name="phone"></div>
            <div class="field"><label>Doctor ID (optional)</label><input name="doctor_id" type="number"></div>
            <div class="field"><label>Reason / Complaint</label><input name="reason"></div>
            <div class="field" style="grid-column:1/-1"><button class="btn" style="background:#dc2626;width:100%">Register &amp; Bill →</button></div>
        </form>
        <p class="muted" style="font-size:11px;margin-top:8px">Creates an ER-#### OPD token flagged emergency and opens a new OPD invoice for the patient.</p>
    </div>

    <div class="card">
        <h3>🚨 Emergency Tokens Today <span class="badge red">{{ $tokens->count() }}</span></h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Token</th><th>Patient</th><th>Doctor</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($tokens as $t)
                <tr>
                    <td><strong>{{ $t->token_no }}</strong></td>
                    <td>{{ $t->patient->full_name ?? '—' }}<br><span class="muted">{{ $t->patient->phone ?? '' }}</span></td>
                    <td>{{ $t->doctor->name ?? '—' }}</td>
                    <td><span class="badge {{ $t->status === 'done' ? 'green' : ($t->status === 'waiting' ? 'amber' : 'blue') }}">{{ ucfirst(str_replace('_',' ',$t->status)) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:20px">No emergency cases today.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h3>🏥 Emergency Surgeries <span class="badge blue">{{ $surgeries->count() }}</span></h3>
        <div class="table-wrap"><table>
            <thead><tr><th>No</th><th>Patient</th><th>OT Room</th><th>Scheduled</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($surgeries as $s)
                <tr>
                    <td><strong>{{ $s->surgery_no }}</strong></td>
                    <td>{{ $s->patient->full_name ?? '—' }}</td>
                    <td>{{ $s->otRoom->name ?? '—' }}</td>
                    <td>{{ $s->scheduled_at?->format('d M h:i A') }}</td>
                    <td><span class="badge {{ $s->status === 'in_progress' ? 'red' : 'amber' }}">{{ ucfirst(str_replace('_',' ',$s->status)) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">No emergency surgeries scheduled.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="muted" style="margin-top:10px;font-size:12px">Unpaid invoices overall: {{ $unbilled }} — <a href="{{ route('billing.due') }}">view dues</a></p>
    </div>
</div>
@endsection
