@extends('layouts.app')
@section('title', 'EMR — OPD Queue')
@section('content')
@php $userName = auth()->user()->name ?? 'Doctor'; @endphp

<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#0f766e,#115e59);border:none">
    <div>
        <h2 style="margin:0;color:#fff">OPD Consultation Queue 🩺</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ $today->format('l, d F Y') }} · {{ $userName }} — live token board</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" style="background:#fff;color:#115e59" href="{{ route('his.index','patients') }}">+ New Visit</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('emr.templates') }}">Templates</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('his.index','opd_tokens') }}">OPD Tokens</a>
    </div>
</div>
@if(session('saved'))<div class="alert success">{{ session('saved') }}</div>@endif

<div class="stats">
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $stats['waiting'] }}</div><div class="lbl">Waiting / Called</div></div>
    <div class="stat" style="border-left:4px solid #3b82f6"><div class="num" style="color:#3b82f6">{{ $stats['in_consultation'] }}</div><div class="lbl">In Consultation</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">{{ $stats['done'] }}</div><div class="lbl">Done Today</div></div>
    <div class="stat" style="border-left:4px solid #0f766e"><div class="num" style="color:#0f766e">{{ $stats['today'] }}</div><div class="lbl">Visits Today</div></div>
    <div class="stat" style="border-left:4px solid #8b5cf6"><div class="num" style="color:#8b5cf6">{{ $stats['week'] }}</div><div class="lbl">This Week</div></div>
    <div class="stat" style="border-left:4px solid #0ea5e9"><div class="num" style="color:#0ea5e9">{{ $stats['month'] }}</div><div class="lbl">This Month</div></div>
    <div class="stat" style="border-left:4px solid #64748b"><div class="num" style="color:#64748b">{{ $stats['avg_minutes'] ?? '—' }}</div><div class="lbl">Avg Consult (min)</div></div>
</div>

<div class="card">
    <h3>Today's Queue <span class="muted" style="font-weight:400;font-size:12px">({{ $queue->count() }} patients)</span></h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Token</th><th>Patient</th><th>Doctor</th><th>Type</th><th>Status</th><th>Visit</th><th></th></tr></thead>
        <tbody>
            @forelse($queue as $row)
            @php $t = $row['token']; $v = $row['visit']; @endphp
            <tr>
                <td><strong>#{{ $t->token_no }}</strong>@if($t->emergency)<span class="badge red">EMERGENCY</span>@endif</td>
                <td>{{ $t->patient->full_name }}<div class="muted">{{ $t->patient->patient_no }}</div></td>
                <td>{{ $t->doctor->name ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_',' ',$t->type)) }}</td>
                <td>
                    @if($v)
                        <span class="badge {{ $v->queue_status === 'done' ? 'green' : 'amber' }}">{{ str_replace('_',' ',$v->queue_status) }}</span>
                    @else
                        <span class="badge {{ $t->status === 'done' ? 'green' : ($t->status === 'waiting' ? 'blue' : 'amber') }}">{{ str_replace('_',' ',$t->status) }}</span>
                    @endif
                </td>
                <td class="muted">{{ $v?->visit_date->format('d M') }}</td>
                <td style="white-space:nowrap">
                    @if($v)
                        <a class="btn btn-outline btn-sm" href="{{ route('emr.form', $v) }}">{{ $v->queue_status === 'done' ? 'View' : 'Open' }}</a>
                        <a class="btn btn-outline btn-sm" href="{{ route('emr.print', $v) }}" target="_blank">Rx</a>
                    @else
                        <form method="POST" action="{{ route('emr.start', $t) }}" style="display:inline">@csrf
                            <button class="btn btn-primary btn-sm" type="submit">Start Consult</button>
                        </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No OPD tokens today.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:12px">Quick Actions</h3>
        <div class="module-grid">
            @foreach([
                ['emr.templates', 'Templates', 'TP', '#7c3aed'],
                ['roster.index', 'Doctor Roster', 'RS', '#3b82f6'],
                ['his.index', 'All Patients', 'PT', '#0ea5e9'],
            ] as [$r, $label, $ic, $color])
            @php $href = $r === 'his.index' ? route('his.index', 'patients') : route($r); @endphp
            <a class="module-tile" href="{{ $href }}">
                <span class="module-ic" style="background:{{ $color }}">{{ $ic }}</span>
                <span class="module-name">{{ $label }}</span>
            </a>
            @endforeach
            <a class="module-tile" href="{{ route('his.index', 'opd_tokens') }}">
                <span class="module-ic" style="background:#f59e0b">TK</span>
                <span class="module-name">OPD Tokens</span>
            </a>
        </div>
    </div>
    <div class="card">
        <h3 style="margin-bottom:12px">Recent Templates</h3>
        @forelse($templates as $t)
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                <span>{{ $t->name }}</span><span class="badge blue">{{ $t->items_count }} meds</span>
            </div>
        @empty
            <p class="muted">No templates yet — save one from any EMR form.</p>
        @endforelse
    </div>
</div>
@endsection
