@extends('portal.layout')
@section('title','Check-in QR')
@section('content')
<h1 class="pg">Quick Check-in</h1>
<div class="card" style="max-width:420px;text-align:center">
 <h3>{{ $patient->full_name }}</h3>
 <p class="muted">UHID {{ $patient->patient_no }}</p>
 <div style="margin:14px auto;display:inline-block;background:#fff;padding:10px;border-radius:12px;border:1px solid var(--line)">{!! $svg !!}</div>
 <p class="muted" style="word-break:break-all;font-size:12px">{{ $url }}</p>
 @if($token)
 <p><span class="badge b-info" style="font-size:14px">{{ $token->token_no }}</span> · Dr. {{ $token->doctor->name ?? '—' }} · Status: {{ $token->status }}</p>
 <p class="muted">Show this QR at reception for fast check-in.</p>
 @else
 <p class="muted">No OPD token for today — book an appointment first.</p>
 <a class="btn sm" href="{{ route('portal.appointments.book') }}">Book Appointment</a>
 @endif
</div>
@endsection
