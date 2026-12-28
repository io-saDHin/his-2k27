@extends('layouts.app')
@section('title', 'OT Utilization Report')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <h2 style="margin:0">OT Utilization Report</h2>
    <div style="display:flex;gap:8px;align-items:center">
        <a class="btn btn-outline btn-sm" href="{{ route('ot.index') }}">← OT Board</a>
        <form method="GET" style="display:flex;gap:6px;align-items:center">
            <input type="date" name="from" value="{{ $from }}">
            <span class="muted">to</span>
            <input type="date" name="to" value="{{ $to }}">
            <button class="btn btn-outline btn-sm" type="submit">Run</button>
        </form>
    </div>
</div>

<div class="stats" style="margin-top:14px">
    <div class="stat"><div class="num">{{ $totals['cases'] }}</div><div class="lbl">Cases ({{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }})</div></div>
    <div class="stat"><div class="num" style="color:#16a34a">{{ $totals['completed'] }}</div><div class="lbl">Completed</div></div>
    <div class="stat"><div class="num" style="color:#dc2626">{{ $totals['cancelled'] }}</div><div class="lbl">Cancelled</div></div>
    <div class="stat"><div class="num" style="color:#dc2626">{{ $totals['emergency'] }}</div><div class="lbl">Emergency Cases</div></div>
    <div class="stat"><div class="num">{{ $surgeries->sum('duration_mins') }}</div><div class="lbl">Scheduled Minutes</div></div>
</div>

<div class="card" style="margin-top:16px">
    <h3 style="margin-bottom:10px">Utilization by Room</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Room</th><th>Type</th><th>Cases</th><th>Completed</th><th>Cancelled</th><th>Scheduled Min</th><th>Utilization*</th></tr></thead>
        <tbody>
        @forelse($byRoom as $row)
        <tr>
            <td><b>{{ $row['room']->name ?? 'Unassigned' }}</b></td>
            <td>{{ ucfirst($row['room']->type ?? '—') }}</td>
            <td>{{ $row['cases'] }}</td>
            <td>{{ $row['completed'] }}</td>
            <td>{{ $row['cancelled'] }}</td>
            <td>{{ $row['scheduled_mins'] }}</td>
            <td>
                <div style="display:flex;align-items:center;gap:8px">
                    <div style="background:var(--border);border-radius:99px;height:8px;width:140px;overflow:hidden"><div style="background:{{ $row['utilization'] > 90 ? '#dc2626' : ($row['utilization'] > 70 ? '#f59e0b' : '#16a34a') }};height:100%;width:{{ min(100, $row['utilization']) }}%"></div></div>
                    <span>{{ $row['utilization'] }}%</span>
                </div>
            </td>
        </tr>
        @empty
        <tr><td colspan="7" class="muted">No room-assigned surgeries in this period.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <p class="muted" style="font-size:11px;margin-top:8px">* Utilization = scheduled minutes ÷ (8h workday × days in range), capped at 100%.</p>
</div>

<div class="card" style="margin-top:16px">
    <h3 style="margin-bottom:10px">All Cases in Period ({{ $surgeries->count() }})</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Surg. No</th><th>Patient</th><th>Procedure</th><th>Room</th><th>Surgeon</th><th>Priority</th><th>Status</th><th>Actual</th></tr></thead>
        <tbody>
        @forelse($surgeries as $s)
        <tr>
            <td>{{ $s->scheduled_at?->format('d M h:i A') }}</td>
            <td><a href="{{ route('ot.surgeries.show', $s) }}"><b>{{ $s->surgery_no }}</b></a></td>
            <td>{{ $s->patient->full_name ?? '—' }}</td>
            <td>{{ $s->procedure ?: $s->diagnosis ?: '—' }}</td>
            <td>{{ $s->otRoom->name ?? '—' }}</td>
            <td>{{ $s->surgeon->name ?? '—' }}</td>
            <td>{{ strtoupper($s->priority ?? 'elective') }}</td>
            <td>{{ ucfirst(str_replace('_', ' ', $s->status)) }}</td>
            <td class="muted" style="font-size:11px">
                @if($s->actual_start && $s->actual_end){{ $s->actual_start->format('H:i') }}–{{ $s->actual_end->format('H:i') }} ({{ $s->actual_start->diffInMinutes($s->actual_end) }}m)@else—@endif
            </td>
        </tr>
        @empty
        <tr><td colspan="9" class="muted">No surgeries in this period.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
