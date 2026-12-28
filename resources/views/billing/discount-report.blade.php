@extends('layouts.app')
@section('title', 'Discount Usage Report')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Discount Usage Report</h2>
 <form method="GET" class="row" style="display:flex;gap:6px;align-items:center">
  <input type="date" name="from" value="{{ $from }}"> <input type="date" name="to" value="{{ $to }}">
  <button class="btn btn-sm">Filter</button>
 </form>
 <span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.reports', ['report'=>'daily','export'=>1,'from'=>$from,'to'=>$to]) }}">Export CSV</a>
 <a class="btn btn-outline" href="{{ route('billing.discounts') }}">← Discounts</a>
</div>

<div class="card">
 <div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Invoice</th><th>Patient</th><th>Discount type</th><th>Applied by</th><th style="text-align:right">Discount (Tk)</th><th style="text-align:right">Invoice total</th></tr></thead>
  <tbody>
  @php $tot=0; @endphp
  @forelse($rows as $i)
   @php $tot += $i->discount; @endphp
   <tr>
    <td>{{ $i->date->format('d M y') }}</td>
    <td><a href="{{ route('billing.show',$i) }}"><b>{{ $i->invoice_no }}</b></a></td>
    <td>{{ $i->patient->full_name ?? '—' }}</td>
    <td>{{ $i->discountType->name ?? '—' }}</td>
    <td class="muted">{{ $i->creator->name ?? '—' }}</td>
    <td style="text-align:right"><b>-{{ number_format($i->discount,2) }}</b></td>
    <td style="text-align:right">{{ number_format($i->total,2) }}</td>
   </tr>
  @empty<tr><td colspan="7" class="muted">No approved discounts in this period.</td></tr>@endforelse
  </tbody>
  @if($rows->isNotEmpty())<tfoot><tr><td colspan="5" style="text-align:right"><b>Total discount</b></td><td style="text-align:right"><b>{{ number_format($tot,2) }}</b></td><td></td></tr></tfoot>@endif
 </table></div>
</div>
@endsection
