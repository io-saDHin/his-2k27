@extends('layouts.app')
@section('title', 'Status Tracking Dashboard')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Medical Services Status Tracking</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('status.index') }}" target="_blank">Public Portal ↗</a>
 <a class="btn btn-outline" href="{{ route('tracking.orders') }}">Orders Worklist</a>
 <a class="btn btn-outline" href="{{ route('tracking.statuses') }}">Status Config</a>
 <a class="btn btn-outline" href="{{ route('tracking.lookup') }}">Patient Lookup</a>
</div>

<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px">
 <div class="card">
  <h3>Delayed / Pending Reports <span class="muted" style="font-weight:400">(ordered &gt;24h, not finished)</span></h3>
  <div class="table-wrap"><table>
   <thead><tr><th>Order</th><th>Patient</th><th>Status</th><th>Ordered</th><th></th></tr></thead>
   <tbody>
   @forelse($delayed as $o)
    <tr>
     <td><b>{{ $o->order_no }}</b></td>
     <td>{{ $o->patient->full_name ?? '—' }}<br><span class="muted">{{ $o->patient->patient_no ?? '' }}</span></td>
     <td>{{ \App\Services\MedicalServiceTrackingService::statusName(\App\Services\MedicalServiceTrackingService::labStatusCode($o->status)) }}</td>
     <td>{{ $o->order_date?->format('d M') }}</td>
     <td><a class="btn btn-outline btn-sm" href="{{ route('tracking.orders.history', $o) }}">History</a></td>
    </tr>
   @empty
    <tr><td colspan="5" class="muted">No delayed orders 🎉</td></tr>
   @endforelse
   </tbody>
  </table></div>
 </div>

 <div class="card">
  <h3>Recent Status Events</h3>
  <div class="table-wrap"><table>
   <thead><tr><th>When</th><th>Service</th><th>Status</th><th>By</th></tr></thead>
   <tbody>
   @forelse($recentEvents as $e)
    <tr>
     <td class="muted">{{ $e->created_at->format('d M h:i A') }}</td>
     <td>{{ class_basename($e->trackable_type) }} #{{ $e->trackable_id }}<br><span class="muted">{{ $e->remarks }}</span></td>
     <td><span class="badge" style="background:{{ \App\Services\MedicalServiceTrackingService::statusColor($e->status_code) }}">{{ $e->status_name }}</span></td>
     <td>{{ $e->changer->name ?? 'System' }}</td>
    </tr>
   @empty
    <tr><td colspan="4" class="muted">No events yet</td></tr>
   @endforelse
   </tbody>
  </table></div>
 </div>

 <div class="card">
  <h3>Recent Report Accesses <span class="muted" style="font-weight:400">(public OTP downloads)</span></h3>
  <div class="table-wrap"><table>
   <thead><tr><th>When</th><th>Order</th><th>IP</th></tr></thead>
   <tbody>
   @forelse($reportAccess as $a)
    <tr>
     <td class="muted">{{ $a->created_at->format('d M h:i A') }}</td>
     <td>{{ $a->new_values['order_no'] ?? '—' }}</td>
     <td>{{ $a->ip }}</td>
    </tr>
   @empty
    <tr><td colspan="3" class="muted">No report accesses logged</td></tr>
   @endforelse
   </tbody>
  </table></div>
 </div>
</div>
@endsection
