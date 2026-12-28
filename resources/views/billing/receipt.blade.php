<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Receipt {{ $payment->id }}</title>
<style>
 body{font-family:system-ui,sans-serif;max-width:420px;margin:24px auto;color:#111}
 h1{font-size:18px} table{width:100%;border-collapse:collapse;font-size:13px}
 td{padding:4px 0;border-bottom:1px dashed #ddd}
 .muted{color:#666;font-size:12px}
 @media print{.noprint{display:none}}
</style></head><body>
<h1 style="text-align:center">{{ \App\Models\Setting::get('hospital.name', config('app.name')) }}</h1>
<div class="muted" style="text-align:center">Payment Receipt</div>
<table style="margin-top:14px">
 <tr><td>Invoice</td><td><b>{{ $payment->invoice->invoice_no }}</b></td></tr>
 <tr><td>Patient</td><td>{{ $payment->invoice->patient->full_name ?? '—' }} ({{ $payment->invoice->patient->patient_no ?? '' }})</td></tr>
 <tr><td>Date</td><td>{{ $payment->date->format('d M Y H:i') }}</td></tr>
 <tr><td>Method</td><td>{{ ucfirst($payment->method) }} {{ $payment->reference ? '· '.$payment->reference : '' }}</td></tr>
 <tr><td>Received By</td><td>{{ $payment->received_by ?? '—' }}</td></tr>
 <tr><td>Amount</td><td style="font-size:20px"><b>Tk {{ number_format($payment->amount,2) }}</b></td></tr>
 <tr><td>Invoice Total</td><td>Tk {{ number_format($payment->invoice->total,2) }}</td></tr>
 <tr><td>Balance Due</td><td><b>Tk {{ number_format($payment->invoice->total - $payment->invoice->amount_received,2) }}</b></td></tr>
</table>
<p class="muted" style="text-align:center;margin-top:14px">Computer-generated receipt · {{ now()->format('d M Y H:i') }}</p>
<button class="noprint" onclick="window.print()" style="width:100%;padding:8px">Print Receipt</button>
</body></html>
