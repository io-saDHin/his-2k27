@extends('portal.layout')
@section('title','Book Appointment')
@section('content')
<h1 class="pg">Book Appointment</h1>
<div class="card" style="max-width:560px">
 @if($errors->any())<div class="errs">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
 <form method="POST" action="{{ route('portal.appointments.store') }}">@csrf
  <label>Patient</label>
  <select name="patient_id">
   @php $me = auth('portal')->user(); @endphp
   <option value="{{ $me->patient_id }}" @selected($memberId===$me->patient_id)>{{ $me->primaryPatient->full_name }} (You)</option>
   @foreach($me->patients as $m)<option value="{{ $m->id }}" @selected($memberId===$m->id)>{{ $m->full_name }} — {{ $m->pivot->relation }}</option>@endforeach
  </select>
  <label>Doctor</label>
  <select name="doctor_id" required>
   <option value="">— Select —</option>
   @foreach($doctors as $d)<option value="{{ $d->id }}" @selected(old('doctor_id')==$d->id)>
    Dr. {{ $d->name }}{{ $d->specialization ? " — {$d->specialization}" : '' }}{{ $d->consultation_fee ? " (Tk {$d->consultation_fee})" : '' }}</option>@endforeach
  </select>
  <div class="grid">
   <div><label>Date</label><input type="date" name="appointment_date" value="{{ old('appointment_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" required></div>
   <div><label>Time</label><input type="time" name="time" value="{{ old('time') }}"></div>
  </div>
  <label>Type</label>
  <select name="type">
   <option value="consultation">Consultation</option><option value="follow_up">Follow-up</option><option value="teleconsult">Tele-consult</option>
  </select>
  <label>Notes (optional)</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea>
  <button class="btn">Book Appointment</button>
  <a class="btn sec" href="{{ route('portal.appointments') }}">Cancel</a>
 </form>
</div>
@endsection
