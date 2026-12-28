@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php $userName = auth()->user()->name ?? 'User'; @endphp

{{-- Welcome banner + quick search --}}
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,var(--primary),var(--primary-dark));border:none">
    <div>
        <h2 style="margin:0;color:#fff">Welcome back, {{ $userName }} 👋</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ now()->format('l, d F Y') }} · {{ \App\Models\Setting::get('hospital.name','Hospital') }} — Command Center</div>
    </div>
    <form method="GET" action="{{ route('quick.go') }}" style="display:flex;gap:8px;flex:1;min-width:280px;max-width:520px">
        <input type="text" name="q" placeholder="⚡ Quick Go — patient name, UHID or mobile…" style="flex:1;padding:11px 16px;border:none;border-radius:8px;background:rgba(255,255,255,.95);color:#0f172a;font-size:14px">
        <button class="btn" type="submit" style="background:#fff;color:var(--primary-dark)">Go</button>
    </form>
</div>

{{-- KPI tiles --}}
<div class="stats">
    <div class="stat" style="border-left:4px solid #0f766e"><div class="num" style="color:#0f766e">{{ $newPatientsToday }}</div><div class="lbl">New Patients Today</div></div>
    <div class="stat" style="border-left:4px solid #3b82f6"><div class="num" style="color:#3b82f6">{{ $appointmentsToday }}</div><div class="lbl">Appointments Today</div></div>
    <div class="stat" style="border-left:4px solid #8b5cf6"><div class="num" style="color:#8b5cf6">{{ $visitsToday }}</div><div class="lbl">Consultations Today</div></div>
    <div class="stat" style="border-left:4px solid #f97316"><div class="num" style="color:#f97316">{{ $ipdToday }}</div><div class="lbl">IPD Admitted</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">৳{{ number_format($cashInToday, 0) }}</div><div class="lbl">Cash In Today</div></div>
    <div class="stat" style="border-left:4px solid #0f766e"><div class="num" style="color:#0f766e">৳{{ number_format($invoicedToday, 0) }}</div><div class="lbl">Invoiced Today</div></div>
    <div class="stat" style="border-left:4px solid #ef4444"><div class="num" style="color:#ef4444">৳{{ number_format($dueTotal, 0) }}</div><div class="lbl">Total Due</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $pendingLab }}</div><div class="lbl">Pending Lab Orders</div></div>
</div>

{{-- Secondary financial strip --}}
<div class="stats" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    <div class="stat"><div class="num">{{ $totalPatients }}</div><div class="lbl">Total Patients</div></div>
    <div class="stat"><div class="num" style="color:#f97316">৳{{ number_format($discountToday, 0) }}</div><div class="lbl">Discount Today</div></div>
    <div class="stat"><div class="num" style="color:#ef4444">৳{{ number_format($refundToday, 0) }}</div><div class="lbl">Refund Today</div></div>
    <div class="stat"><div class="num">{{ $cashOutToday }}</div><div class="lbl">Cash-Out Vouchers</div></div>
    <div class="stat"><div class="num">৳{{ number_format($invoicedTotal, 0) }}</div><div class="lbl">All-time Invoiced</div></div>
</div>

{{-- Dashboard shortcuts --}}
<div class="card">
    <h3 style="margin-bottom:12px">Dashboards &amp; Reports</h3>
    <div class="module-grid">
        @foreach([
            ['ipd.beds', 'Bed Layout', 'BD'],
            ['hrm.dashboard', 'HRM', 'HR'],
            ['lis.dashboard', 'LIS Lab', 'LS'],
            ['pharmacy.dashboard', 'Pharmacy', 'PH'],
            ['ot.index', 'Operating Theater', 'OT'],
            ['telehealth.index', 'Telehealth', 'TC'],
            ['cafeteria.index', 'Cafeteria', 'CF'],
            ['facilities.index', 'Facilities', 'FC'],
            ['billing.dashboard', 'Billing', 'BL'],
            ['emergency.index', 'Emergency', 'ER'],
            ['pacs.index', 'PACS', 'IM'],
            ['reports.daybook', 'Daybook', 'RP'],
            ['zkeco.dashboard', 'ZKTeco', 'ZK'],
            ['admin.dashboard', 'Administration', 'AD'],
        ] as [$route, $label, $ic])
        <a class="module-tile" href="{{ route($route) }}">
            <span class="module-ic">{{ $ic }}</span>
            <span class="module-name">{{ $label }}</span>
        </a>
        @endforeach
    </div>
</div>

{{-- Module groups --}}
@foreach($groups as $gname => $mods)
<div class="card">
    <h3 style="margin-bottom:14px">{{ $gname }} <span class="muted" style="font-weight:400;font-size:12px">({{ $mods->count() }})</span></h3>
    <div class="module-grid">
        @foreach($mods as $key => $mod)
        <a href="{{ route('his.index', $key) }}" class="module-tile">
            <span class="module-ic">{{ $mod['icon'] ?? '•' }}</span>
            <span class="module-name">{{ $mod['name'] }}</span>
            <span class="badge blue" style="margin-top:4px">{{ $counts[$key] }}</span>
        </a>
        @endforeach
    </div>
</div>
@endforeach

{{-- User activity log --}}
<div class="card">
    <h3 style="margin-bottom:14px">Recent Activity</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Record</th><th>IP</th></tr></thead>
        <tbody>
        @forelse($activity as $log)
            <tr>
                <td class="muted">{{ $log->created_at->format('d M Y H:i') }}</td>
                <td>{{ $log->user->name ?? 'system' }}</td>
                <td>{{ Str::headline($log->module) }}</td>
                <td><span class="badge {{ $log->action === 'delete' ? 'red' : ($log->action === 'create' ? 'green' : 'blue') }}">{{ $log->action }}</span></td>
                <td>#{{ $log->record_id }}</td>
                <td class="muted">{{ $log->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">No activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
