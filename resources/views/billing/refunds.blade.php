@extends('layouts.app')
@section('title', 'Refunds')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Refund Management</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.refund-report') }}">Refund Report</a>
 <a class="btn btn-outline" href="{{ route('billing.dashboard') }}">← Billing</a>
</div>

@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card" style="margin-bottom:14px">
 <h3>New Refund Request</h3>
 <form method="POST" action="{{ route('billing.refunds.store') }}" class="row" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">@csrf
  <div><label>Invoice</label>
   <select name="invoice_id" required style="min-width:220px">
    <option value="">— select paid invoice —</option>
    @foreach($invoices as $i)<option value="{{ $i->id }}">{{ $i->invoice_no }} · {{ number_format($i->total-$i->amount_received,2) }} due · paid {{ number_format($i->amount_received,2) }}</option>@endforeach
   </select></div>
  <div><label>Amount (Tk)</label><input type="number" step="0.01" min="0.01" name="amount" required style="width:110px"></div>
  <div><label>Method</label><select name="method"><option value="cash">Cash</option><option value="card">Card</option><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="bank">Bank</option></select></div>
  <div style="flex:2;min-width:200px"><label>Reason</label><input name="reason" required placeholder="e.g. Duplicate charge, cancelled service"></div>
  <button class="btn">Request Refund</button>
 </form>
</div>

<div class="card">
 <h3>Refund Requests</h3>
 <div class="table-wrap"><table>
  <thead><tr><th>Refund #</th><th>Invoice</th><th>Patient</th><th>Amount</th><th>Reason</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead>
  <tbody>
  @forelse($refunds as $r)
   <tr>
    <td><b>{{ $r->refund_no }}</b></td>
    <td>{{ $r->invoice->invoice_no ?? '—' }}</td>
    <td>{{ $r->patient->full_name ?? '—' }}</td>
    <td><b>{{ number_format($r->amount,2) }}</b> <span class="muted">{{ ucfirst($r->method) }}</span></td>
    <td class="muted">{{ \Illuminate\Support\Str::limit($r->reason,50) }}</td>
    <td><span class="badge" style="background:{{ $r->status==='processed'?'#dcfce7':($r->status==='rejected'?'#fee2e2':'#fef3c7') }}">{{ ucfirst($r->status) }}</span></td>
    <td class="muted">{{ $r->requester->name ?? '—' }}<br>{{ $r->created_at->format('d M y') }}</td>
    <td style="white-space:nowrap">
     @if($r->status==='pending')
      <form method="POST" action="{{ route('billing.refunds.action',[$r,'approve']) }}" style="display:inline">@csrf<button class="btn btn-sm">Approve</button></form>
      <form method="POST" action="{{ route('billing.refunds.action',[$r,'reject']) }}" style="display:inline">@csrf<button class="btn btn-sm btn-outline">Reject</button></form>
     @elseif($r->status==='approved')
      <form method="POST" action="{{ route('billing.refunds.action',[$r,'process']) }}" style="display:inline">@csrf<button class="btn btn-sm">Process payout</button></form>
      <form method="POST" action="{{ route('billing.refunds.action',[$r,'reject']) }}" style="display:inline">@csrf<button class="btn btn-sm btn-outline">Reject</button></form>
     @else<span class="muted">{{ $r->processed_at?->format('d M y') }}</span>@endif
    </td>
   </tr>
  @empty<tr><td colspan="8" class="muted">No refund requests.</td></tr>@endforelse
  </tbody>
 </table></div>
 {{ $refunds->links() }}
</div>
@endsection
