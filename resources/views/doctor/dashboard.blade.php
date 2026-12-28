@extends('doctor.layout')
@section('title','Dashboard')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">Hello, Dr. {{ $doctor->name }}</h1><div class="sp"></div>
 <a class="btn sm" href="{{ route('doctor.leave.form') }}">Apply Leave</a>
</div>
@if(session('saved'))<div class="flash ok">{{ session('saved') }}</div>@endif

<div class="grid" style="margin:14px 0">
 <div class="stat"><div class="n">{{ $todaySchedule->count() }}</div><div class="l">Shifts today</div></div>
 <div class="stat"><div class="n">{{ $tokens->count() + $appointments->count() }}</div><div class="l">Patients today</div></div>
 <div class="stat"><div class="n">{{ $leaveBalance['remaining'] }}</div><div class="l">Leave days left</div></div>
 <div class="stat"><div class="n">{{ $pendingRequests }}</div><div class="l">Pending requests</div></div>
</div>

<div class="card">
 <h3>Today's Schedule</h3>
 @forelse($todaySchedule as $s)
  <div class="row" style="padding:8px 0;border-bottom:1px solid var(--line)">
   <b>{{ $s->shift?->name ?? 'Shift' }}</b>
   <span class="muted">{{ $s->start_time }}–{{ $s->end_time }}</span>
   <span class="muted">Room {{ $s->room ?: '—' }}</span>
   @if($s->substitute)<span class="badge b-info">Sub: {{ $s->substitute->name }}</span>@endif
  </div>
 @empty<p class="muted">No shift scheduled today.</p>@endforelse
</div>

<div class="card">
 <h3>Today's Patients <span class="muted">({{ $tokens->count() + $appointments->count() }})</span></h3>
 @php $all = collect(); @endphp
 @foreach($tokens as $t) @php $all->push(['serial' => $t->token_no, 'name' => $t->patient->full_name ?? '—', 'no' => $t->patient->patient_no ?? '', 'time' => $t->created_at?->format('H:i'), 'status' => $t->status ?? '']); @endphp @endforeach
 @foreach($appointments as $a) @php $all->push(['serial' => '—', 'name' => $a->patient->full_name ?? '—', 'no' => $a->patient->patient_no ?? '', 'time' => $a->time ?? '', 'status' => $a->status ?? '']); @endphp @endforeach
 @forelse($all->sortBy('serial')->values() as $p)
  <div class="row" style="padding:6px 0;border-bottom:1px solid var(--line);font-size:13.5px">
   <span class="badge b-info">#{{ $p['serial'] }}</span>
   <b>{{ $p['name'] }}</b><span class="muted">{{ $p['no'] }}</span>
   <span class="muted">{{ $p['time'] }}</span>
   <span class="badge {{ $p['status']==='completed'?'b-ok':($p['status']==='cancelled'?'b-bad':'b-warn') }}">{{ $p['status'] ?: 'waiting' }}</span>
  </div>
 @empty<p class="muted">No patients yet today.</p>@endforelse
</div>

<div class="card">
 <h3>This Week's Schedule <a class="btn sm sec" href="{{ route('doctor.schedule') }}" style="float:right">Month view</a></h3>
 @forelse($weekSchedule as $s)
  <div class="row" style="padding:5px 0;font-size:13px">
   <span class="badge b-info">{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$s->day_of_week] }}</span>
   <span>{{ $s->shift?->name ?? 'Shift' }} {{ $s->start_time }}–{{ $s->end_time }}</span>
   <span class="muted">{{ $s->room }}</span>
  </div>
 @empty<p class="muted">No weekly schedule entries.</p>@endforelse
</div>

<div class="card">
 <h3>Recent Notifications <a class="btn sm sec" href="{{ route('doctor.notifications') }}" style="float:right">All</a></h3>
 @forelse($notifications as $n)
  <div class="row" style="padding:6px 0;border-bottom:1px solid var(--line);font-size:13px">
   @if(!$n->read_at)<span style="width:8px;height:8px;border-radius:99px;background:var(--warn)"></span>@endif
   <span class="{{ $n->read_at?'muted':'' }}">{{ $n->title }}</span>
   <span class="sp"></span><span class="muted">{{ $n->created_at->diffForHumans() }}</span>
  </div>
 @empty<p class="muted">No notifications.</p>@endforelse
</div>
@endsection
