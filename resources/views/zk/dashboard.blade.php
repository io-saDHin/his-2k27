@extends('layouts.app')
@section('title', 'ZKTeco Biometric Devices')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">ZKTeco Biometric Integration</h2>
        <div class="muted">Fingerprint / Face attendance devices — TCP port 4370</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="{{ route('zkeco.sync-all') }}">@csrf
            <button class="btn btn-primary" type="submit">⟳ Sync All Devices</button>
        </form>
        <form method="POST" action="{{ route('zkeco.process') }}">@csrf
            <button class="btn btn-outline" type="submit">⚙ Process Attendance</button>
        </form>
        <a class="btn btn-outline" href="{{ route('his.create','zk_devices') }}">+ Add Device</a>
    </div>
</div>

<div class="muted" style="margin:10px 0 14px;font-size:12px">
    CLI polling (run from cron/Task Scheduler every 1–5 min per device):
    <code>php artisan zkeco:sync --device={id}</code> or <code>php artisan zkeco:sync</code> for all enabled devices.
</div>

<div class="stats">
    <div class="stat"><div class="num" style="color:#22c55e">{{ $stats['devices_online'] }}/{{ $stats['devices_total'] }}</div><div class="lbl">Devices Online</div></div>
    <div class="stat"><div class="num">{{ $stats['punches_today'] }}</div><div class="lbl">Punches Today</div></div>
    <div class="stat"><div class="num" style="color:#f59e0b">{{ $stats['unprocessed'] }}</div><div class="lbl">Unprocessed Punches</div></div>
    <div class="stat"><div class="num" style="color:#0ea5e9">{{ $stats['attended_today'] }}</div><div class="lbl">Auto-Attendance Today</div></div>
    <div class="stat"><div class="num" style="color:#ef4444">{{ $stats['late_today'] }}</div><div class="lbl">Late Today</div></div>
    <div class="stat"><div class="num" style="color:#8b5cf6">{{ $stats['overtime_today'] }}</div><div class="lbl">Overtime Today</div></div>
    <div class="stat"><div class="num">{{ $enrolled->count() }}</div><div class="lbl">Enrolled Employees</div></div>
    <div class="stat"><div class="num" style="color:#f97316">{{ $unenrolled }}</div><div class="lbl">Not Enrolled</div></div>
</div>

@if($alerts->isNotEmpty())
<div class="card" style="border-left:4px solid #ef4444">
    <h3 style="color:#dc2626">⚠ Device Alerts</h3>
    <table><tbody>
    @foreach($alerts as $a)
        <tr><td class="muted">{{ $a->created_at->format('d M H:i') }}</td><td>{{ $a->device->name ?? '—' }}</td><td><span class="badge red">{{ $a->event }}</span></td><td>{{ $a->message }}</td></tr>
    @endforeach
    </tbody></table>
</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px">
    <div class="card">
        <h3 style="margin-bottom:12px">Devices</h3>
        @forelse($devices as $d)
        <div style="border:1px solid var(--border);border-radius:8px;padding:12px;margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                <div>
                    <strong>{{ $d->name }}</strong> <span class="muted">{{ $d->model }}</span>
                    @if($d->simulator)<span class="badge blue" title="Simulator mode — generates demo punches">SIM</span>@endif
                    <div class="muted" style="font-size:11px">{{ $d->location ?? '—' }} · {{ $d->ip_address }}:{{ $d->port }} · S/N {{ $d->serial_no ?? '—' }}</div>
                </div>
                <span class="badge {{ $d->isOnline() ? 'green' : 'red' }}">{{ $d->isOnline() ? 'ONLINE' : strtoupper($d->status) }}</span>
            </div>
            <div class="muted" style="font-size:11px;margin-top:6px">
                Poll every {{ $d->poll_interval_minutes }}min · Last sync: {{ $d->last_sync_at ? \Carbon\Carbon::parse($d->last_sync_at)->diffForHumans() : 'never' }} · Last punch: {{ $d->last_punch_at ? \Carbon\Carbon::parse($d->last_punch_at)->format('d M H:i') : '—' }} · {{ $d->punches_count }} punches
                @if($d->consecutive_failures > 0) · <span style="color:#dc2626">{{ $d->consecutive_failures }} failures</span>@endif
            </div>
            <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap">
                <form method="POST" action="{{ route('zkeco.test', $d->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Test Connection</button></form>
                <form method="POST" action="{{ route('zkeco.sync', $d->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Pull Punches</button></form>
                <form method="POST" action="{{ route('zkeco.push-names', $d->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Push Names</button></form>
                <a class="btn btn-outline btn-sm" href="{{ route('his.edit', ['zk_devices', $d->id]) }}">Settings</a>
            </div>
        </div>
        @empty
        <p class="muted">No devices configured. <a href="{{ route('his.create','zk_devices') }}">Add a ZKTeco device</a>.</p>
        @endforelse
        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
            <a class="btn btn-outline btn-sm" href="{{ route('his.index','attendance_raw_log') }}">Raw Punch Log</a>
            <a class="btn btn-outline btn-sm" href="{{ route('his.index','zk_sync_logs') }}">Sync / Error Log</a>
            <a class="btn btn-outline btn-sm" href="{{ route('his.index','attendances') }}">Attendance Records</a>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:12px">Employee ↔ Device Mapping</h3>
        <table>
            <thead><tr><th>Employee</th><th>Department</th><th>ZK User ID</th><th></th></tr></thead>
            <tbody>
            @forelse($enrolled as $e)
            <tr>
                <td>{{ $e->name }}<br><span class="muted" style="font-size:11px">{{ $e->employee_no }}</span></td>
                <td class="muted">{{ $e->hrDepartment->name ?? '—' }}</td>
                <td><span class="badge blue">{{ $e->zk_user_id }}</span></td>
                <td>
                    @if($devices->isNotEmpty())
                    <form method="POST" action="{{ route('zkeco.unenroll', [$devices->first()->id, $e->id]) }}" onsubmit="return confirm('Remove {{$e->name}} from {{$devices->first()->name}}?')">@csrf
                        <button class="btn btn-outline btn-sm" type="submit">Unenroll</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">No employees mapped. Set <b>ZK User ID</b> on employee records.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted" style="margin-top:8px;font-size:12px">Map employees by editing their record → <b>ZK User ID</b> field. On resignation, use Unenroll to delete them from the device.</p>
    </div>
</div>

<div class="card">
    <h3 style="margin-bottom:12px">Recent Device Events</h3>
    <table>
        <thead><tr><th>Time</th><th>Device</th><th>Event</th><th>Status</th><th>Retries</th><th>Message</th></tr></thead>
        <tbody>
        @forelse($recentLogs as $l)
        <tr>
            <td class="muted">{{ $l->created_at->format('d M H:i:s') }}</td>
            <td>{{ $l->device->name ?? '—' }}</td>
            <td><span class="badge {{ $l->event === 'alert' ? 'red' : ($l->status === 'fail' ? 'amber' : 'blue') }}">{{ $l->event }}</span></td>
            <td><span class="badge {{ $l->status === 'ok' ? 'green' : 'red' }}">{{ $l->status }}</span></td>
            <td>{{ $l->retry_count }}</td>
            <td class="muted">{{ $l->message }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">No device events yet — test a connection or pull punches.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
