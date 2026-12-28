<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
 body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}
 h1{font-size:18px;margin:0}
 table{width:100%;border-collapse:collapse}
 th,td{border:1px solid #ccc;padding:5px 7px;text-align:left;font-size:11.5px}
 .head{width:100%}.head td{border:none;padding:0;vertical-align:top}
 .muted{color:#666;font-size:10.5px}
 .tot td{border:none;text-align:right;padding:2px 7px}
 .tot .grand{font-size:15px;font-weight:bold}
</style></head><body>
<table class="head"><tr>
 <td style="width:60%"><h1>{{ \App\Models\Setting::get('hospital.name', config('app.name')) }}</h1><div class="muted">Tax Invoice</div></td>
 <td style="text-align:right"><div style="font-size:17px;font-weight:bold">{{ $invoice->invoice_no }}</div><div class="muted">{{ $invoice->date->format('d M Y H:i') }}</div></td>
</tr></table>
<table style="margin-top:10px"><tr>
 <td style="width:50%;border:none;padding:0 10px 0 0;vertical-align:top">
  <b>Bill To</b><br>{{ $invoice->patient->full_name ?? '—' }}<br>
  UHID: {{ $invoice->patient->patient_no ?? '—' }}<br>{{ $invoice->patient->address ?? '' }}<br>{{ $invoice->patient->phone ?? '' }}
 </td>
 <td style="border:none;padding:0;vertical-align:top">
  <b>Invoice Details</b><br>
  Service: {{ \App\Http\Controllers\BillingController::SERVICE_TYPES[$invoice->service_type] ?? ucfirst($invoice->service_type ?? 'General') }}<br>
  Doctor: {{ $invoice->doctor->name ?? '—' }}<br>
  Guarantor: {{ $invoice->guarantor ? $invoice->guarantor->name . ($invoice->guarantor->company ? ' ('.$invoice->guarantor->company.')' : '') : 'Self' }}<br>
  Status: {{ ucfirst($invoice->status) }}
  @if($invoice->discount_status==='approved' && $invoice->discountType) · Discount: {{ $invoice->discountType->name }}@endif
 </td>
</tr></table>
<table style="margin-top:10px">
 <tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Tax</th><th style="text-align:right">Amount</th></tr>
 @foreach($invoice->items as $it)
 <tr><td>{{ $it->description }}</td><td>{{ $it->quantity }}</td><td>{{ number_format($it->unit_price,2) }}</td><td>{{ number_format($it->discount ?? 0,2) }}</td><td>{{ number_format($it->tax ?? 0,2) }}</td><td style="text-align:right">{{ number_format($it->amount,2) }}</td></tr>
 @endforeach
</table>
<table class="tot" style="margin-top:8px;width:45%;margin-left:auto">
 <tr><td>Subtotal:</td><td style="text-align:right">{{ number_format($invoice->subtotal,2) }}</td></tr>
 <tr><td>Discount:</td><td style="text-align:right">-{{ number_format($invoice->discount,2) }}</td></tr>
 <tr><td>Tax:</td><td style="text-align:right">{{ number_format($invoice->tax,2) }}</td></tr>
 <tr class="grand"><td>TOTAL:</td><td style="text-align:right">{{ number_format($invoice->total,2) }}</td></tr>
 <tr><td>Paid:</td><td style="text-align:right">{{ number_format($invoice->amount_received,2) }}</td></tr>
 <tr class="grand"><td>Balance:</td><td style="text-align:right">{{ number_format($invoice->total-$invoice->amount_received,2) }}</td></tr>
</table>
@if($invoice->payments->isNotEmpty())
 <div style="margin-top:12px"><b>Payments</b>
 <table style="margin-top:4px"><tr><th>Date</th><th>Method</th><th>Ref</th><th style="text-align:right">Amount</th></tr>
 @foreach($invoice->payments->sortBy('date') as $p)
 <tr><td>{{ $p->date->format('d M Y') }}</td><td>{{ ucfirst($p->method) }}</td><td>{{ $p->reference ?? '—' }}</td><td style="text-align:right">{{ number_format($p->amount,2) }}</td></tr>
 @endforeach</table></div>
@endif
<div class="muted" style="margin-top:14px;text-align:center">Computer-generated invoice · {{ now()->format('d M Y H:i') }}</div>
</body></html>
