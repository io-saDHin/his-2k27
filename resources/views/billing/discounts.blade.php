@extends('layouts.app')
@section('title', 'Discount Management')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Discount Management</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.discount-report') }}">Usage Report</a>
 <a class="btn btn-outline" href="{{ route('billing.dashboard') }}">← Billing</a>
</div>

@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

@if($pending->isNotEmpty())
<div class="card" style="border-left:4px solid #d97706">
 <h3>Pending Discount Approvals ({{ $pending->count() }})</h3>
 <table>
  <tr><th>Invoice</th><th>Patient</th><th>Discount</th><th>Invoice total</th><th>Date</th><th></th></tr>
  @foreach($pending as $i)
  <tr>
   <td><a href="{{ route('billing.show',$i) }}"><b>{{ $i->invoice_no }}</b></a></td>
   <td>{{ $i->patient->full_name ?? '—' }}</td>
   <td>{{ $i->discountType->name ?? '—' }} (-{{ number_format($i->discount,2) }})</td>
   <td>{{ number_format($i->total,2) }}</td>
   <td>{{ $i->date->format('d M y') }}</td>
   <td>
    <form method="POST" action="{{ route('billing.discount.decide',[$i,'approved']) }}" style="display:inline">@csrf
     <input type="hidden" name="decision" value="approved"><button class="btn btn-sm">Approve</button></form>
    <form method="POST" action="{{ route('billing.discount.decide',[$i,'rejected']) }}" style="display:inline">@csrf
     <button class="btn btn-sm btn-outline">Reject</button></form>
   </td>
  </tr>
  @endforeach
 </table>
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
 <div class="card">
  <h3>Discount Types</h3>
  <form method="POST" action="{{ route('billing.discounts.store') }}" class="row" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">@csrf
   <input name="name" placeholder="Name (e.g. Doctor Referred)" required style="flex:2;min-width:140px">
   <input name="code" placeholder="Code" required style="width:90px">
   <select name="kind" style="width:110px"><option value="percent">Percent</option><option value="fixed">Fixed Tk</option></select>
   <input name="value" type="number" step="0.01" min="0" placeholder="Value" required style="width:90px">
   <label style="display:flex;gap:4px;align-items:center;font-size:13px"><input type="checkbox" name="requires_approval" value="1" style="width:auto"> Needs approval</label>
   <button class="btn btn-sm">Add</button>
  </form>
  <table>
   <tr><th>Name</th><th>Code</th><th>Type</th><th>Value</th><th>Approval</th><th>Used</th><th>Active</th></tr>
   @foreach($types as $t)
   <tr><td>{{ $t->name }}</td><td>{{ $t->code }}</td><td>{{ $t->kind }}</td><td>{{ $t->kind==='percent' ? $t->value.'%' : number_format($t->value,2) }}</td>
    <td>{{ $t->requires_approval ? 'Yes' : 'No' }}</td><td>{{ $t->invoices_count }}</td><td>{{ $t->active ? 'Yes' : 'No' }}</td></tr>
   @endforeach
  </table>
 </div>
 <div class="card">
  <h3>How it works</h3>
  <ul style="font-size:13.5px;line-height:1.7">
   <li>Select a discount type when creating an invoice — percent or fixed amount is computed automatically.</li>
   <li>Types marked <b>needs approval</b> put the invoice discount into <i>pending</i> — approve/reject here or on the invoice page.</li>
   <li>Rejected discounts stay recorded but flagged; usage report counts approved applications only.</li>
  </ul>
  <p class="muted">Discount types are also manageable under <b>Accounts → Discount Types</b> isn't needed — this page is the manager.</p>
 </div>
</div>
@endsection
