@extends('portal.layout')
@section('title','Lab Reports')
@section('content')
<h1 class="pg">Investigation Reports</h1>
<div class="card">
 <table>
 <tr><th>Order</th><th>Date</th><th>Doctor</th><th>Tests</th><th>Status</th><th></th></tr>
 @forelse($orders as $o)
 <tr>
  <td><b>{{ $o->order_no }}</b><div class="muted">{{ $o->patient->full_name ?? '' }}</div></td>
  <td>{{ $o->order_date->format('d M Y') }}</td>
  <td>Dr. {{ $o->doctor->name ?? '—' }}</td>
  <td>{{ $o->items->pluck('labTest.name')->filter()->implode(', ') ?: '—' }}</td>
  <td><span class="badge {{ $o->status==='delivered'?'b-ok':'b-info' }}">{{ str_replace('_',' ',$o->status) }}</span></td>
  <td><a class="btn sm" href="{{ route('portal.reports.show', $o) }}" target="_blank">View / Print</a></td>
 </tr>
 @empty<tr><td colspan="6" class="muted">No reports available yet.</td></tr>@endforelse
 </table>
 {{ $orders->links() }}
</div>
<p class="muted">Reports appear here once results are received from the lab and released by the pathologist.</p>
@endsection
