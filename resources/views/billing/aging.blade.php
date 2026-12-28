@extends('layouts.app')
@section('title', 'Due Aging Report')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px">
 <h2 style="margin:0">Due Aging Report</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.due') }}">← Dues</a>
</div>

<div class="grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:14px">
 @foreach(['0-30'=>'Current','31-60'=>'31–60 days','61-90'=>'61–90 days','90+'=>'90+ days'] as $k=>$label)
 <div class="card" style="text-align:center"><div style="font-size:22px;font-weight:800;color:{{ $k==='90+'?'#dc2626':($k==='61-90'?'#d97706':'#166534') }}">{{ number_format($buckets[$k],2) }}</div><div class="muted">{{ $label }}</div></div>
 @endforeach
</div>

<div class="card">
 <div class="table-wrap"><table>
  <thead><tr><th>Invoice</th><th>Patient</th><th>Invoice date</th><th>Days overdue</th><th>Bucket</th><th style="text-align:right">Due (Tk)</th></tr></thead>
  <tbody>
  @forelse($rows as $r)
   <tr>
    <td><a href="{{ route('billing.show',$r['invoice']) }}"><b>{{ $r['invoice']->invoice_no }}</b></a></td>
    <td>{{ $r['invoice']->patient->full_name ?? '—' }}</td>
    <td>{{ $r['invoice']->date->format('d M y') }}</td>
    <td>{{ $r['days'] }}</td>
    <td><span class="badge" style="background:{{ $r['bucket']==='90+'?'#fee2e2':($r['bucket']==='61-90'?'#fef3c7':'#dcfce7') }}">{{ $r['bucket'] }}</span></td>
    <td style="text-align:right"><b>{{ number_format($r['due'],2) }}</b></td>
   </tr>
  @empty<tr><td colspan="6" class="muted">No dues.</td></tr>@endforelse
  </tbody>
 </table></div>
</div>
@endsection
