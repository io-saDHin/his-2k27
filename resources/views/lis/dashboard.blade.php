@extends('layouts.app')
@section('title', 'LIS Dashboard — Laboratory Information System')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#0891b2,#0e7490);border:none">
    <div>
        <h2 style="margin:0;color:#fff">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">Department of Laboratory Medicine — Biochemistry, Hematology & Immunology · LIS Hub</div>
    </div>
    <form method="GET" style="display:flex;gap:6px">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search patient / lab ID / order no..." style="padding:8px 12px;border:1px solid rgba(255,255,255,.4);border-radius:6px;background:rgba(255,255,255,.15);color:#fff">
        <button class="btn" type="submit" style="background:#fff;color:#0e7490">Search</button>
    </form>
</div>

<div class="stats">
    <div class="stat" style="border-left:4px solid #0f766e"><div class="num">{{ $kpis['ordered_today'] }}</div><div class="lbl">Tests Ordered Today</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $kpis['pending_samples'] }}</div><div class="lbl">Pending Samples</div></div>
    <div class="stat" style="border-left:4px solid #8b5cf6"><div class="num" style="color:#8b5cf6">{{ $kpis['processing'] }}</div><div class="lbl">Processing / Result Rcvd</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">{{ $kpis['results_received'] }}</div><div class="lbl">Machine Results Today</div></div>
    <div class="stat" style="border-left:4px solid #0ea5e9"><div class="num" style="color:#0ea5e9">{{ $kpis['validated'] }}</div><div class="lbl">Reports Verified</div></div>
    <div class="stat" style="border-left:4px solid #16a34a"><div class="num" style="color:#16a34a">{{ $kpis['delivered'] }}</div><div class="lbl">Reports Delivered</div></div>
    <div class="stat" style="border-left:4px solid #64748b"><div class="num">{{ $kpis['tat'] !== null ? $kpis['tat'].'h' : '—' }}</div><div class="lbl">Avg TAT Today</div></div>
    <div class="stat" style="border-left:4px solid #0891b2"><div class="num">{{ $machines->where('status','online')->count() }}/{{ $machines->count() }}</div><div class="lbl">Analyzers Online</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px">
    <div class="card">
        <h3 style="margin-bottom:12px">Analyzer Machines</h3>
        @forelse($machines as $mc)
        <div style="border:1px solid var(--border);border-radius:8px;padding:12px;margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                    <strong>{{ $mc->name }}</strong> <span class="muted">{{ $mc->model }}</span>
                    <div class="muted" style="font-size:11px">{{ $mc->department }} · {{ strtoupper($mc->protocol) }} · {{ $mc->ip_address }}:{{ $mc->port }}</div>
                </div>
                <span class="badge {{ $mc->status === 'online' && $mc->enabled ? 'green' : 'red' }}">{{ $mc->status === 'online' && $mc->enabled ? 'CONNECTED' : 'DISCONNECTED' }}</span>
            </div>
            <div class="muted" style="font-size:11px;margin-top:6px">Last sync: {{ $mc->last_sync_at ? \Carbon\Carbon::parse($mc->last_sync_at)->diffForHumans() : 'never' }} · {{ $mc->results_count }} results</div>
            <form method="POST" action="{{ route('lis.machine.sync', $mc->id) }}" style="margin-top:8px">
                @csrf
                <button class="btn btn-outline btn-sm" type="submit">⟳ Sync Now</button>
                <a class="btn btn-outline btn-sm" href="{{ route('his.edit', ['lab_machines', $mc->id]) }}">Settings</a>
            </form>
        </div>
        @empty
        <p class="muted">No machines configured. <a href="{{ route('his.create','lab_machines') }}">Add analyzer</a>.</p>
        @endforelse
        <a class="btn btn-outline btn-sm" href="{{ route('his.index','integration_logs') }}">Integration Audit Log</a>
    </div>

    <div class="card">
        <h3 style="margin-bottom:12px">Order Management — Pending to Machines</h3>
        <table>
            <thead><tr><th>Ordered</th><th>Order / Invoice</th><th>Patient</th><th>Sex</th><th>DOB</th><th>Referred Doctor</th><th>Tests</th><th>Status</th><th>Sample</th></tr></thead>
            <tbody>
            @forelse($pendingOrders as $o)
            <tr>
                <td class="muted" style="white-space:nowrap">{{ $o->created_at?->format('d M H:i') ?? $o->order_date }}</td>
                <td><a href="{{ route('his.show', ['lab_orders', $o->id]) }}"><strong>{{ $o->order_no }}</strong></a></td>
                <td>{{ $o->patient->full_name ?? '—' }}</td>
                <td>{{ strtoupper(substr($o->patient->gender ?? 'u',0,1)) }}</td>
                <td class="muted">{{ $o->patient->dob ?? '—' }}</td>
                <td>Dr. {{ $o->doctor->name ?? '—' }}</td>
                <td>
                    @foreach($o->items->take(3) as $it)<span class="badge blue" style="margin:1px">{{ $it->labTest->name ?? '?' }}</span>@endforeach
                    @if($o->items->count() > 3)<span class="muted">+{{ $o->items->count()-3 }}</span>@endif
                </td>
                <td><span class="badge {{ in_array($o->status,['ordered','sent']) ? 'amber' : 'blue' }}">{{ str_replace('_',' ',$o->status) }}</span></td>
                <td>
                    @if($o->status === 'ordered')
                        <form method="POST" action="{{ route('lab.collect', $o->id) }}">@csrf
                            <button class="btn btn-outline btn-sm" type="submit">Collect Sample</button>
                        </form>
                    @elseif($o->collected_at)
                        <span class="muted" style="font-size:11px">{{ \Carbon\Carbon::parse($o->collected_at)->format('d M H:i') }}</span>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:20px">No orders pending for machines.</td></tr>
            @endforelse
            </tbody>
        </table>
        <a class="btn btn-outline btn-sm" style="margin-top:10px" href="{{ route('his.index','lab_orders') }}">All Lab Orders</a>
        <a class="btn btn-outline btn-sm" href="{{ route('his.index','analyzer_results') }}">All Results</a>
    </div>
