@extends('layouts.app')
@section('title', 'HR Operations Dashboard')
@section('content')
@if(session('saved'))<div class="alert success">{{ session('saved') }}</div>@endif

{{-- ============ KPI CARDS ============ --}}
<div class="stats">
    <div class="stat" style="border-left:4px solid #2563eb"><div class="num">{{ $activeStaff }}</div><div class="lbl">Active Staff</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">{{ $todayPresent }}</div><div class="lbl">Today Present</div></div>
    <div class="stat" style="border-left:4px solid #ef4444"><div class="num" style="color:#ef4444">{{ $todayAbsent }}</div><div class="lbl">Today Absent</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $todayLate }}</div><div class="lbl">Today Late</div></div>
    <div class="stat" style="border-left:4px solid #8b5cf6"><div class="num">{{ $payrollDraft }}</div><div class="lbl">Payroll Draft</div></div>
    <div class="stat" style="border-left:4px solid #0ea5e9"><div class="num">{{ $payrollApproved }}</div><div class="lbl">Payroll Approved</div></div>
    <div class="stat" style="border-left:4px solid #16a34a"><div class="num">{{ $payrollDisbursed }}</div><div class="lbl">Payroll Disbursed</div></div>
    <div class="stat" style="border-left:4px solid #059669"><div class="num">{{ number_format($payrollTotal,0) }}</div><div class="lbl">Payroll This Month</div></div>
    <div class="stat" style="border-left:4px solid #f97316"><div class="num" style="color:#f97316">{{ $pendingLeaveCount }}</div><div class="lbl">Pending Leaves</div></div>
    <div class="stat" style="border-left:4px solid #14b8a6"><div class="num" style="color:#14b8a6">{{ $doctorsOnDuty }}</div><div class="lbl">Doctors On Duty</div></div>
    <div class="stat" style="border-left:4px solid #dc2626"><div class="num" style="color:#dc2626">{{ $unfilledRosterShifts }}</div><div class="lbl">Unfilled Roster Shifts</div></div>
    <div class="stat"><div class="num">{{ $attendanceSubmitted }}/{{ $activeStaff }}</div><div class="lbl">Attendance Submitted</div></div>
</div>

{{-- ============ QUICK ACTIONS ============ --}}
<div class="card" style="margin-bottom:16px">
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="{{ route('hrm.payroll.generate') }}">@csrf<button class="btn btn-outline btn-sm">Generate This Month Payroll</button></form>
        <form method="POST" action="{{ route('hrm.leaves.approve') }}" onsubmit="return confirm('Approve ALL pending leave requests?')">@csrf<button class="btn btn-outline btn-sm">Approve Pending Leaves</button></form>
        <a class="btn btn-outline btn-sm" href="{{ route('his.index','attendances') }}?f_date={{ today()->toDateString() }}">View Today Attendance</a>
        <a class="btn btn-outline btn-sm" href="{{ route('roster.index', ['print' => 1]) }}" target="_blank">Print Monthly Roster</a>
        <a class="btn btn-outline btn-sm" href="{{ route('his.create','employees') }}">Add New Employee</a>
        <a class="btn btn-outline btn-sm" href="{{ route('hrm.payroll.export') }}">Export Payroll Report</a>
    </div>
</div>

