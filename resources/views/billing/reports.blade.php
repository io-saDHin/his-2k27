@extends('layouts.app')
@section('title', $title)
@section('content')
@php $tabs = ['daily'=>'Daily Collection','department'=>'Dept Revenue','doctor'=>'Doctor Collection','monthly'=>'Monthly P&L','pl'=>'Profit & Loss','balance'=>'Balance Sheet','cashflow'=>'Cash Flow','tax'=>'Tax Report']; @endphp
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">{{ $title }}</h2>
 <span style="flex:1"></span>
 <a class="btn btn-outline btn-sm" target="_blank" href="{{ route('billing.reports', request()->query() + ['pdf'=>1]) }}">Export PDF</a>
 <a class="btn btn-outline btn-sm" target="_blank" href="{{ route('billing.reports', request()->query() + ['export'=>1]) }}">Export CSV</a>
 <a class="btn btn-outline btn-sm" href="{{ route('billing.dashboard') }}">← Billing</a>
</div>

<div class="card" style="margin-bottom:14px">
 <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px">
  @foreach($tabs as $k=>$label)
   <a class="btn btn-sm {{ $report===$k?'':'btn-outline' }}" href="{{ route('billing.reports',['report'=>$k,'from'=>$from,'to'=>$to]) }}">{{ $label }}</a>
  @endforeach
 </div>
 <form method="GET" class="row" style="display:flex;gap:6px;align-items:center">
  <input type="hidden" name="report" value="{{ $report }}">
  <label style="margin:0">From</label><input type="date" name="from" value="{{ $from }}">
  <label style="margin:0">To</label><input type="date" name="to" value="{{ $to }}">
  <button class="btn btn-sm">Apply</button>
 </form>
</div>

<div class="card">
@if($report==='daily')
 <div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:14px">
  <div style="text-align:center"><div style="font-size:24px;font-weight:800">{{ number_format($invoiced,2) }}</div><div class="muted">Invoiced (Tk)</div></div>
  <div style="text-align:center"><div style="font-size:24px;font-weight:800;color:#166534">{{ number_format($received,2) }}</div><div class="muted">Collected (Tk)</div></div>
  <div style="text-align:center"><div style="font-size:24px;font-weight:800">{{ $count }}</div><div class="muted">Payments</div></div>
 </div>
 <h3>By payment method</h3>
 <table><tr><th>Method</th><th style="text-align:right">Payments</th><th style="text-align:right">Amount (Tk)</th></tr>
 @foreach($byMethod as $m)<tr><td>{{ ucfirst($m->method) }}</td><td style="text-align:right">{{ $m->c }}</td><td style="text-align:right"><b>{{ number_format($m->t,2) }}</b></td></tr>@endforeach
 </table>
 <h3 style="margin-top:14px">Daily breakdown</h3>
 <table><tr><th>Date</th><th style="text-align:right">Collected (Tk)</th></tr>
 @foreach($daily as $d)<tr><td>{{ $d->date }}</td><td style="text-align:right">{{ number_format($d->t,2) }}</td></tr>@endforeach
 </table>
@elseif(in_array($report,['department','doctor']))
 <div class="table-wrap"><table>
  <thead><tr><th>{{ $report==='department'?'Head':'Doctor' }}</th><th style="text-align:right">{{ $report==='department'?'Invoices':'Invoices' }}</th><th style="text-align:right">Invoiced (Tk)</th>@if($report==='doctor')<th style="text-align:right">Received (Tk)</th>@endif</tr></thead>
  <tbody>
  @forelse($rows as $r)
   <tr>
    <td><b>{{ $r['head'] ?? $r['doctor'] }}</b></td>
    <td style="text-align:right">{{ $r['count'] }}</td>
    <td style="text-align:right">{{ number_format($r['total'],2) }}</td>
    @if($report==='doctor')<td style="text-align:right">{{ number_format($r['received'],2) }}</td>@endif
   </tr>
  @empty<tr><td colspan="4" class="muted">No data.</td></tr>@endforelse
  </tbody>
 </table></div>
