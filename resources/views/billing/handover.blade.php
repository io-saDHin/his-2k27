@extends('layouts.app')
@section('title', 'Cash Handover Report')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Cash Handover Report</h2>
 <form method="GET" class="row" style="display:flex;gap:6px;align-items:center">
  <input type="date" name="from" value="{{ $from }}"> <input type="date" name="to" value="{{ $to }}">
  <button class="btn btn-sm">Filter</button>
 </form>
 <span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.cash') }}">← Cash Register</a>
</div>

<div class="card">
 @php $totExp=0; $totAct=0; $totVar=0; @endphp
 <div class="table-wrap"><table>
  <thead><tr><th>Counter</th><th>Cashier</th><th>Opened</th><th>Closed</th><th style="text-align:right">Opening</th><th style="text-align:right">Cash collected</th><th style="text-align:right">Expected</th><th style="text-align:right">Handed over</th><th style="text-align:right">Variance</th></tr></thead>
  <tbody>
  @forelse($sessions as $s)
   @php $totExp+=$s->expected_closing??0; $totAct+=$s->actual_closing??0; $totVar+=$s->variance??0; @endphp
   <tr>
    <td><b>{{ $s->counter }}</b></td>
    <td>{{ $s->cashier->name ?? '—' }}</td>
    <td>{{ $s->opened_at?->format('d M y H:i') }}</td>
    <td>{{ $s->closed_at?->format('d M y H:i') }}</td>
    <td style="text-align:right">{{ number_format($s->opening_balance,2) }}</td>
    <td style="text-align:right">{{ number_format($s->cashReceived(),2) }}</td>
    <td style="text-align:right">{{ number_format($s->expected_closing ?? $s->expectedBalance(),2) }}</td>
    <td style="text-align:right">{{ number_format($s->actual_closing ?? 0,2) }}</td>
    <td style="text-align:right" class="{{ abs($s->variance??0)>0.01?'text-danger':'' }}"><b>{{ number_format($s->variance ?? 0,2) }}</b></td>
   </tr>
  @empty<tr><td colspan="9" class="muted">No closed sessions in this period.</td></tr>@endforelse
  </tbody>
  @if($sessions->isNotEmpty())<tfoot><tr>
   <td colspan="4" style="text-align:right"><b>Totals</b></td>
   <td></td><td></td>
   <td style="text-align:right"><b>{{ number_format($totExp,2) }}</b></td>
   <td style="text-align:right"><b>{{ number_format($totAct,2) }}</b></td>
   <td style="text-align:right"><b>{{ number_format($totVar,2) }}</b></td>
  </tr></tfoot>@endif
 </table></div>
 <button class="btn btn-outline" style="margin-top:10px" onclick="window.print()">Print</button>
</div>
@endsection
