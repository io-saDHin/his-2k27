@extends('layouts.app')
@section('title', 'Cafeteria POS')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <h2 style="margin:0">Cafeteria POS</h2>
    <a class="btn btn-outline btn-sm" href="{{ route('cafeteria.index') }}">← Cafeteria Board</a>
</div>

<form method="POST" action="{{ route('cafeteria.orders.store') }}">
    @csrf
    <div class="card" style="margin-top:14px">
        <h3 style="margin-bottom:10px">Customer</h3>
        <div class="form-grid">
            <div class="field">
                <label for="f_cname">Customer Name <span class="req">*</span></label>
                <input type="text" name="customer_name" id="f_cname" value="{{ old('customer_name') }}" required>
            </div>
            <div class="field">
                <label for="f_ctype">Customer Type</label>
                <select name="customer_type" id="f_ctype">
                    @foreach(['customer' => 'Walk-in Customer', 'staff' => 'Staff Meal', 'patient' => 'Patient / Attendant'] as $k => $v)
                    <option value="{{ $k }}" @selected(old('customer_type', 'customer') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="f_patient">Linked Patient (optional)</label>
                <select name="patient_id" id="f_patient">
                    <option value="">—</option>
                    @foreach($patients as $p)
                    <option value="{{ $p->id }}" @selected((string) old('patient_id') === (string) $p->id)>{{ $p->full_name }} ({{ $p->patient_no }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="f_diet">Dietary Notes</label>
                <input type="text" name="dietary_notes" id="f_diet" value="{{ old('dietary_notes') }}" placeholder="e.g. diabetic, no spice, halal">
            </div>
            <div class="field full">
                <label for="f_notes">Order Notes</label>
                <input type="text" name="notes" id="f_notes" value="{{ old('notes') }}">
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:16px">
        <h3 style="margin-bottom:10px">Menu — enter quantities</h3>
        @php $currentCat = null; @endphp
        @foreach($menu->groupBy('category') as $cat => $items)
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:14px 0 6px">{{ ucfirst($cat) }}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px">
            @foreach($items as $item)
            <label style="display:flex;align-items:center;gap:8px;border:1px solid var(--border);border-radius:8px;padding:10px;{{ $item->available ? '' : 'opacity:.5' }}">
                <input type="number" name="items[{{ $item->id }}]" min="0" value="0" style="width:64px;min-height:34px;padding:6px 8px;border:1px solid var(--border);border-radius:6px;background:var(--input-bg);color:var(--text)">
                <span style="flex:1;font-size:13px">{{ $item->name }}<br><span class="muted" style="font-size:11px">৳{{ number_format($item->price, 0) }}@if($item->stock_qty !== null) · stock {{ $item->stock_qty }}@endif</span></span>
            </label>
            @endforeach
        </div>
        @endforeach
        @if($menu->isEmpty())<p class="muted">No menu items available — add items from the Cafeteria board.</p>@endif
        <div style="margin-top:16px"><button class="btn btn-primary" type="submit" {{ $menu->isEmpty() ? 'disabled' : '' }}>Place Order</button></div>
    </div>
</form>
@endsection
