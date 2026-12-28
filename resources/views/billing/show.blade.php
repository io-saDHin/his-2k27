@extends('layouts.app')
@section('title', $invoice->invoice_no)
@section('content')
<style>@media (max-width:900px){.bill-grid{grid-template-columns:1fr !important}}</style>
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#1d4ed8,#1e40af);border:none">
 <div>
  <h2 style="margin:0;color:#fff">🧾 {{ $invoice->invoice_no }}</h2>
  <div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap">
   <span class="badge" style="background:#fff;color:#1e40af">{{ ucfirst($invoice->service_type ?? 'general') }}</span>
   <span class="badge" style="background:{{ $invoice->status === 'paid' ? '#22c55e' : ($invoice->status === 'partial' ? '#f59e0b' : ($invoice->status === 'cancelled' ? '#64748b' : '#ef4444')) }};color:#fff">{{ ucfirst($invoice->status) }}</span>
   @if($invoice->discount_status==='pending')<span class="badge" style="background:#fef3c7;color:#92400e">Discount pending approval</span>@endif
  </div>
 </div>
 <div style="display:flex;gap:8px;flex-wrap:wrap">
  <a class="btn" style="background:#fff;color:#1e40af" href="{{ route('billing.print',$invoice) }}">🖨️ Print</a>
  <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('billing.print.pdf',$invoice) }}">PDF</a>
  <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('billing.dashboard') }}">← Billing</a>
 </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:14px" class="bill-grid">
 <div>
  <div class="card">
   <h3>Patient &amp; Invoice</h3>
   <table>
    <tr><td class="muted">Patient</td><td><b>{{ $invoice->patient->full_name ?? '—' }}</b> <span class="muted">{{ $invoice->patient->patient_no ?? '' }}</span></td></tr>
    <tr><td class="muted">Phone</td><td>{{ $invoice->patient->phone ?? '—' }}</td></tr>
    <tr><td class="muted">Doctor</td><td>{{ $invoice->doctor->name ?? '—' }}</td></tr>
    <tr><td class="muted">Guarantor</td><td>{{ $invoice->guarantor ? $invoice->guarantor->name . ($invoice->guarantor->company ? ' ('.$invoice->guarantor->company.')' : '') : 'Self pay' }}</td></tr>
    @if($invoice->health_card_id)<tr><td class="muted">Health Card</td><td><b>{{ $invoice->healthCard->card_no ?? '' }}</b> <span class="muted">— member discount applied</span></td></tr>@endif
    <tr><td class="muted">Date</td><td>{{ $invoice->date->format('d M Y H:i') }}</td></tr>
    <tr><td class="muted">Due date</td><td>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td></tr>
    <tr><td class="muted">Counter</td><td>{{ $invoice->counter ?? '—' }}</td></tr>
    <tr><td class="muted">Created by</td><td>{{ $invoice->creator->name ?? '—' }}</td></tr>
    @if($invoice->notes)<tr><td class="muted">Notes</td><td>{{ $invoice->notes }}</td></tr>@endif
   </table>
  </div>

  <div class="card">
   <h3>Items</h3>
   <div class="table-wrap"><table>
    <thead><tr><th>Description</th><th>Qty</th><th>Price</th><th>Discount</th><th>Tax</th><th>Amount</th></tr></thead>
    <tbody>
    @foreach($invoice->items as $it)
     <tr><td>{{ $it->description }}</td><td>{{ $it->quantity }}</td><td>{{ number_format($it->unit_price,2) }}</td><td>{{ number_format($it->discount ?? 0,2) }}</td><td>{{ number_format($it->tax ?? 0,2) }}</td><td>{{ number_format($it->amount,2) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot>
     <tr><td colspan="5" style="text-align:right">Subtotal</td><td>{{ number_format($invoice->subtotal,2) }}</td></tr>
     <tr><td colspan="5" style="text-align:right">Discount{{ $invoice->discountType ? ' ('.$invoice->discountType->name.')' : '' }}</td><td>-{{ number_format($invoice->discount,2) }}</td></tr>
     <tr><td colspan="5" style="text-align:right">Tax</td><td>{{ number_format($invoice->tax,2) }}</td></tr>
     <tr><td colspan="5" style="text-align:right"><b>Total</b></td><td><b>{{ number_format($invoice->total,2) }}</b></td></tr>
     <tr><td colspan="5" style="text-align:right">Received</td><td>{{ number_format($invoice->amount_received,2) }}</td></tr>
     <tr><td colspan="5" style="text-align:right"><b>Balance</b></td><td><b style="color:#b45309">{{ number_format($invoice->total-$invoice->amount_received,2) }}</b></td></tr>
    </tfoot>
   </table></div>
   @if($invoice->discount_status==='pending')
    <div class="alert" style="background:#fef3c7;color:#92400e;margin-top:10px">
     Discount <b>{{ $invoice->discountType->name ?? '' }}</b> requires approval.
     <form method="POST" action="{{ route('billing.discount.decide',[$invoice,'approved']) }}" style="display:inline">@csrf
      <input type="hidden" name="decision" value="approved"><button class="btn btn-primary btn-sm">Approve</button></form>
     <form method="POST" action="{{ route('billing.discount.decide',[$invoice,'rejected']) }}" style="display:inline">@csrf
      <button class="btn btn-outline btn-sm">Reject</button></form>
    </div>
   @endif
  </div>
 </div>

 <div>
  <div class="card">
   <h3>Record Payment</h3>
   @if($invoice->status==='cancelled')<p class="muted">Invoice cancelled.</p>
   @elseif($invoice->amount_received >= $invoice->total - 0.001)<p class="muted">Fully paid.</p>
   @else
    <form method="POST" action="{{ route('billing.payments.store',$invoice) }}">@csrf
     <label>Amount (Tk)</label><input type="number" step="0.01" min="0.01" max="{{ $invoice->total-$invoice->amount_received }}" name="amount" value="{{ number_format($invoice->total-$invoice->amount_received,2,'.','') }}" required>
     <label>Method</label>
     <select name="method"><option value="cash">Cash</option><option value="card">Card</option><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="bank">Bank Transfer</option></select>
     <label>Date</label><input type="date" name="date" value="{{ today()->toDateString() }}" required>
     <label>Reference / Txn ID</label><input name="reference" placeholder="Optional">
     <label>Received By</label><input name="received_by" value="{{ auth()->user()->name }}">
     <button class="btn btn-primary" style="width:100%">Collect Payment</button>
    </form>
    @if(!$openRegister && $invoice->amount_received < $invoice->total)<p class="muted" style="font-size:12px;margin-top:6px">No cash register open — cash payments won't be tied to a session.</p>@endif
   @endif
  </div>

  <div class="card">
   <h3>Payments</h3>
   <table>
    @forelse($invoice->payments->sortByDesc('date') as $p)
    <tr><td>{{ $p->date->format('d M y') }}</td><td>{{ ucfirst($p->method) }}</td><td><b>{{ number_format($p->amount,2) }}</b></td><td><a class="btn btn-outline btn-sm" href="{{ route('billing.receipt',$p) }}">Receipt</a> <a class="btn btn-outline btn-sm" href="{{ route('billing.receipt.pdf',$p) }}">PDF</a></td></tr>
    @empty<tr><td colspan="4" class="muted">No payments yet.</td></tr>@endforelse
   </table>
  </div>

  @if($refunds->isNotEmpty())
  <div class="card">
   <h3>Refunds</h3>
   <table>@foreach($refunds as $r)
    <tr><td>{{ $r->refund_no }}</td><td>{{ number_format($r->amount,2) }}</td><td><span class="badge">{{ ucfirst($r->status) }}</span></td></tr>
   @endforeach</table>
  </div>
  @endif
 </div>
</div>
@endsection
