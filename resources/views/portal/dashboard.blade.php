@extends('portal.layout')
@section('title','Dashboard')
@section('content')
@php $p = $user->primaryPatient; @endphp
<div class="row" style="margin-bottom:14px">
 <h1 class="pg" style="margin:0">Hello, {{ $user->name }}</h1>
 <div class="sp"></div>
 <form method="POST" action="{{ route('portal.member') }}">@csrf
  <select name="member" onchange="this.form.submit()" style="width:auto;display:inline-block;margin:0">
   <option value="{{ $p->id }}" @selected($memberId===$p->id)>{{ $p->patient_no }} — {{ $p->full_name }} (You)</option>
   @foreach($user->patients as $m)
   <option value="{{ $m->id }}" @selected($memberId===$m->id)>{{ $m->patient_no }} — {{ $m->full_name }} ({{ $m->pivot->relation }})</option>
   @endforeach
  </select>
 </form>
</div>

<div class="grid" style="margin-bottom:14px">
 <div class="stat"><div class="n">{{ $upcoming->count() }}</div><div class="l">Upcoming appointments</div></div>
 <div class="stat"><div class="n" style="color:{{ $dueTotal>0?'var(--bad)':'var(--ok)' }}">Tk {{ number_format($dueTotal,0) }}</div><div class="l">Outstanding dues</div></div>
 <div class="stat"><div class="n">{{ $unread }}</div><div class="l">Unread alerts</div></div>
 <div class="stat"><div class="n">{{ $todayToken?->token_no ?? '—' }}</div><div class="l">Today's token</div></div>
</div>

@if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="flash err">{{ session('error') }}</div>@endif

<div class="nav">
 <a href="{{ route('portal.appointments') }}">Appointments</a>
 <a href="{{ route('portal.reports') }}">Reports</a>
 <a href="{{ route('portal.prescriptions') }}">Prescriptions</a>
 <a href="{{ route('portal.bills') }}">Bills &amp; Pay</a>
 <a href="{{ route('portal.ipd') }}">IPD / Discharge</a>
 <a href="{{ route('portal.requests') }}">Refill / Message</a>
 <a href="{{ route('portal.qr') }}">Check-in QR</a>
 <a href="{{ route('portal.profile') }}">Profile &amp; Family</a>
</div>

@if($todayToken)
<div class="card"><h3>Today's OPD Token</h3>
 <div class="row"><span class="badge b-info" style="font-size:14px">{{ $todayToken->token_no }}</span>
 <span>Dr. {{ $todayToken->doctor->name ?? '—' }}</span><span class="muted">Status: {{ $todayToken->status }}</span>
 <span class="sp"></span><a class="btn sm" href="{{ route('portal.qr') }}">Show QR</a></div></div>
@endif

<div class="card"><h3>Upcoming Appointments</h3>
 @if($upcoming->isEmpty())<p class="muted">No upcoming appointments. <a href="{{ route('portal.appointments.book') }}">Book one</a>.</p>@endif
 <ul class="list">
 @foreach($upcoming as $a)
  <li class="row"><b>{{ $a->appointment_date->format('d M Y') }}</b><span>{{ $a->time }}</span>
   <span>Dr. {{ $a->doctor->name ?? '—' }}</span><span class="badge b-info">{{ $a->type }}</span>
   <span class="sp"></span><a class="btn sm sec" href="{{ route('portal.appointments') }}">View</a></li>
 @endforeach
 </ul>
 <a class="btn sm" style="margin-top:10px" href="{{ route('portal.appointments.book') }}">+ Book Appointment</a>
</div>

<div class="card"><h3>Recent Notifications</h3>
 @if($notifications->isEmpty())<p class="muted">No notifications yet.</p>@endif
 <ul class="list">
 @foreach($notifications as $n)
  <li @if(!$n->read_at) style="background:#fffbeb"@endif>
   <a href="{{ route('portal.notifications.read', $n) }}"><b>{{ $n->title }}</b></a>
   <div class="muted">{{ \Illuminate\Support\Str::limit($n->body, 90) }} · {{ $n->created_at->diffForHumans() }}</div></li>
 @endforeach
 </ul>
 <a class="muted" href="{{ route('portal.notifications') }}">View all →</a>
</div>
@endsection
