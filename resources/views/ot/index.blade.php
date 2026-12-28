@extends('layouts.app')
@section('title', 'Operating Theater')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">Operating Theater</h2>
        <div class="muted">Surgical scheduling, pre-op safety checklists, anesthesia records &amp; intra-operative monitoring — {{ \Carbon\Carbon::parse($today)->format('l, d M Y') }}</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-outline" href="{{ route('ot.schedule') }}">📅 Surgery Schedule</a>
        <a class="btn btn-outline" href="{{ route('ot.report') }}">📊 Utilization Report</a>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="num">{{ $stats['cases_today'] }}</div><div class="lbl">Cases Today</div></div>
    <div class="stat"><div class="num" style="color:#dc2626">{{ $stats['in_ot'] }}</div><div class="lbl">In OT Now</div></div>
    <div class="stat"><div class="num" style="color:#16a34a">{{ $stats['completed'] }}</div><div class="lbl">Completed</div></div>
    <div class="stat"><div class="num" style="color:#64748b">{{ $stats['cancelled'] }}</div><div class="lbl">Cancelled</div></div>
    <div class="stat"><div class="num">{{ $stats['rooms_busy'] }}/{{ $stats['rooms'] }}</div><div class="lbl">Rooms In Use</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    @foreach($rooms as $room)
    @php $rs = $roomStatus[$room->id] ?? ['status' => 'available', 'in_use' => false, 'next' => null]; @endphp
    <div class="card" style="border-top:4px solid {{ $rs['status'] === 'in_use' ? '#dc2626' : ($rs['status'] === 'cleaning' ? '#f59e0b' : ($rs['status'] === 'scheduled' ? '#8b5cf6' : '#16a34a')) }}">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h3 style="margin:0">{{ $room->name }}</h3>
            <span class="badge {{ $rs['status'] === 'in_use' ? 'red' : ($rs['status'] === 'cleaning' ? 'amber' : ($rs['status'] === 'scheduled' ? 'blue' : 'green')) }}">{{ strtoupper(str_replace('_', ' ', $rs['status'])) }}</span>
        </div>
        <div class="muted" style="font-size:11px;margin-bottom:8px">{{ ucfirst($room->type) }} OT · {{ $room->surgeries_count }} case(s) today</div>
        @php $roomCases = $surgeries->where('ot_room_id', $room->id)->where('status', '!=', 'cancelled')->sortBy('scheduled_at'); @endphp
        @forelse($roomCases as $s)
        <a href="{{ route('ot.surgeries.show', $s) }}" style="display:block;text-decoration:none;color:inherit;border:1px solid var(--border);border-radius:8px;padding:10px;margin-bottom:8px">
            <div style="display:flex;justify-content:space-between;gap:8px">
                <strong>{{ $s->scheduled_at?->format('h:i A') }}</strong>
                <span class="badge {{ $s->status === 'completed' ? 'green' : ($s->status === 'cancelled' ? 'red' : ($s->status === 'in_ot' ? 'red' : 'blue')) }}">{{ strtoupper(str_replace('_', ' ', $s->status)) }}</span>
            </div>
            <div style="font-size:13px;margin-top:4px">{{ $s->patient->full_name ?? '—' }} <span class="muted">({{ $s->patient->patient_no ?? '' }})</span></div>
            <div class="muted" style="font-size:11px">{{ $s->procedure ?: $s->diagnosis ?: 'Surgery' }} · {{ $s->surgeon->name ?? '—' }} · {{ $s->duration_mins }} min</div>
            @if($s->checklistItems->count())
            <div style="font-size:11px;margin-top:4px">
                <div style="background:var(--border);border-radius:99px;height:6px;overflow:hidden"><div style="background:#16a34a;height:100%;width:{{ $s->checklistItems->where('is_done', true)->count() / max(1, $s->checklistItems->count()) * 100 }}%"></div></div>
                <span class="muted">Checklist {{ $s->checklistItems->where('is_done', true)->count() }}/{{ $s->checklistItems->count() }}</span>
            </div>
            @endif
        </a>
        @empty
        <div class="muted" style="font-size:12px;padding:8px 0">No cases scheduled.</div>
        @endforelse
        @if($rs['next'] && $rs['status'] !== 'available')
        <div class="muted" style="font-size:11px;margin-top:6px">Next: {{ $rs['next']->scheduled_at?->format('h:i A') }} — {{ $rs['next']->patient->full_name ?? '' }}</div>
        @endif
    </div>
    @endforeach

    <div class="card">
        <h3 style="margin-bottom:10px">Add OT Room</h3>
        <form method="POST" action="{{ route('ot.rooms.store') }}" style="display:grid;gap:8px">
            @csrf
            <input name="name" placeholder="Room name (e.g. OT-3) *" required>
            <input name="type" placeholder="Type (general, cardiac, ortho, obstetric…)">
            <button class="btn" type="submit">+ Add Room</button>
        </form>
        <hr style="border:none;border-top:1px solid var(--border);margin:14px 0">
        <h3 style="margin-bottom:8px">Upcoming (next 7+ days)</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>When</th><th>Patient</th><th>Room</th><th>Surgeon</th></tr></thead>
            <tbody>
            @forelse($upcoming as $s)
            <tr>
                <td><a href="{{ route('ot.surgeries.show', $s) }}">{{ $s->scheduled_at?->format('d M h:i A') }}</a></td>
                <td>{{ $s->patient->full_name ?? '—' }}</td>
                <td>{{ $s->otRoom->name ?? '—' }}</td>
                <td>{{ $s->surgeon->name ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted">Nothing scheduled ahead.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
