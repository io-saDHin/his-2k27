<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Prescription — {{ $visit->patient->full_name }}</title>
<style>
  *{box-sizing:border-box}body{font-family:Georgia,serif;max-width:800px;margin:24px auto;color:#111;padding:0 16px}
  .letterhead{text-align:center;border-bottom:3px double #333;padding-bottom:12px;margin-bottom:16px}
  .letterhead h1{margin:0;font-size:26px}.letterhead .dept{color:#555;font-style:italic}
  .meta{display:flex;justify-content:space-between;font-size:13px;margin-bottom:14px}
  table{width:100%;border-collapse:collapse;font-size:13px;margin:10px 0}
  th,td{border:1px solid #999;padding:5px 8px;text-align:left}
  th{background:#f0f0f0}
  .rx td{border:none;padding:3px 8px}
  .sig{margin-top:50px;display:flex;justify-content:space-between}
  .sig .box{border-top:1px solid #333;padding-top:6px;width:45%;text-align:center;font-size:12px}
  .badge{display:inline-block;padding:1px 8px;border:1px solid #999;border-radius:10px;font-size:11px}
  @media print{body{margin:0}.noprint{display:none}}
  .noprint{margin-bottom:14px}
</style></head><body>
<div class="noprint" style="display:flex;gap:10px;align-items:center">
  <button onclick="window.print()">🖨 Print / Save PDF</button>
  <a href="{{ route('emr.form', $visit) }}" style="font-size:13px">← Back to EMR</a>
  <a href="{{ route('emr.history', $visit->patient) }}" style="font-size:13px">Patient History</a>
</div>

<div class="letterhead">
  <h1>{{ $hospital['name'] }}</h1>
  <div>{{ $hospital['address'] }} · {{ $hospital['phone'] }}</div>
  <div class="dept">{{ $visit->doctor?->department?->name ?? $hospital['dept'] }}
    @if($visit->doctor?->specialization) · {{ $visit->doctor->specialization }} @endif</div>
</div>

<div class="meta">
  <div><strong>Patient:</strong> {{ $visit->patient->full_name }}<br>
    UHID: {{ $visit->patient->patient_no }} · {{ ucfirst($visit->patient->gender) }} ·
    Age {{ $visit->patient->dob ? \Carbon\Carbon::parse($visit->patient->dob)->age : '—' }} · DOB {{ $visit->patient->dob ? \Carbon\Carbon::parse($visit->patient->dob)->format('d M Y') : '—' }}<br>
    Phone: {{ $visit->patient->phone ?: '—' }}</div>
  <div style="text-align:right"><strong>Date:</strong> {{ $visit->visit_date->format('d M Y') }}<br>
    <strong>Doctor:</strong> {{ $visit->doctor?->name ?? '—' }}<br>
    @if($visit->doctor?->license_no) Reg: {{ $visit->doctor->license_no }} @endif</div>
</div>

@if($visit->chief_complaint)
<div><strong>Chief Complaint:</strong> {{ $visit->chief_complaint }}
  @if($visit->complaint_tags) <span class="badge">{{ $visit->complaint_tags }}</span> @endif</div>@endif

<div style="display:flex;gap:20px;margin:10px 0;font-size:13px">
  @if($v = $visit->vitals)
  <div><strong>Vitals:</strong>
    BP {{ $v['bp_s'] ?? '—' }}/{{ $v['bp_d'] ?? '—' }} · Pulse {{ $v['pulse'] ?? '—' }} ·
    Temp {{ $v['temp'] ?? '—' }}°C · Wt {{ $v['weight'] ?? '—' }}kg ·
    Ht {{ $v['height'] ?? '—' }}cm · BMI {{ $v['bmi'] ?? '—' }} ·
    SpO₂ {{ $v['spo2'] ?? '—' }}% · Sugar {{ $v['sugar'] ?? '—' }}</div>
  @endif
</div>

@if($visit->final_diagnosis || $visit->provisional_diagnosis)
<div style="margin:10px 0"><strong>Diagnosis:</strong>
  {{ $visit->final_diagnosis ?: $visit->provisional_diagnosis }}
  @if($visit->icd10_code) <span class="badge">ICD-10 {{ $visit->icd10_code }} {{ $visit->icd10_desc }}</span> @endif
</div>@endif

@if($visit->prescriptionItems->isNotEmpty())
<h4 style="margin-bottom:4px">Rx</h4>
<table class="rx">
  <tr><th style="width:30%">Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Route</th><th>Instructions</th></tr>
  @foreach($visit->prescriptionItems as $rx)
  <tr><td><strong>{{ $rx->name }}</strong>@if($rx->qty) <span class="badge">qty {{ $rx->qty }}</span>@endif</td>
      <td>{{ $rx->dose }}</td><td>{{ $rx->frequency }}</td><td>{{ $rx->duration }}</td>
      <td>{{ $rx->route }}</td><td>{{ $rx->instruction }}</td></tr>
  @endforeach
</table>
@endif

@if($visit->labOrders->isNotEmpty())
<h4>Investigations Ordered</h4>
@foreach($visit->labOrders as $order)
  <div>{{ $order->order_no }} ({{ $order->order_date ? \Carbon\Carbon::parse($order->order_date)->format('d M Y') : '' }}) —
    {{ $order->items->map(fn($i) => $i->labTest?->name)->filter()->implode(', ') }}</div>
@endforeach
@endif

@if($visit->advice)<div style="margin-top:10px"><strong>Advice:</strong> {{ $visit->advice }}</div>@endif
@if($visit->follow_up_date)<div><strong>Next Visit:</strong> {{ $visit->follow_up_date->format('d M Y') }}</div>@endif
@if($visit->referral_to)<div><strong>Referral:</strong> {{ ucfirst($visit->referral_type ?? 'other') }} → {{ $visit->referral_to }}</div>@endif

<div class="sig">
  <div class="box">Doctor's Signature &amp; Stamp</div>
  <div class="box">Pharmacist</div>
</div>
<div style="text-align:center;margin-top:30px;font-size:11px;color:#666">
  {{ $hospital['name'] }} · This is a computer-generated prescription.
</div>
</body></html>
