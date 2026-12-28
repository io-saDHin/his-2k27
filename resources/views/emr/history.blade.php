@extends('layouts.app')
@section('title', 'EMR History — ' . $patient->full_name)
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#0f766e,#115e59);border:none">
  <div>
    <h2 style="margin:0;color:#fff">🗂️ {{ $patient->full_name }}</h2>
    <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ $patient->patient_no }} · {{ ucfirst($patient->gender) }} · DOB {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->format('d M Y') : '—' }} ({{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age : '—' }}y) · {{ $patient->blood_group ?: '—' }}</div>
  </div>
  <a class="btn" style="background:#fff;color:#115e59" href="{{ route('emr.new', $patient) }}">+ New Visit</a>
</div>

{{-- vitals trend charts --}}
@php
  $charts = [
    'Weight (kg)' => ['data' => $series['weight'], 'color' => '#2563eb'],
    'BP Systolic' => ['data' => $series['bp_s'], 'color' => '#dc2626'],
    'Blood Sugar' => ['data' => $series['sugar'], 'color' => '#d97706'],
  ];
@endphp
<div class="card" style="margin-bottom:16px">
  <h3>Vitals Trend</h3>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
    @foreach($charts as $label => $c)
      <div>
        <div class="muted" style="font-size:12px;margin-bottom:4px">{{ $label }}</div>
        @if(count($c['data']) >= 2)
          @php
            $vals = array_column($c['data'], 'v'); $min = min($vals); $max = max($vals);
            $range = max($max - $min, 1); $W = 260; $H = 80; $n = count($c['data']);
            $pts = collect($c['data'])->map(fn($p, $i) =>
              round($i * ($W / max($n - 1, 1)), 1) . ',' . round($H - (($p['v'] - $min) / $range) * ($H - 14) - 4, 1))->implode(' ');
          @endphp
          <svg width="100%" viewBox="0 0 {{ $W }} {{ $H }}" style="background:var(--card,#fff);border:1px solid var(--border,#eee);border-radius:6px">
            <polyline points="{{ $pts }}" fill="none" stroke="{{ $c['color'] }}" stroke-width="2"/>
            @foreach($c['data'] as $i => $p)
              @php $x = $i * ($W / max($n - 1, 1)); $y = $H - (($p['v'] - $min) / $range) * ($H - 14) - 4; @endphp
              <circle cx="{{ round($x,1) }}" cy="{{ round($y,1) }}" r="3" fill="{{ $c['color'] }}">
                <title>{{ $p['d'] }}: {{ $p['v'] }}</title></circle>
            @endforeach
          </svg>
          <div class="muted" style="font-size:11px;display:flex;justify-content:space-between"><span>{{ $c['data'][0]['d'] }}</span><span>{{ end($c['data'])['d'] }}</span></div>
        @else
          <div class="muted" style="padding:20px;text-align:center;border:1px dashed var(--border,#ddd);border-radius:6px">Need 2+ visits</div>
        @endif
      </div>
    @endforeach
  </div>
</div>

{{-- visit timeline --}}
<div class="card">
  <h3>Visit History ({{ $visits->count() }})</h3>
  @forelse($visits as $visit)
  <div style="border-left:3px solid var(--accent,#2563eb);padding:10px 16px;margin:10px 0;background:var(--bg,#f8f9fa);border-radius:0 8px 8px 0">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
      <strong>{{ $visit->visit_date->format('d M Y') }}</strong>
      <span>
        <span class="badge {{ $visit->queue_status === 'done' ? 'green' : 'amber' }}">{{ str_replace('_',' ',$visit->queue_status) }}</span>
        @if($visit->icd10_code)<span class="badge">ICD-10 {{ $visit->icd10_code }}</span>@endif
      </span>
    </div>
    <div class="muted" style="font-size:12px">Dr. {{ $visit->doctor->name ?? '—' }}
      @if($visit->consultation_minutes) · {{ $visit->consultation_minutes }} min @endif
      @if($visit->follow_up_date) · Follow-up {{ $visit->follow_up_date->format('d M Y') }} @endif</div>

    @if($visit->chief_complaint)<div style="margin-top:6px"><strong>CC:</strong> {{ $visit->chief_complaint }}
      @if($visit->complaint_tags)<span class="badge">{{ $visit->complaint_tags }}</span>@endif</div>@endif
    @if($vt = $visit->vitals)
    <div class="muted" style="font-size:12px;margin-top:4px">
      BP {{ $vt['bp_s'] ?? '—' }}/{{ $vt['bp_d'] ?? '—' }} · P {{ $vt['pulse'] ?? '—' }} · T {{ $vt['temp'] ?? '—' }}°C ·
      W {{ $vt['weight'] ?? '—' }}kg · BMI {{ $vt['bmi'] ?? '—' }} · SpO₂ {{ $vt['spo2'] ?? '—' }}% · Sugar {{ $vt['sugar'] ?? '—' }}</div>@endif
    @if($visit->final_diagnosis || $visit->provisional_diagnosis)
    <div style="margin-top:4px"><strong>Dx:</strong> {{ $visit->final_diagnosis ?: $visit->provisional_diagnosis }}</div>@endif

    @if($visit->prescriptionItems->isNotEmpty())
    <div style="margin-top:6px;font-size:13px">
      <strong>Rx:</strong>
      @foreach($visit->prescriptionItems as $rx)
        <span style="display:inline-block;background:#eef2ff;border-radius:4px;padding:2px 8px;margin:2px 4px 2px 0">
          {{ $rx->name }}{{ $rx->dose ? ' '.$rx->dose : '' }}{{ $rx->frequency ? ' · '.$rx->frequency : '' }}{{ $rx->duration ? ' · '.$rx->duration : '' }}
        </span>
      @endforeach
    </div>@endif

    {{-- inline investigation results --}}
    @foreach($visit->labOrders as $order)
      @php $results = $order->results; @endphp
      <div style="margin-top:6px;font-size:12px">
        <strong>Investigations</strong> <span class="muted">({{ $order->order_no }}, {{ $order->status }})</span>:
        @foreach($order->items as $item)
          @php
            $lr = $results->firstWhere('lab_test_id', $item->lab_test_id);
            $flag = $lr && str_contains(strtolower($lr->remarks ?? ''), 'flag:high') ? 'high'
                  : ($lr && str_contains(strtolower($lr->remarks ?? ''), 'flag:low') ? 'low' : '');
          @endphp
          <span class="badge {{ $flag === 'high' ? 'red' : ($flag === 'low' ? 'blue' : '') }}">
            {{ $item->labTest->name ?? 'Test' }}: {{ $lr?->result_value ?? 'pending' }}{{ $lr?->unit ? ' '.$lr->unit : '' }}</span>
        @endforeach
      </div>
    @endforeach

    @if($visit->advice)<div style="margin-top:4px;font-size:12px"><strong>Advice:</strong> {{ $visit->advice }}</div>@endif

    <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-outline btn-sm" href="{{ route('emr.form', $visit) }}">Open EMR</a>
      <a class="btn btn-outline btn-sm" href="{{ route('emr.print', $visit) }}" target="_blank">Print Rx</a>
    </div>
  </div>
  @empty
  <p class="muted" style="text-align:center;padding:20px">No visits recorded for this patient yet.</p>
  @endforelse
</div>
@endsection
