<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Health Card Label — {{ $card->card_no }}</title>
<style>
 @page { size: A4; margin: 10mm; }
 body { font-family: Arial, sans-serif; }
 .grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8mm; }
 .label { border:1.5px solid #0f766e; border-radius:6px; padding:14px; text-align:center; page-break-inside:avoid; }
 .hosp { font-size:15px; font-weight:800; color:#0f766e; }
 .hosp small { display:block; font-size:9px; color:#64748b; font-weight:400; }
 .name { font-size:14px; font-weight:700; margin:8px 0 2px; }
 .meta { font-size:10px; color:#475569; }
 .barcode { margin:8px auto; width:80%; }
 .barcode svg { width:100%; height:auto; }
 .cardno { font-family:monospace; font-size:13px; font-weight:700; letter-spacing:2px; }
 .valid { font-size:9px; color:#64748b; margin-top:4px; }
 @media print { .noprint { display:none; } }
 .noprint { text-align:center; margin-bottom:14px; }
 button { padding:10px 24px; background:#0f766e; color:#fff; border:0; border-radius:8px; font-size:14px; cursor:pointer; }
</style>
</head>
<body>
<div class="noprint"><button onclick="window.print()">🖨 Print Labels ({{ $card->card_no }})</button> · {{ $cards ?? '' }}</div>
@php
 // Repeat this card's label across the sheet for bulk printing
 $copies = 6;
@endphp
<div class="grid">
 @for($i=0;$i<$copies;$i++)
 <div class="label">
  <div class="hosp">{{ \App\Models\Setting::get('hospital.name', 'Hospital') }}<small>HEALTH CARD</small></div>
  <div class="name">{{ $card->cardholder_name }}</div>
  <div class="meta">{{ $card->patient->full_name ?? '' }} · {{ $card->patient->patient_no ?? '' }}</div>
  <div class="barcode">{!! $barcode !!}</div>
  <div class="cardno">{{ $card->card_no }}</div>
  <div class="valid">{{ $card->valid_from?->format('d M Y') ?? '—' }} → {{ $card->valid_to?->format('d M Y') ?? 'Lifetime' }} · {{ $card->consult_discount ? 'Tk '.$card->consult_discount.' off consult' : $card->discount_percent.'% discount' }}</div>
 </div>
 @endfor
</div>
</body>
</html>