</div>

<div class="card" style="margin-top:20px">
    <h3 style="margin-bottom:12px">Turnaround Time per Test Type <span class="muted" style="font-weight:400">(avg hours, order → result received)</span></h3>
    <table>
        <thead><tr><th>Test / Parameter</th><th>Results</th><th>Avg TAT</th></tr></thead>
        <tbody>
        @forelse($tatByTest as $t)
        <tr><td>{{ $t->test }}</td><td>{{ $t->n }}</td><td><span class="badge {{ $t->avg_hours <= 4 ? 'green' : ($t->avg_hours <= 24 ? 'amber' : 'red') }}">{{ $t->avg_hours }}h</span></td></tr>
        @empty
        <tr><td colspan="3" class="muted" style="text-align:center;padding:16px">No analyzer results yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-bottom:12px">Live Result Feed <span class="muted" style="font-weight:400">(auto-refresh 15s)</span></h3>
    <meta http-equiv="refresh" content="15">
    <div style="max-height:380px;overflow-y:auto">
    <table>
        <thead><tr><th>Time</th><th>Analyzer</th><th>Lab/Order ID</th><th>Patient</th><th>Parameter</th><th>Result</th><th>Unit</th><th>Ref. Range</th><th>Flag</th></tr></thead>
        <tbody>
        @forelse($feed as $r)
        <tr style="{{ $r->flag !== 'normal' ? 'background:#fef2f2' : '' }}">
            <td class="muted">{{ \Carbon\Carbon::parse($r->received_at)->format('H:i:s') }}</td>
            <td>{{ $r->machine->name ?? '—' }}</td>
            <td>{{ $r->lab_id ?? '—' }}</td>
            <td>{{ $r->patient_name ?? '—' }}</td>
            <td>{{ $r->parameter }}</td>
            <td><strong>{{ $r->result_value ?? '…' }}</strong></td>
            <td>{{ $r->unit }}</td>
            <td class="muted">{{ $r->reference_range }}</td>
            <td><span class="badge {{ $r->flag === 'normal' ? 'green' : ($r->flag === 'low' ? 'blue' : 'red') }}">{{ strtoupper($r->flag) }}</span></td>
        </tr>
        @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:20px">No analyzer results yet — hit "Sync Now" on a machine or add records under Analyzer Results.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h3 style="margin-bottom:12px">Recent Integration Messages</h3>
    <table>
        <thead><tr><th>Time</th><th>Machine</th><th>Direction</th><th>Lab ID</th><th>Status</th><th>Message</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
        <tr>
            <td class="muted">{{ $l->created_at->format('d M H:i:s') }}</td>
            <td>{{ $l->machine->name ?? '—' }}</td>
            <td><span class="badge {{ $l->direction === 'outbound' ? 'blue' : 'green' }}">{{ $l->direction }}</span></td>
            <td>{{ $l->lab_id ?? '—' }}</td>
            <td><span class="badge {{ $l->status === 'ok' ? 'green' : 'red' }}">{{ $l->status }}</span></td>
            <td class="muted" style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $l->message }}</td>
        </tr>
        @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">No messages logged.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="muted" style="text-align:center;font-size:12px">
    {{ \App\Models\Setting::get('hospital.name','Hospital') }} · Laboratory Information System · Live: {{ now()->format('d M Y H:i:s') }}
</div>
@endsection
