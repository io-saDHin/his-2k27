@extends('layouts.app')
@section('title', 'Patient Service Lookup')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Patient Service Lookup</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('tracking.dashboard') }}">← Dashboard</a>
</div>

<div class="card">
 <form method="POST" action="{{ route('tracking.lookup.post') }}" style="display:flex;gap:8px">
  @csrf
  <input type="text" name="identifier" required placeholder="MR No / Sample ID / Receipt No" value="{{ $identifier ?? '' }}" style="flex:1;padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:8px">
  <button class="btn">Search</button>
 </form>
</div>

@if(isset($result))
 @if($result['error'])<div class="card" style="color:#b91c1c">{{ $result['error'] }}</div>@endif
 @foreach($result['cards'] as $c)
 <div class="card">
  <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
   <div>
    <b>{{ $c['title'] }}</b><br>
    <span class="muted">{{ $c['ref'] }} · {{ $c['date'] ?? '—' }}@if($c['detail']) · {{ $c['detail'] }}@endif</span>
   </div>
   <span class="badge" style="background:{{ \App\Services\MedicalServiceTrackingService::statusColor($c['status_code']) }}">{{ $c['status_label'] }}</span>
  </div>
  @if($c['timeline'])
  <ul style="margin-top:10px;list-style:none">
   @foreach($c['timeline'] as $s)
   <li style="font-size:13px;padding:4px 0">{{ $s['state']==='done'?'✅':($s['state']==='current'?'🔵':'⚪') }} {{ $s['name'] }}@if($s['at']) <span class="muted">— {{ \Carbon\Carbon::parse($s['at'])->format('d M h:i A') }}</span>@endif</li>
   @endforeach
  </ul>
  @endif
  @if($c['kind']==='lab_order' && isset($c['_order']))
  <div style="margin-top:8px"><a class="btn btn-outline btn-sm" href="{{ route('tracking.orders.history', $c['_order']) }}">Event History</a>
  <a class="btn btn-outline btn-sm" href="{{ route('lab.report', $c['_order']) }}">LIS Report</a></div>
  @endif
 </div>
 @endforeach
@endif
@endsection
