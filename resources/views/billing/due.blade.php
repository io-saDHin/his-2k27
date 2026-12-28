@extends('layouts.app')
@section('title', 'Outstanding Dues')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Outstanding Dues</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.aging') }}">Aging Report</a>
 <a class="btn btn-outline" href="{{ route('billing.dashboard') }}">← Billing</a>
</div>

<div class="card">
 <h3>Patient-wise Outstanding ({{ $byPatient->count() }} patients)</h3>
 <div class="table-wrap"><table>
  <thead><tr><th>Patient</th><th>UHID</th><th>Invoices</th><th>Guarantor</th><th>Oldest due</th><th style="text-align:right">Balance (Tk)</th><th></th></tr></thead>
  <tbody>
  @forelse($byPatient as $row)
   <tr>
    <td><b>{{ $row['patient']->full_name ?? '—' }}</b></td>
    <td>{{ $row['patient']->patient_no ?? '—' }}</td>
    <td>{{ $row['count'] }}</td>
    <td class="muted">{{ $row['guarantor'] ? $row['guarantor']->name . ($row['guarantor']->company ? ' ('.$row['guarantor']->company.')' : '') : 'Self' }}</td>
    <td>{{ \Carbon\Carbon::parse($row['oldest'])->format('d M y') }}</td>
    <td style="text-align:right"><b style="color:#b45309">{{ number_format($row['due'],2) }}</b></td>
    <td>
     @if($row['patient']->phone)
     <form method="POST" action="{{ route('billing.smsDue',$row['patient']->id) }}" style="display:inline">@csrf
      <button class="btn btn-outline btn-sm">SMS reminder</button></form>
     @endif
    </td>
   </tr>
  @empty<tr><td colspan="7" class="muted">No outstanding dues. 🎉</td></tr>@endforelse
  </tbody>
 </table></div>
</div>

<div class="card">
 <h3>Unpaid / Partial Invoices</h3>
 <div class="table-wrap"><table>
  <thead><tr><th>Invoice</th><th>Patient</th><th>Date</th><th>Total</th><th>Received</th><th>Balance</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @foreach($invoices as $i)
   <tr>
    <td><a href="{{ route('billing.show',$i) }}"><b>{{ $i->invoice_no }}</b></a></td>
    <td>{{ $i->patient->full_name ?? '—' }}</td>
    <td>{{ $i->date->format('d M y') }}</td>
    <td>{{ number_format($i->total,2) }}</td>
    <td>{{ number_format($i->amount_received,2) }}</td>
    <td><b>{{ number_format($i->total-$i->amount_received,2) }}</b></td>
    <td><span class="badge">{{ ucfirst($i->status) }}</span></td>
    <td><a class="btn btn-outline btn-sm" href="{{ route('billing.show',$i) }}">Collect</a></td>
   </tr>
  @endforeach
  </tbody>
 </table></div>
</div>
@endsection
