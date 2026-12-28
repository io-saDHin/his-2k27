@extends('portal.layout')
@section('title','IPD & Discharge')
@section('content')
<h1 class="pg">IPD Admissions &amp; Discharge Summaries</h1>

<h2 class="sec">Current / Past Admissions</h2>
<div class="card">
<table><tr><th>Admitted</th><th>Ward / Bed</th><th>Doctor</th><th>Reason</th><th>Status</th><th>Discharged</th></tr>
@forelse($admissions as $a)
<tr>
 <td>{{ $a->admission_date->format('d M Y') }}</td>
 <td>{{ $a->ward->name ?? '—' }}{{ $a->bed ? ' / '.$a->bed->bed_no : '' }}</td>
 <td>Dr. {{ $a->doctor->name ?? '—' }}</td>
 <td>{{ $a->reason ?? '—' }}</td>
 <td><span class="badge {{ $a->status==='admitted'?'b-ok':'b-info' }}">{{ $a->status }}</span></td>
 <td>{{ $a->discharge_date?->format('d M Y') ?? '—' }}</td>
</tr>
@empty<tr><td colspan="6" class="muted">No admissions on record.</td></tr>@endforelse
</table>
</div>

<h2 class="sec">IPD Running Bill</h2>
<div class="card">
<table><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr>
@forelse($ipdInvoices as $i)
@php $bal = max(0, $i->total - $i->amount_received - ($i->discount ?? 0)); @endphp
<tr><td><b>{{ $i->invoice_no }}</b></td><td>{{ $i->date->format('d M Y') }}</td>
<td>Tk {{ number_format($i->total,2) }}</td><td>Tk {{ number_format($i->amount_received,2) }}</td>
<td><b>Tk {{ number_format($bal,2) }}</b></td>
<td><span class="badge {{ $bal<=0?'b-ok':'b-warn' }}">{{ $i->status }}</span></td></tr>
@empty<tr><td colspan="6" class="muted">No IPD invoices.</td></tr>@endforelse
</table>
<p class="muted" style="margin-top:8px">IPD invoices cover bed charges, procedures and medications billed during admission.</p>
</div>

<h2 class="sec">Discharge Summaries</h2>
@forelse($summaries as $s)
<div class="card">
 <div class="row"><b>{{ $s->summary_no }}</b><span class="muted">Discharged {{ $s->discharge_date?->format('d M Y') ?? '—' }}</span>
 <span class="sp"></span><span class="badge {{ $s->status==='final'?'b-ok':'b-warn' }}">{{ $s->status }}</span></div>
 @if($s->diagnosis)<p style="margin-top:6px"><b>Diagnosis:</b> {{ $s->diagnosis }}</p>@endif
 @if($s->treatment_given)<p><b>Treatment:</b> {{ $s->treatment_given }}</p>@endif
 @if($s->condition_on_discharge)<p><b>Condition on discharge:</b> {{ $s->condition_on_discharge }}</p>@endif
 @if($s->advice)<p class="muted"><b>Advice:</b> {{ $s->advice }}</p>@endif
</div>
@empty<div class="card muted">No discharge summaries yet.</div>@endforelse
@endsection
