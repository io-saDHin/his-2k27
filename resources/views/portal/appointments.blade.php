@extends('portal.layout')
@section('title','Appointments')
@section('content')
<h1 class="pg">Appointments</h1>
@if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
<div class="card">
 <a class="btn sm" href="{{ route('portal.appointments.book') }}">+ Book New Appointment</a>
</div>
<div class="card">
 <table>
 <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Type</th><th>Status</th><th></th></tr>
 @forelse($appointments as $a)
 <tr>
  <td><b>{{ $a->appointment_date->format('d M Y') }}</b><div class="muted">{{ $a->patient->full_name ?? '' }}</div></td>
  <td>{{ $a->time ?? '—' }}</td>
  <td>Dr. {{ $a->doctor->name ?? '—' }}<div class="muted">{{ $a->doctor->specialization ?? '' }}</div></td>
  <td>{{ $a->type }}</td>
  <td><span class="badge {{ $a->status==='scheduled'?'b-ok':($a->status==='cancelled'?'b-bad':'b-info') }}">{{ $a->status }}</span></td>
  <td>@if($a->status==='scheduled' && $a->appointment_date->isFuture())
   <form method="POST" action="{{ route('portal.appointments.cancel', $a) }}" onsubmit="return confirm('Cancel this appointment?')">@csrf
   <button class="btn sm danger">Cancel</button></form>@endif</td>
 </tr>
 @empty<tr><td colspan="6" class="muted">No appointments yet.</td></tr>@endforelse
 </table>
 {{ $appointments->links() }}
</div>
@endsection
