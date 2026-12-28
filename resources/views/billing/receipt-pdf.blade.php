<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
 body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111;max-width:100%}
 h1{font-size:17px;text-align:center;margin:0}
 .muted{color:#666;font-size:10.5px;text-align:center}
 table{width:100%;border-collapse:collapse;margin-top:10px}
 td{padding:4px 0;border-bottom:1px dashed #bbb}
 .lbl{color:#666;width:40%}
 .big{font-size:19px;font-weight:bold}
</style></head><body>
<h1>{{ \App\Models\Setting::get('hospital.name', config('app.name')) }}</h1>
<div class="muted">PAYMENT RECEIPT</div>
<table>
 <tr><td class="lbl">Invoice</td><td><b>{{ $payment->invoice->invoice_no }}</b></td></tr>
 <tr><td class="lbl">Patient</td><td>{{ $payment->invoice->patient->full_name ?? '—' }} ({{ $payment->invoice->patient->patient_no ?? '' }})</td></tr>
 <tr><td class="lbl">Date</td><td>{{ $payment->date->format('d M Y H:i') }}</td></tr>
 <tr><td class="lbl">Method</td><td>{{ ucfirst($payment->method) }}{{ $payment->reference ? ' · '.$payment->reference : '' }}</td></tr>
 <tr><td class="lbl">Received By</td><td>{{ $payment->received_by ?? '—' }}</td></tr>
 <tr><td class="lbl">Amount</td><td class="big">Tk {{ number_format($payment->amount,2) }}</td></tr>
 <tr><td class="lbl">Invoice Total</td><td>Tk {{ number_format($payment->invoice->total,2) }}</td></tr>
 <tr><td class="lbl">Balance Due</td><td><b>Tk {{ number_format($payment->invoice->total - $payment->invoice->amount_received,2) }}</b></td></tr>
</table>
<div class="muted" style="margin-top:14px">Computer-generated receipt · {{ now()->format('d M Y H:i') }}</div>
</body></html>
