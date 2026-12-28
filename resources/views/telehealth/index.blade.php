@extends('layouts.app')
@section('title', 'Telehealth & Virtual Consult')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">Telehealth &amp; Virtual Consult</h2>
        <div class="muted">Remote follow-ups and video consultations — {{ \Carbon\Carbon::parse($today ?? today())->format('l, d M Y') }}</div>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn btn-outline" href="{{ route('telehealth.schedule') }}">📅 Schedule Session</a>
    </div>
</div>

<div class="stats" style="margin-top:14px">
    <div class="stat"><div class="num">{{ $stats['today'] }}</div><div class="lbl">Sessions Today</div></div>
    <div class="stat"><div class="num" style="color:#16a34a">{{ $stats['in_progress'] }}</div><div class="lbl">In Progress</div></div>
    <div class="stat"><div class="num" style="color:#0ea5e9">{{ $stats['completed'] }}</div><div class="lbl">Completed Today</div></div>
    <div class="stat"><div class="num" style="color:#8b5cf6">{{ $stats['upcoming'] }}</div><div class="lbl">Upcoming Booked</div></div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(300px,1fr);gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:10px">Today's Sessions ({{ $sessions->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Time</th><th>Session</th><th>Patient</th><th>Doctor</th><th>Type</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($sessions as $s)
            <tr>
                <td>{{ $s->scheduled_at?->format('h:i A') }}</td>
                <td><b>{{ $s->session_no }}</b><br><span class="muted" style="font-size:11px">{{ $s->reason ?: '' }}</span></td>
                <td>{{ $s->patient->full_name ?? '—' }}<br><span class="muted" style="font-size:11px">{{ $s->patient->phone ?? '' }}</span></td>
                <td>{{ $s->doctor->name ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $s->type)) }}</td>
                <td><span class="badge {{ $s->status === 'completed' ? 'green' : ($s->status === 'in_progress' ? 'red' : ($s->status === 'cancelled' || $s->status === 'no_show' ? 'red' : 'blue')) }}">{{ strtoupper(str_replace('_', ' ', $s->status)) }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('telehealth.show', $s) }}">Open</a></td>
            </tr>
            @empty
            <tr><td colspan="7" class="muted">No tele-consults scheduled today.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Upcoming Sessions</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>When</th><th>Patient</th><th>Doctor</th></tr></thead>
            <tbody>
            @forelse($upcoming as $s)
            <tr>
                <td><a href="{{ route('telehealth.show', $s) }}">{{ $s->scheduled_at?->format('d M h:i A') }}</a></td>
                <td>{{ $s->patient->full_name ?? '—' }}</td>
                <td>{{ $s->doctor->name ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="3" class="muted">Nothing booked ahead.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="muted" style="font-size:11px;margin-top:10px">Video rooms open from each session's page once it is in progress. Meeting links can be pasted into the session for external providers.</p>
    </div>
</div>
@endsection
