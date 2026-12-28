<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Receipt {{ $invoice->invoice_no }}</title>
<style>
body{font-family:system-ui,sans-serif;max-width:640px;margin:24px auto;padding:0 16px}
h1{font-size:20px;border-bottom:3px solid #0e6ba8;padding-bottom:8px}
table{width:100%;border-collapse:collapse;margin:14px 0;font-size:14px}
th,td{border:1px solid #ccc;padding:8px;text-align:left}
th{background:#f0f4f8}.muted{color:#666;font-size:13px}
@media print{.no-print{display:none}body{margin:0}}
</style></head><body>
<div style="text-align:center;border-bottom:3px solid #0e6ba8;padding-bottom:10px;margin-bottom:14px">
 <h1 style="margin:0">{{ \App\Models\Setting::get('hospital.name','Hospital') }}</h1>
 <div class="muted">{{ \App\Models\Setting::get('hospital.address','') }}@if(\App\Models\Setting::get('hospital.phone')) · Tel: {{ \App\Models\Setting::get('hospital.phone') }}@endif</div>
 <div style="font-weight:700;letter-spacing:.08em;margin-top:4px">PAYMENT RECEIPT</div>
</div>
<p><b>Invoice:</b> {{ $invoice->invoice_no }} · <b>Date:</b> {{ $invoice->date->format('d M Y') }}<br>
<b>Patient:</b> {{ $invoice->patient->full_name }} ({{ $invoice->patient->patient_no }})</p>
<table><tr><th>Description</th><th>Amount</th></tr>
@foreach($invoice->items as $it)<tr><td>{{ $it->description ?? $it->item ?? 'Item' }}</td><td>Tk {{ number_format($it->amount ?? $it->price ?? 0,2) }}</td></tr>@endforeach
<tr><td><b>Total</b></td><td><b>Tk {{ number_format($invoice->total,2) }}</b></td></tr>
<tr><td>Discount</td><td>Tk {{ number_format($invoice->discount ?? 0,2) }}</td></tr>
<tr><td>Amount Received</td><td>Tk {{ number_format($invoice->amount_received,2) }}</td></tr>
<tr><td><b>Balance</b></td><td><b>Tk {{ number_format(max(0,$invoice->total-$invoice->amount_received-($invoice->discount??0)),2) }}</b></td></tr>
</table>
<h3 style="font-size:15px;margin-top:16px">Payment History</h3>
<table><tr><th>Date</th><th>Method</th><th>Amount</th><th>Reference</th></tr>
@foreach($invoice->payments as $p)<tr><td>{{ $p->date->format('d M Y') }}</td><td>{{ $p->method }}</td><td>Tk {{ number_format($p->amount,2) }}</td><td class="muted">{{ $p->received_by }}</td></tr>@endforeach
</table>
<p class="muted">Computer-generated receipt · {{ now()->format('d M Y h:i A') }}</p>
<div class="no-print"><button onclick="window.print()">Print / Save PDF</button> <a href="{{ route('portal.bills') }}">← Back</a></div>
</body></html>
