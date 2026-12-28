<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice {{ $invoice->invoice_no }}</title>
<style>
 body{font-family:system-ui,sans-serif;max-width:800px;margin:24px auto;color:#111}
 h1{font-size:20px} table{width:100%;border-collapse:collapse;font-size:13px}
 th,td{border:1px solid #ddd;padding:6px 8px;text-align:left}
 .head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px}
 .muted{color:#666;font-size:12px}
 .tot td{border:none;text-align:right;padding:3px 8px}
 .brand{color:#0f766e}
 @media print{.noprint{display:none}}
</style></head><body>
<div class="noprint" style="margin-bottom:14px;display:flex;gap:10px">
 <button onclick="window.print()">🖨 Print</button>
 <a href="{{ route('billing.show', $invoice) }}">← Back to Invoice</a>
 <a href="{{ route('billing.dashboard') }}">Billing</a>
</div>
<div class="head">
 <div>
  <h1 class="brand">{{ \App\Models\Setting::get('hospital.name', config('app.name')) }}</h1>
  <div class="muted">Tax Invoice / Receipt</div>
 </div>
 <div style="text-align:right">
  <div style="font-size:22px;font-weight:800">{{ $invoice->invoice_no }}</div>
  <div class="muted">{{ $invoice->date->format('d M Y H:i') }}</div>
  @php
   $qr = '';
   try { $qr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(90), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString(route('billing.show',$invoice)); } catch (\Throwable $e) {}
  @endphp
  @if($qr)<div>{!! $qr !!}</div>@endif
 </div>
</div>
<table>
 <tr><th>Bill To</th><th>Details</th></tr>
 <tr>
  <td>
   <b>{{ $invoice->patient->full_name ?? '—' }}</b><br>
   UHID: {{ $invoice->patient->patient_no ?? '—' }}<br>
   {{ $invoice->patient->address ?? '' }}<br>
   {{ $invoice->patient->phone ?? '' }}
  </td>
  <td>
   Service: {{ \App\Http\Controllers\BillingController::SERVICE_TYPES[$invoice->service_type] ?? ucfirst($invoice->service_type ?? 'General') }}<br>
   Doctor: {{ $invoice->doctor->name ?? '—' }}<br>
   Guarantor: {{ $invoice->guarantor ? $invoice->guarantor->name . ($invoice->guarantor->company ? ' ('.$invoice->guarantor->company.')' : '') : 'Self' }}<br>
   Status: {{ ucfirst($invoice->status) }}
   @if($invoice->discount_status==='pending') · Discount pending @elseif($invoice->discount_status==='approved' && $invoice->discountType) · Discount: {{ $invoice->discountType->name }} @endif
  </td>
 </tr>
</table>
<table style="margin-top:12px">
 <tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Tax</th><th>Amount</th></tr>
 @foreach($invoice->items as $it)
 <tr><td>{{ $it->description }}</td><td>{{ $it->quantity }}</td><td>{{ number_format($it->unit_price,2) }}</td><td>{{ number_format($it->discount ?? 0,2) }}</td><td>{{ number_format($it->tax ?? 0,2) }}</td><td>{{ number_format($it->amount,2) }}</td></tr>
 @endforeach
</table>
<table class="tot" style="margin-top:8px">
 <tr><td>Subtotal: <b>{{ number_format($invoice->subtotal,2) }}</b></td></tr>
 <tr><td>Discount: <b>-{{ number_format($invoice->discount,2) }}</b></td></tr>
 <tr><td>Tax: <b>{{ number_format($invoice->tax,2) }}</b></td></tr>
 <tr><td style="font-size:16px">TOTAL: <b>{{ number_format($invoice->total,2) }}</b></td></tr>
 <tr><td>Paid: <b>{{ number_format($invoice->amount_received,2) }}</b> &nbsp;·&nbsp; Balance: <b>{{ number_format($invoice->total-$invoice->amount_received,2) }}</b></td></tr>
</table>
@if($invoice->payments->isNotEmpty())
 <h3 style="margin-top:14px;font-size:14px">Payments</h3>
 <table><tr><th>Date</th><th>Method</th><th>Ref</th><th>Amount</th></tr>
 @foreach($invoice->payments->sortBy('date') as $p)
 <tr><td>{{ $p->date->format('d M Y') }}</td><td>{{ ucfirst($p->method) }}</td><td>{{ $p->reference ?? '—' }}</td><td>{{ number_format($p->amount,2) }}</td></tr>
 @endforeach</table>
@endif
<p class="muted" style="margin-top:18px;text-align:center">Thank you for your visit. This is a computer-generated invoice.</p>
<button class="noprint" onclick="window.print()" style="padding:8px 20px;margin-top:10px">Print</button>
</body></html>
