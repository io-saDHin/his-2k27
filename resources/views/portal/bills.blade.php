@extends('portal.layout')
@section('title','Bills & Payments')
@section('content')
<h1 class="pg">Bills &amp; Payments</h1>
@if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
<div class="card">
 <table>
 <tr><th>Invoice</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr>
 @forelse($invoices as $i)
 @php $bal = max(0, $i->total - $i->amount_received - ($i->discount ?? 0)); @endphp
 <tr>
  <td><b>{{ $i->invoice_no }}</b><div class="muted">{{ $i->patient->full_name ?? '' }}</div></td>
  <td>{{ $i->date->format('d M Y') }}</td>
  <td>Tk {{ number_format($i->total,2) }}</td>
  <td>Tk {{ number_format($i->amount_received,2) }}</td>
  <td><b>Tk {{ number_format($bal,2) }}</b></td>
  <td><span class="badge {{ $i->status==='paid'?'b-ok':($bal>0?'b-warn':'b-ok') }}">{{ $i->status }}</span></td>
  <td class="row" style="gap:6px">
   @if($bal>0)<a class="btn sm" href="{{ route('portal.bills.pay', $i) }}">Pay</a>@endif
   <a class="btn sm sec" href="{{ route('portal.bills.receipt', $i) }}" target="_blank">Receipt</a>
  </td>
 </tr>
 @empty<tr><td colspan="7" class="muted">No invoices.</td></tr>@endforelse
 </table>
 {{ $invoices->links() }}
</div>
@endsection
