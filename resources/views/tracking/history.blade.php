@extends('layouts.app')
@section('title', 'Status History — ' . $order->order_no)
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Status History — {{ $order->order_no }}</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('tracking.orders') }}">← Orders</a>
</div>

<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px">
 <div class="card">
  <h3>Order</h3>
  <p style="font-size:13px;line-height:1.8">
   <b>Patient:</b> {{ $order->patient->full_name ?? '—' }} ({{ $order->patient->patient_no ?? '—' }})<br>
   <b>Tests:</b> {{ $order->items->map(fn($i)=>$i->labTest?->name)->filter()->implode(', ') ?: '—' }}<br>
   <b>Ordered:</b> {{ $order->order_date?->format('d M Y') }}<br>
   <b>Current:</b> <span class="badge" style="background:{{ \App\Services\MedicalServiceTrackingService::statusColor(\App\Services\MedicalServiceTrackingService::labStatusCode($order->status)) }}">{{ \App\Services\MedicalServiceTrackingService::statusName(\App\Services\MedicalServiceTrackingService::labStatusCode($order->status)) }}</span>
  </p>
 </div>
 <div class="card">
  <h3>Timeline ({{ $events->count() }} events)</h3>
  <ul style="list-style:none;padding:0">
   @forelse($events as $e)
   <li style="border-left:3px solid {{ \App\Services\MedicalServiceTrackingService::statusColor($e->status_code) }};padding:8px 0 8px 14px;margin-left:6px;position:relative">
    <div style="font-size:13px;font-weight:600">{{ $e->status_name }}</div>
    <div class="muted" style="font-size:12px">{{ $e->created_at->format('d M Y h:i A') }} · by {{ $e->changer->name ?? 'System' }}{{ $e->department ? ' · '.$e->department : '' }}</div>
    @if($e->remarks)<div style="font-size:12px;margin-top:2px">{{ $e->remarks }}</div>@endif
   </li>
   @empty
   <li class="muted">No tracking events recorded yet.</li>
   @endforelse
  </ul>
 </div>
</div>
@endsection
