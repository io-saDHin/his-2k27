@extends('portal.layout')
@section('title','Refill & Messages')
@section('content')
<h1 class="pg">Prescription Refill &amp; Doctor Messages</h1>
@if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif

<div class="card" style="max-width:640px">
 <h3>New Request</h3>
 @if($errors->any())<div class="errs">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
 <form method="POST" action="{{ route('portal.requests.store') }}">@csrf
  <label>For patient</label>
  <select name="patient_id">
   @php $me = auth('portal')->user(); @endphp
   <option value="{{ $me->patient_id }}" @selected($memberId===$me->patient_id)>{{ $me->primaryPatient->full_name }} (You)</option>
   @foreach($me->patients as $m)<option value="{{ $m->id }}" @selected($memberId===$m->id)>{{ $m->full_name }} — {{ $m->pivot->relation }}</option>@endforeach
  </select>
  <label>Type</label>
  <select name="type"><option value="refill">Prescription Refill</option><option value="message">Message Doctor / Care Team</option></select>
  <label>Subject</label><input name="subject" placeholder="e.g. Refill Metformin 500mg">
  <label>Details</label><textarea name="body" rows="4" required placeholder="Describe what you need…"></textarea>
  <button class="btn">Submit</button>
 </form>
</div>

<div class="card">
 <h3>Your Requests</h3>
 @forelse($requests as $r)
 <div style="border-bottom:1px solid var(--line);padding:10px 0">
  <div class="row"><span class="badge {{ $r->type==='refill'?'b-info':'b-warn' }}">{{ $r->type==='refill'?'Refill':'Message' }}</span>
  <b>{{ $r->subject ?: 'Request' }}</b><span class="muted">{{ $r->patient->full_name ?? '' }}</span>
  <span class="sp"></span><span class="badge {{ $r->status==='replied'?'b-ok':($r->status==='closed'?'b-bad':'b-warn') }}">{{ $r->status }}</span></div>
  <p style="margin:6px 0">{{ $r->body }}</p>
  <p class="muted" style="font-size:12.5px">{{ $r->created_at->format('d M Y h:i A') }}</p>
  @if($r->reply)<div style="background:#f0fdf4;border-left:3px solid var(--ok);padding:8px 10px;margin-top:6px;font-size:13.5px"><b>Reply{{ $r->replied_at ? ' · '.$r->replied_at->format('d M Y') : '' }}:</b> {{ $r->reply }}</div>@endif
 </div>
 @empty<p class="muted">No requests yet.</p>@endforelse
 {{ $requests->links() }}
</div>
@endsection
