@extends('layouts.app')
@section('title', 'Status Definitions')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Status Definitions</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('tracking.dashboard') }}">← Dashboard</a>
</div>

<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px">
 <div class="card">
  <h3>Add Status</h3>
  <form method="POST" action="{{ route('tracking.statuses.store') }}">
   @csrf
   <div style="display:grid;gap:8px">
    <input name="code" placeholder="code (e.g. qc_hold)" required pattern="[a-z0-9_]+">
    <input name="name" placeholder="Display name" required>
    <input name="description" placeholder="Description">
    <div style="display:flex;gap:8px">
     <input name="sort_order" type="number" placeholder="Order" value="10" style="width:90px">
     <input name="color" type="color" value="#64748b" title="Badge color">
    </div>
    <label class="muted" style="font-size:12px"><input type="checkbox" name="applies_to[]" value="lab_order" checked> Lab Orders</label>
    <label class="muted" style="font-size:12px"><input type="checkbox" name="is_exception" value="1"> Exception status (hold/reject/cancel)</label>
    <button class="btn">Create</button>
   </div>
  </form>
 </div>

 <div class="card">
  <h3>Configured Statuses ({{ $defs->count() }})</h3>
  <div class="table-wrap"><table>
   <thead><tr><th>#</th><th>Code</th><th>Name</th><th>Applies to</th><th>Type</th><th>Active</th><th></th></tr></thead>
   <tbody>
   @foreach($defs as $d)
   <tr>
    <form method="POST" action="{{ route('tracking.statuses.update', $d) }}">
     @csrf @method('PUT')
     <td>{{ $d->sort_order }}</td>
     <td><code>{{ $d->code }}</code></td>
     <td><input name="name" value="{{ $d->name }}" style="width:150px;padding:5px 8px;border:1.5px solid #cbd5e1;border-radius:6px"></td>
     <td class="muted" style="font-size:11px">{{ implode(', ', $d->applies_to ?? ['all']) }}</td>
     <td>
      <label style="font-size:11px"><input type="checkbox" name="is_exception" value="1" @checked($d->is_exception)> exc</label>
      <label style="font-size:11px;margin-left:6px"><input type="checkbox" name="active" value="1" @checked($d->active)> active</label>
     </td>
     <td><input type="hidden" name="sort_order" value="{{ $d->sort_order }}"><input type="hidden" name="description" value="{{ $d->description }}"><button class="btn btn-sm">Save</button></td>
    </form>
   </tr>
   @endforeach
   </tbody>
  </table></div>
  <p class="muted" style="margin-top:8px;font-size:11px">Edit name/order/flags inline and Save. Applies-to editing is available for new statuses; seeded lab workflow uses the standard codes.</p>
 </div>
</div>
@endsection