{{-- ============ CHARTS ============ --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;margin-bottom:16px">

    {{-- Donut: department headcount --}}
    <div class="card">
        <h3 style="margin-bottom:12px">Staff by Department</h3>
        @php
            $colors = ['#2563eb','#0ea5e9','#8b5cf6','#f59e0b','#22c55e','#ef4444','#14b8a6','#f97316'];
            $total = max(1, $deptHeadcount->sum('count'));
            $circ = 2 * M_PI * 40; $offset = 0; $segs = [];
            foreach ($deptHeadcount as $i => $d) {
                $len = $d['count'] / $total * $circ;
                $segs[] = ['name'=>$d['name'],'count'=>$d['count'],'len'=>$len,'off'=>-$offset,'color'=>$colors[$i % count($colors)]];
                $offset += $len;
            }
        @endphp
        <div style="display:flex;align-items:center;gap:16px">
            <svg width="140" height="140" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="40" fill="none" stroke="#eee" stroke-width="14"/>
                @foreach($segs as $s)
                <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $s['color'] }}" stroke-width="14"
                    stroke-dasharray="{{ $s['len'] }} {{ $circ - $s['len'] }}" stroke-dashoffset="{{ $s['off'] }}"
                    transform="rotate(-90 50 50)"/>
                @endforeach
                <text x="50" y="47" text-anchor="middle" font-size="14" font-weight="700">{{ $total }}</text>
                <text x="50" y="60" text-anchor="middle" font-size="8" fill="#888">staff</text>
            </svg>
            <div>
            @foreach($segs as $s)
                <div style="font-size:12.5px;margin-bottom:4px"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:{{ $s['color'] }};margin-right:6px"></span>{{ $s['name'] }} <b>{{ $s['count'] }}</b></div>
            @endforeach
            </div>
        </div>
        <a class="btn btn-outline btn-sm" style="margin-top:10px" href="{{ route('his.index','hr_departments') }}">Manage Departments</a>
    </div>

    {{-- Line: payroll trend 6 months --}}
    <div class="card">
        <h3 style="margin-bottom:12px">Payroll Trend — Last 6 Months</h3>
        @php $maxT = max(1, $payrollTrend->max('total')); $pts = []; @endphp
        @foreach($payrollTrend as $i => $m)
            @php $pts[] = [round($i * 100 / max(1,$payrollTrend->count()-1),1), round(90 - $m['total']/$maxT*75,1), $m]; @endphp
        @endforeach
        <svg width="100%" height="150" viewBox="0 0 300 110" preserveAspectRatio="none">
            <polyline fill="none" stroke="#2563eb" stroke-width="2"
                points="@foreach($pts as $p){{ $p[0] }},{{ $p[1] }} @endforeach"/>
            @foreach($pts as $p)
            <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3" fill="#2563eb"/>
            <text x="{{ $p[0] }}" y="105" font-size="8" text-anchor="middle" fill="#888">{{ $p[2]['label'] }}</text>
            <text x="{{ $p[0] }}" y="{{ max(8,$p[1]-6) }}" font-size="8" text-anchor="middle" fill="#555">{{ number_format($p[2]['total']/1000,1) }}k</text>
            @endforeach
        </svg>
        <p class="muted" style="font-size:12px">Values in thousands · {{ $payrollTrend->last()['count'] }} payrolls this month</p>
        <a class="btn btn-outline btn-sm" href="{{ route('his.index','payrolls') }}">Payroll Records</a>
    </div>

    {{-- Bar: attendance rate by department --}}
    <div class="card">
        <h3 style="margin-bottom:12px">Attendance Rate — This Month</h3>
        @if($deptAttendance->isEmpty())<p class="muted">No attendance records this month yet.</p>@endif
        @foreach($deptAttendance as $d)
        <div style="margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:3px">
                <span>{{ $d['name'] }}</span><span class="muted">{{ $d['rate'] === null ? '—' : $d['rate'].'%' }} ({{ $d['records'] }} rec.)</span>
            </div>
            <div style="background:var(--hover);border-radius:6px;height:12px">
                <div style="background:{{ $d['rate'] !== null && $d['rate'] < 80 ? '#ef4444' : '#22c55e' }};height:12px;border-radius:6px;width:{{ $d['rate'] ?? 0 }}%"></div>
            </div>
        </div>
        @endforeach
        <a class="btn btn-outline btn-sm" href="{{ route('reports.attendance-sheet') }}">Monthly Sheet</a>
    </div>

    {{-- Bar: doctor OPD load today --}}
    <div class="card">
        <h3 style="margin-bottom:12px">Doctor OPD Load — Today</h3>
        @if($doctorLoad->isEmpty())<p class="muted">No appointments today.</p>@endif
        @php $maxL = max(1, $doctorLoad->max('count')); @endphp
        @foreach($doctorLoad as $d)
        <div style="margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:3px">
                <span>Dr. {{ $d['name'] }}</span><span class="muted">{{ $d['count'] }} appt(s)</span>
            </div>
            <div style="background:var(--hover);border-radius:6px;height:12px">
                <div style="background:#8b5cf6;height:12px;border-radius:6px;width:{{ round($d['count']/$maxL*100) }}%"></div>
            </div>
        </div>
        @endforeach
        <a class="btn btn-outline btn-sm" href="{{ route('emr.dashboard') }}">OPD Queue</a>
    </div>
</div>

{{-- ============ ALERTS + LEAVES ============ --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;margin-bottom:16px">
    <div class="card">
        <h3 style="margin-bottom:12px">Alerts @if(count($alerts))<span class="badge red">{{ count($alerts) }}</span>@endif</h3>
        @forelse($alerts as $a)
        <div style="padding:8px 0;border-bottom:1px solid var(--hover);font-size:13.5px">
            <span class="badge {{ $a['level']==='bad' ? 'red' : 'amber' }}">{{ $a['level']==='bad'?'Critical':'Warning' }}</span>
            {{ $a['text'] }}
        </div>
        @empty<p class="muted">All clear — no alerts.</p>@endforelse
    </div>

    <div class="card">
        <h3 style="margin-bottom:12px">Pending Leave Applications <span class="badge amber">{{ $pendingLeaveCount }}</span></h3>
        <table><tbody>
        @forelse($pendingLeaves as $lv)
            <tr>
                <td>{{ $lv->employee->name ?? '—' }}</td>
                <td class="muted">{{ ucfirst($lv->type) }}</td>
                <td>{{ $lv->from_date }} → {{ $lv->to_date }}</td>
                <td><span class="badge amber">{{ $lv->status }}</span></td>
            </tr>
        @empty
            <tr><td class="muted">No pending leave requests</td></tr>
        @endforelse
        </tbody></table>
        <a class="btn btn-outline btn-sm" style="margin-top:10px" href="{{ route('his.index','leave_requests') }}">All Leave Requests</a>
    </div>
</div>

{{-- ============ RECENT ACTIVITY ============ --}}
<div class="card">
    <h3 style="margin-bottom:12px">Recent HR Activity</h3>
    <table>
        <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Record</th></tr></thead>
        <tbody>
        @forelse($recentActivity as $log)
            <tr>
                <td class="muted">{{ $log->created_at->format('d M H:i') }}</td>
                <td>{{ $log->user->name ?? 'system' }}</td>
                <td>{{ Str::headline($log->module) }}</td>
                <td><span class="badge {{ $log->action === 'delete' ? 'red' : ($log->action === 'create' ? 'green' : 'blue') }}">{{ $log->action }}</span></td>
                <td>#{{ $log->record_id }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">No HR activity yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