@elseif($report==='monthly')
 <div class="table-wrap"><table>
  <thead><tr><th>Month</th><th style="text-align:right">Income (Tk)</th><th style="text-align:right">Expense (Tk)</th><th style="text-align:right">Net (Tk)</th></tr></thead>
  <tbody>
  @php $months = $rows->pluck('m')->merge($expense->keys())->unique()->sort(); @endphp
  @forelse($months as $m)
   @php $inc = $rows->firstWhere('m',$m)->t ?? 0; $exp = $expense[$m] ?? 0; @endphp
   <tr><td>{{ $m }}</td><td style="text-align:right">{{ number_format($inc,2) }}</td><td style="text-align:right">{{ number_format($exp,2) }}</td><td style="text-align:right"><b>{{ number_format($inc-$exp,2) }}</b></td></tr>
  @empty<tr><td colspan="4" class="muted">No data.</td></tr>@endforelse
  </tbody>
 </table></div>
@elseif($report==='pl')
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
  <div><h3>Income</h3><table>
   @foreach($income as $r)<tr><td>{{ $r['name'] }}</td><td style="text-align:right">{{ number_format($r['amount'],2) }}</td></tr>@endforeach
   <tr><td><b>Total income</b></td><td style="text-align:right"><b>{{ number_format($totalIncome,2) }}</b></td></tr>
  </table></div>
  <div><h3>Expense</h3><table>
   @foreach($expense as $r)<tr><td>{{ $r['name'] }}</td><td style="text-align:right">{{ number_format($r['amount'],2) }}</td></tr>@endforeach
   <tr><td><b>Total expense</b></td><td style="text-align:right"><b>{{ number_format($totalExpense,2) }}</b></td></tr>
  </table></div>
 </div>
 <div style="margin-top:14px;padding:10px;background:#f0fdf4;border-radius:8px;text-align:center;font-size:18px">
  Net {{ $totalIncome >= $totalExpense ? 'Profit' : 'Loss' }}: <b>Tk {{ number_format(abs($totalIncome-$totalExpense),2) }}</b>
 </div>
@elseif($report==='balance')
 <div class="table-wrap"><table>
  <thead><tr><th>Account head</th><th>Type</th><th style="text-align:right">Debit (Tk)</th><th style="text-align:right">Credit (Tk)</th><th style="text-align:right">Net</th></tr></thead>
  <tbody>
  @forelse($rows as $r)
   <tr><td>{{ $r['name'] }}</td><td>{{ ucfirst($r['type']) }}</td><td style="text-align:right">{{ number_format($r['debit'],2) }}</td><td style="text-align:right">{{ number_format($r['credit'],2) }}</td><td style="text-align:right"><b>{{ number_format($r['debit']-$r['credit'],2) }}</b></td></tr>
  @empty<tr><td colspan="5" class="muted">No posted vouchers in period.</td></tr>@endforelse
  </tbody>
 </table></div>
 <p class="muted">Movement summary — for a full balance sheet, ensure opening balances are posted as journal vouchers.</p>
@elseif($report==='cashflow')
 <div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:14px">
  <div class="card" style="text-align:center"><div style="font-size:24px;font-weight:800;color:#166534">{{ number_format($inflows->sum(),2) }}</div><div class="muted">Cash inflows (Tk)</div></div>
  <div class="card" style="text-align:center"><div style="font-size:24px;font-weight:800;color:#dc2626">{{ number_format($outflows,2) }}</div><div class="muted">Cash outflows (Tk)</div></div>
  <div class="card" style="text-align:center"><div style="font-size:24px;font-weight:800">{{ number_format($net,2) }}</div><div class="muted">Net cash flow (Tk)</div></div>
 </div>
 <h3>Inflows by method</h3>
 <table>@foreach($inflows as $m=>$t)<tr><td>{{ ucfirst($m) }}</td><td style="text-align:right">{{ number_format($t,2) }}</td></tr>@endforeach</table>
@elseif($report==='tax')
 <div class="card" style="text-align:center;margin-bottom:12px"><div style="font-size:24px;font-weight:800">Tk {{ number_format($totalTax,2) }}</div><div class="muted">Total tax collected (invoice-level + item-level)</div></div>
 <div class="table-wrap"><table>
  <thead><tr><th>Month</th><th style="text-align:right">Invoices</th><th style="text-align:right">Tax (Tk)</th></tr></thead>
  <tbody>@foreach($rows as $r)<tr><td>{{ $r->m }}</td><td style="text-align:right">{{ $r->c }}</td><td style="text-align:right"><b>{{ number_format($r->t,2) }}</b></td></tr>@endforeach</tbody>
 </table></div>
@endif
</div>
@endsection
