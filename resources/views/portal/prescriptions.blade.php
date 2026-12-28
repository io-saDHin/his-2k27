@extends('portal.layout')
@section('title','Prescriptions')
@section('content')
<h1 class="pg">Prescriptions</h1>
@foreach($visits as $v)
<div class="card">
 <div class="row"><b>Dr. {{ $v->doctor->name ?? '—' }}</b><span class="muted">{{ $v->visit_date->format('d M Y') }}</span>
 <span class="sp"></span><span class="badge b-info">{{ $v->final_diagnosis ?: $v->diagnosis ?: 'Visit' }}</span></div>
 @if($v->chief_complaint)<p class="muted" style="margin:6px 0">Complaint: {{ $v->chief_complaint }}</p>@endif
 @if($v->prescriptionItems->isNotEmpty())
 <table style="margin-top:8px"><tr><th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Route</th><th>Instruction</th></tr>
 @foreach($v->prescriptionItems as $rx)
 <tr><td><b>{{ $rx->name ?: ($rx->medicine->name ?? '—') }}</b></td><td>{{ $rx->dose }}</td><td>{{ $rx->frequency }}</td><td>{{ $rx->duration }}</td><td>{{ $rx->route }}</td><td>{{ $rx->instruction }}</td></tr>
 @endforeach</table>
 @else<p class="muted" style="margin-top:6px">No medicines prescribed.</p>@endif
 @if($v->advice)<p class="muted" style="margin-top:8px"><b>Advice:</b> {{ $v->advice }}</p>@endif
</div>
@endforeach
{{ $visits->links() }}
@if($visits->isEmpty())<div class="card muted">No prescriptions yet.</div>@endif
@endsection
