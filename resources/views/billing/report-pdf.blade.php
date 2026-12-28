<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
 body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111}
 h1{font-size:16px;margin:0}
 h2{font-size:13px;margin:14px 0 6px;color:#334155}
 table{width:100%;border-collapse:collapse}
 th,td{border:1px solid #ccc;padding:4px 6px;text-align:left}
 th{background:#f1f5f9}
 .muted{color:#666;font-size:10px}
 .r{text-align:right}
 .cols{width:100%}.cols td{border:none;vertical-align:top;width:50%;padding:0 8px 0 0}
</style></head><body>
<h1>{{ \App\Models\Setting::get('hospital.name', config('app.name')) }}</h1>
<div class="muted">{{ $title }} · {{ $from }} → {{ $to }} · Generated {{ now()->format('d M Y H:i') }}</div>

@if($report==='daily')
<h2>Summary</h2>
<table><tr><th>Invoiced (Tk)</th><th>Collected (Tk)</th><th>Payments</th></tr>
<tr><td class="r">{{ number_format($invoiced,2) }}</td><td class="r">{{ number_format($received,2) }}</td><td class="r">{{ $count }}</td></tr></table>
<h2>By method</h2>
<table><tr><th>Method</th><th class="r">Count</th><th class="r">Amount</th></tr>
@foreach($byMethod as $m)<tr><td>{{ ucfirst($m->method) }}</td><td class="r">{{ $m->c }}</td><td class="r">{{ number_format($m->t,2) }}</td></tr>@endforeach</table>
<h2>Daily</h2>
<table><tr><th>Date</th><th class="r">Collected</th></tr>
@foreach($daily as $d)<tr><td>{{ $d->date }}</td><td class="r">{{ number_format($d->t,2) }}</td></tr>@endforeach</table>

@elseif(in_array($report,['department','doctor']))
<table><tr><th>{{ $report==='department'?'Head':'Doctor' }}</th><th class="r">Count</th><th class="r">Invoiced</th>@if($report==='doctor')<th class="r">Received</th>@endif</tr>
@foreach($rows as $r)<tr><td>{{ $r['head'] ?? $r['doctor'] }}</td><td class="r">{{ $r['count'] }}</td><td class="r">{{ number_format($r['total'],2) }}</td>@if($report==='doctor')<td class="r">{{ number_format($r['received'],2) }}</td>@endif</tr>@endforeach</table>

@elseif($report==='monthly')
<table><tr><th>Month</th><th class="r">Income</th><th class="r">Expense</th><th class="r">Net</th></tr>
@php $months = $rows->pluck('m')->merge($expense->keys())->unique()->sort(); @endphp
@foreach($months as $m)@php $inc=$rows->firstWhere('m',$m)->t??0; $exp=$expense[$m]??0; @endphp
<tr><td>{{ $m }}</td><td class="r">{{ number_format($inc,2) }}</td><td class="r">{{ number_format($exp,2) }}</td><td class="r">{{ number_format($inc-$exp,2) }}</td></tr>@endforeach</table>

@elseif($report==='pl')
<table class="cols"><tr>
<td><h2>Income</h2><table><tr><th>Head</th><th class="r">Amount</th></tr>
@foreach($income as $r)<tr><td>{{ $r['name'] }}</td><td class="r">{{ number_format($r['amount'],2) }}</td></tr>@endforeach
<tr><td><b>Total</b></td><td class="r"><b>{{ number_format($totalIncome,2) }}</b></td></tr></table></td>
<td><h2>Expense</h2><table><tr><th>Head</th><th class="r">Amount</th></tr>
@foreach($expense as $r)<tr><td>{{ $r['name'] }}</td><td class="r">{{ number_format($r['amount'],2) }}</td></tr>@endforeach
<tr><td><b>Total</b></td><td class="r"><b>{{ number_format($totalExpense,2) }}</b></td></tr></table></td>
</tr></table>
<p><b>Net {{ $totalIncome >= $totalExpense ? 'Profit' : 'Loss' }}: Tk {{ number_format(abs($totalIncome-$totalExpense),2) }}</b></p>

@elseif($report==='balance')
<table><tr><th>Account head</th><th>Type</th><th class="r">Debit</th><th class="r">Credit</th><th class="r">Net</th></tr>
@foreach($rows as $r)<tr><td>{{ $r['name'] }}</td><td>{{ ucfirst($r['type']) }}</td><td class="r">{{ number_format($r['debit'],2) }}</td><td class="r">{{ number_format($r['credit'],2) }}</td><td class="r">{{ number_format($r['debit']-$r['credit'],2) }}</td></tr>@endforeach</table>

@elseif($report==='cashflow')
<table><tr><th>Cash inflows</th><th class="r">Amount</th></tr>
@foreach($inflows as $m=>$t)<tr><td>{{ ucfirst($m) }}</td><td class="r">{{ number_format($t,2) }}</td></tr>@endforeach
<tr><td><b>Total inflows</b></td><td class="r"><b>{{ number_format($inflows->sum(),2) }}</b></td></tr></table>
<table style="margin-top:8px"><tr><th>Cash outflows (payment vouchers)</th><th class="r">Amount</th></tr>
<tr><td>Total outflows</td><td class="r">{{ number_format($outflows,2) }}</td></tr>
<tr><td><b>Net cash flow</b></td><td class="r"><b>{{ number_format($net,2) }}</b></td></tr></table>

@elseif($report==='tax')
<p>Total tax collected: <b>Tk {{ number_format($totalTax,2) }}</b></p>
<table><tr><th>Month</th><th class="r">Invoices</th><th class="r">Tax</th></tr>
@foreach($rows as $r)<tr><td>{{ $r->m }}</td><td class="r">{{ $r->c }}</td><td class="r">{{ number_format($r->t,2) }}</td></tr>@endforeach</table>
@endif
</body></html>
