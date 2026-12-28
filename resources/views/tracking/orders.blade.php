@extends('layouts.app')
@section('title', 'Service Orders — Status Tracking')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Service Orders</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('tracking.dashboard') }}">← Dashboard</a>
 <a class="btn btn-outline" href="{{ route('status.index') }}" target="_blank">Public Portal ↗</a>
</div>

<div class="card">
 <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
  <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no / patient name / UHID" style="padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:8px;min-width:220px">
  <select name="status" style="padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:8px">
   <option value="">All statuses</option>
   @foreach(\App\Models\LabOrder::select('status')->distinct()->pluck('status') as $s)
   <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
   @endforeach
  </select>
  <button class="btn btn-sm">Filter</button>
 </form>

 <div class="table-wrap"><table>
  <thead><tr><th>Order</th><th>Patient</th><th>Tests</th><th>Ordered</th><th>Current Status</th><th>Update Status</th><th></th></tr></thead>
  <tbody>
  @forelse($orders as $o)
   @php $code = \App\Services\MedicalServiceTrackingService::labStatusCode($o->status); @endphp
   <tr>
    <td><b>{{ $o->order_no }}</b></td>
    <td>{{ $o->patient->full_name ?? '—' }}<br><span class="muted">{{ $o->patient->patient_no ?? '' }}</span></td>
    <td class="muted">{{ $o->items->map(fn($i)=>$i->labTest?->name)->filter()->take(2)->implode(', ') }}{{ $o->items->count()>2?'…':'' }}</td>
    <td>{{ $o->order_date?->format('d M Y') }}</td>
    <td><span class="badge" style="background:{{ \App\Services\MedicalServiceTrackingService::statusColor($code) }}">{{ \App\Services\MedicalServiceTrackingService::statusName($code) }}</span></td>
    <td>
     <form method="POST" action="{{ route('tracking.orders.status', $o) }}" style="display:flex;gap:6px;align-items:center">
      @csrf
      <select name="status_code" style="padding:6px 8px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:12px" required>
       <optgroup label="Workflow">
       @foreach($defs as $d)<option value="{{ $d->code }}">{{ $d->name }}</option>@endforeach
       </optgroup>
       <optgroup label="Exceptions">
       @foreach($exceptions as $d)<option value="{{ $d->code }}">⚠ {{ $d->name }}</option>@endforeach
       </optgroup>
      </select>
      <input type="text" name="remarks" placeholder="Remarks" style="padding:6px 8px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:12px;width:130px">
      <button class="btn btn-sm">Set</button>
     </form>
    </td>
    <td><a class="btn btn-outline btn-sm" href="{{ route('tracking.orders.history', $o) }}">History</a></td>
   </tr>
   <tr><td colspan="7" style="padding-top:0"><a class="muted" style="font-size:11px" href="{{ route('lab.report', $o) }}">Open LIS report →</a></td></tr>
  @empty
   <tr><td colspan="7" class="muted">No orders found.</td></tr>
  @endforelse
  </tbody>
 </table></div>
 {{ $orders->links() }}
</div>
@endsection
