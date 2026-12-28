@extends('layouts.app')
@section('title', 'Refund Report')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Refund Report</h2>
 <form method="GET" class="row" style="display:flex;gap:6px;align-items:center">
  <input type="date" name="from" value="{{ $from }}"> <input type="date" name="to" value="{{ $to }}">
  <button class="btn btn-sm">Filter</button>
 </form>
 <span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.refunds') }}">← Refunds</a>
</div>

<div class="card">
 @php $tot=0; $proc=0; @endphp
 <div class="table-wrap"><table>
  <thead><tr><th>Refund #</th><th>Date</th><th>Invoice</th><th>Patient</th><th>Reason</th><th>Method</th><th>Status</th><th style="text-align:right">Amount</th></tr></thead>
  <tbody>
  @forelse($refunds as $r)
   @php $tot+=$r->amount; if($r->status==='processed')$proc+=$r->amount; @endphp
   <tr>
    <td><b>{{ $r->refund_no }}</b></td>
    <td>{{ $r->created_at->format('d M y') }}</td>
    <td>{{ $r->invoice->invoice_no ?? '—' }}</td>
    <td>{{ $r->patient->full_name ?? '—' }}</td>
    <td class="muted">{{ $r->reason }}</td>
    <td>{{ ucfirst($r->method) }}</td>
    <td><span class="badge">{{ ucfirst($r->status) }}</span></td>
    <td style="text-align:right">{{ number_format($r->amount,2) }}</td>
   </tr>
  @empty<tr><td colspan="8" class="muted">No refunds in this period.</td></tr>@endforelse
  </tbody>
  @if($refunds->isNotEmpty())<tfoot>
   <tr><td colspan="7" style="text-align:right"><b>Total requested / processed</b></td><td style="text-align:right"><b>{{ number_format($tot,2) }} / {{ number_format($proc,2) }}</b></td></tr>
  </tfoot>@endif
 </table></div>
</div>
@endsection
