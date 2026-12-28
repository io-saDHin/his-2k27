@extends('layouts.app')
@section('title', 'Billing & Accounts')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Billing &amp; Accounts</h2>
 <span style="flex:1"></span>
 <a class="btn" href="{{ route('billing.create') }}">+ New Invoice</a>
 <a class="btn btn-outline" href="{{ route('billing.due') }}">Outstanding Dues</a>
 <a class="btn btn-outline" href="{{ route('billing.aging') }}">Due Aging</a>
 <a class="btn btn-outline" href="{{ route('billing.discounts') }}">Discounts</a>
 <a class="btn btn-outline" href="{{ route('billing.refunds') }}">Refunds</a>
 <a class="btn btn-outline" href="{{ route('billing.cash') }}">Cash Register</a>
 <a class="btn btn-outline" href="{{ route('billing.reports') }}">Financial Reports</a>
</div>

<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px">
 <div class="card" style="text-align:center"><div style="font-size:26px;font-weight:800">{{ number_format($todayCollection,2) }}</div><div class="muted">Collected today (Tk)</div></div>
 <div class="card" style="text-align:center"><div style="font-size:26px;font-weight:800;color:#b45309">{{ number_format($outstanding,2) }}</div><div class="muted">Total outstanding (Tk)</div></div>
 <div class="card" style="text-align:center"><div style="font-size:26px;font-weight:800">{{ $openRegister ? 'OPEN' : '—' }}</div><div class="muted">Cash register {{ $openRegister ? "({$openRegister->counter})" : '' }}</div></div>
 <div class="card" style="text-align:center"><div style="font-size:26px;font-weight:800;color:#dc2626">{{ $pendingRefunds }}</div><div class="muted">Pending refunds</div></div>
 <div class="card" style="text-align:center"><div style="font-size:26px;font-weight:800;color:#d97706">{{ $pendingDiscounts }}</div><div class="muted">Discounts awaiting approval</div></div>
</div>

<div class="card">
 <h3>Recent Invoices</h3>
 <div class="table-wrap"><table>
  <thead><tr><th>Invoice</th><th>Patient</th><th>Date</th><th>Total</th><th>Received</th><th>Balance</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse($recent as $i)
   <tr>
    <td><a href="{{ route('billing.show',$i) }}"><b>{{ $i->invoice_no }}</b></a></td>
    <td>{{ $i->patient->full_name ?? '—' }} <span class="muted">{{ $i->patient->patient_no ?? '' }}</span></td>
    <td>{{ $i->date->format('d M y') }}</td>
    <td>{{ number_format($i->total,2) }}</td>
    <td>{{ number_format($i->amount_received,2) }}</td>
    <td>{{ number_format($i->total-$i->amount_received,2) }}</td>
    <td><span class="badge">{{ ucfirst($i->status) }}</span></td>
    <td><a class="btn btn-outline btn-sm" href="{{ route('billing.print',$i) }}">Print</a></td>
   </tr>
  @empty<tr><td colspan="8" class="muted">No invoices yet.</td></tr>@endforelse
  </tbody>
 </table></div>
 <p class="muted" style="margin-top:8px">All invoices: <a href="{{ route('his.index','invoices') }}">Invoices module</a></p>
</div>
@endsection
