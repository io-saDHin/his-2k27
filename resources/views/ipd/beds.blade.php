@extends('layouts.app')
@section('title', 'IPD Bed & Cabin Layout')
@section('content')
<style>
    .bed-pill { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:8px; font-size:13px; font-weight:600; margin:4px; min-width:110px; justify-content:center; }
    .bed-avail { background:#dcfce7; color:#166534; border:1px solid #86efac; }
    .bed-occ { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
    .bed-maint { background:#e2e8f0; color:#475569; border:1px solid #cbd5e1; }
    .bed-name { display:none; position:absolute; background:#0f172a; color:#fff; padding:4px 8px; border-radius:6px; font-size:11px; margin-top:-30px; z-index:5; white-space:nowrap; }
    .bed-pill { position:relative; }
    .bed-pill:hover .bed-name { display:block; }
    .ward-group { margin-bottom:8px; }
    @media print { .no-print { display:none !important; } body { background:#fff; } .card { box-shadow:none; border:1px solid #ccc; } }
</style>

<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#7c3aed,#6d28d9);border:none">
    <div>
        <h2 style="margin:0;color:#fff">IPD Bed & Cabin Layout 🛏️</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">Live occupancy across wards, cabins and critical units · {{ now()->format('l, d F Y') }}</div>
    </div>
    <button class="btn no-print" style="background:#fff;color:#6d28d9" onclick="window.print()">🖨️ Print Layout</button>
</div>

<div class="stats">
    <div class="stat" style="border-left:4px solid #64748b"><div class="num">{{ $total }}</div><div class="lbl">Total Beds</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">{{ $available }}</div><div class="lbl">Available</div></div>
    <div class="stat" style="border-left:4px solid #ef4444"><div class="num" style="color:#ef4444">{{ $booked }}</div><div class="lbl">Booked / Occupied</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $total - $available - $booked }}</div><div class="lbl">Maintenance</div></div>
</div>

<div class="card no-print" style="padding:10px 16px">
    <span class="muted" style="font-size:12px;font-weight:600">LEGEND:</span>
    <span class="bed-pill bed-avail" style="margin-left:12px">✓ Available</span>
    <span class="bed-pill bed-occ" style="margin-left:4px">✕ Occupied</span>
    <span class="bed-pill bed-maint" style="margin-left:4px">— Maintenance</span>
    <span class="muted" style="font-size:12px;margin-left:12px">Hover a bed pill to see the admitted patient.</span>
</div>

@php
    $typeLabels = ['male_ward'=>'Male Ward','female_ward'=>'Female Ward','single_cabin'=>'Single Cabin','double_cabin'=>'Double Cabin','post_op'=>'Post Operative','ac_cabin'=>'AC Cabin','icu'=>'ICU','nicu'=>'NICU','general'=>'General','private'=>'Private','emergency'=>'Emergency','maternity'=>'Maternity'];
@endphp

@foreach($groups as $type => $wards)
<div class="card">
    <h3 style="margin-bottom:6px">{{ $typeLabels[$type] ?? ucfirst($type) }}</h3>
    @foreach($wards as $ward)
        @php
            $wb = $ward->beds;
            $wAvail = $wb->where('status','available')->count();
            $wBooked = $wb->where('status','occupied')->count();
            $wMaint = $wb->whereNotIn('status', ['available','occupied'])->count();
        @endphp
        <div class="ward-group">
            <div style="display:flex;justify-content:space-between;align-items:center;margin:6px 0">
                <strong>{{ $ward->name }}</strong>
                <span class="muted" style="font-size:12px">
                    <span style="color:#166534">● {{ $wAvail }} available</span> ·
                    <span style="color:#991b1b">● {{ $wBooked }} booked</span>@if($wMaint) ·
                    <span style="color:#64748b">● {{ $wMaint }} maint</span>@endif ·
                    capacity {{ $ward->capacity }} · ৳{{ number_format($ward->charge_per_day,0) }}/day
                </span>
            </div>
            <div>
                @forelse($wb as $bed)
                    @php $adm = $admittedPatientBeds[$bed->id] ?? null; @endphp
                    <span class="bed-pill {{ $bed->status === 'available' ? 'bed-avail' : ($bed->status === 'occupied' ? 'bed-occ' : 'bed-maint') }}">
                        {{ $bed->status === 'available' ? '✓' : ($bed->status === 'occupied' ? '✕' : '—') }} {{ $bed->bed_no }}
                        <span class="bed-name">{{ $bed->bed_no }} — {{ $adm?->patient?->full_name ?? ($bed->status === 'available' ? 'Available' : ucfirst($bed->status)) }}</span>
                    </span>
                @empty
                    <span class="muted">No beds defined for this ward</span>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endforeach
@endsection
