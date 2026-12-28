@extends('layouts.app')
@section('title', 'Pharmacy Dashboard')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#7c3aed,#4f46e5);border:none">
    <div>
        <h2 style="margin:0;color:#fff">Welcome To Pharmacy Dashboard 💊</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ now()->format('l, d F Y') }} · Medicine stock, sales &amp; purchase — {{ \App\Models\Setting::get('hospital.name','Hospital') }}</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" style="background:#fff;color:#4f46e5" href="{{ route('his.create','pharmacy_sales') }}">+ POS Sale</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('his.create','pharmacy_sales') }}">Cash Sale</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('his.create','purchase_orders') }}">Purchase</a>
    </div>
</div>

{{-- Today's KPI tiles --}}
<div class="stats">
    <div class="stat" style="border-left:4px solid #3b82f6"><div class="num" style="color:#3b82f6">{{ $todayStats['patients'] }}</div><div class="lbl">Today's Patients</div></div>
    <div class="stat" style="border-left:4px solid #8b5cf6"><div class="num" style="color:#8b5cf6">{{ $todayStats['invoices'] }}</div><div class="lbl">Today's Invoices</div></div>
    <div class="stat" style="border-left:4px solid #22c55e"><div class="num" style="color:#22c55e">৳{{ number_format($todayStats['paid'],0) }}</div><div class="lbl">Today's Paid</div></div>
    <div class="stat" style="border-left:4px solid #f97316"><div class="num" style="color:#f97316">৳{{ number_format($todayStats['discount'],0) }}</div><div class="lbl">Today's Discount</div></div>
    <div class="stat" style="border-left:4px solid #ef4444"><div class="num" style="color:#ef4444">৳{{ number_format($todayStats['due'],0) }}</div><div class="lbl">Today's Due</div></div>
    <div class="stat" style="border-left:4px solid #dc2626"><div class="num" style="color:#dc2626">৳{{ number_format($todayStats['refund'],0) }}</div><div class="lbl">Today's Refund</div></div>
    <div class="stat" style="border-left:4px solid #f59e0b"><div class="num" style="color:#f59e0b">{{ $expiring30 }}</div><div class="lbl">Expiring in 30 Days</div></div>
    <div class="stat" style="border-left:4px solid #dc2626"><div class="num" style="color:#dc2626">{{ $lowStock }}</div><div class="lbl">Low Stock Items</div></div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(300px,1fr);gap:16px">
    <div class="card" style="text-align:center">
        <h3>Medicine Stock Info</h3>
        <div class="muted" style="font-size:12px;margin-bottom:6px">Your assigned store summary</div>
        @php
            $total = max(1, $totalStock);
            $pAvail = $available / $total * 100;
            $pLowEnd = $pAvail + $lowStock / $total * 100;
            $pExpEnd = $pLowEnd + $expired / $total * 100;
        @endphp
        <div style="width:190px;height:190px;border-radius:50%;margin:14px auto;display:flex;align-items:center;justify-content:center;
            background:conic-gradient(#22c55e 0 {{$pAvail}}%, #f59e0b {{$pAvail}}% {{$pLowEnd}}%, #ef4444 {{$pLowEnd}}% {{$pExpEnd}}%, #3b82f6 {{$pExpEnd}}% 100%);">
            <div style="width:126px;height:126px;border-radius:50%;background:var(--card);display:flex;flex-direction:column;align-items:center;justify-content:center">
                <strong style="font-size:26px">{{ $totalStock }}</strong><span class="muted" style="font-size:10px">total units</span>
            </div>
        </div>
        <div style="display:flex;justify-content:center;gap:14px;font-size:12px;flex-wrap:wrap">
            <span><i style="color:#22c55e">■</i> Available ({{ $available }})</span>
            <span><i style="color:#f59e0b">■</i> Low Stock ({{ $lowStock }})</span>
            <span><i style="color:#ef4444">■</i> Expired ({{ $expired }})</span>
            <span><i style="color:#3b82f6">■</i> Expiring 30d ({{ $expiring30 }})</span>
        </div>
        <div class="muted" style="margin-top:12px;font-size:12px">IPD Pending Sales Orders: <strong>{{ $ipdPending }}</strong></div>
    </div>

    <div>
        <div class="card">
            <h3 style="margin-bottom:10px">Today's Invoice List</h3>
            <div class="table-wrap" style="max-height:300px;overflow-y:auto"><table>
                <thead><tr><th>Sale</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($recentSales->where('date', today()->toDateString()) as $s)
                <tr>
                    <td><a href="{{ route('his.show', ['pharmacy_sales', $s->id]) }}">{{ $s->sale_no }}</a></td>
                    <td>{{ $s->customer_name ?? $s->patient->full_name ?? '—' }}</td>
                    <td>৳{{ number_format($s->total,0) }}</td>
                    <td><span class="badge {{ $s->status === 'completed' ? 'green' : ($s->status === 'returned' ? 'red' : 'amber') }}">{{ $s->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="muted">No sales yet today.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="card" style="margin-top:16px">
            <h3 style="margin-bottom:10px">Pharmacy Modules</h3>
            <div class="module-grid">
                @foreach([
                    ['pharmacy_sales', 'Sales Order', 'SO'],
                    ['medicines', 'Medicine Info', 'MI'],
                    ['medicine_batches', 'Stock Batches', 'SB'],
                    ['purchase_orders', 'Purchase Orders', 'PO'],
                    ['purchase_order_items', 'PO Items', 'PI'],
                    ['suppliers', 'Suppliers', 'SP'],
                    ['pharmacy_sale_items', 'Sale Items', 'SI'],
                ] as [$key, $label, $ic])
                <a class="module-tile" href="{{ route('his.index', $key) }}">
                    <span class="module-ic" style="background:#7c3aed">{{ $ic }}</span>
                    <span class="module-name">{{ $label }}</span>
                </a>
                @endforeach
                <a class="module-tile" href="{{ route('his.index','patients') }}">
                    <span class="module-ic" style="background:#0f766e">PT</span>
                    <span class="module-name">Patients</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="actions" style="justify-content:space-between">
        <h3>Sales — Invoice Quick Search</h3>
        <form method="GET" style="display:flex;gap:6px;align-items:center">
            <input type="date" name="from" value="{{ $from }}">
            <span class="muted">to</span>
            <input type="date" name="to" value="{{ $to }}">
            <button class="btn btn-outline btn-sm" type="submit">Search</button>
        </form>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Sale No</th><th>Customer</th><th>Patient</th><th>Date</th><th>Total</th><th>Method</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($recentSales as $s)
        <tr>
            <td><a href="{{ route('his.show', ['pharmacy_sales', $s->id]) }}">{{ $s->sale_no }}</a></td>
            <td>{{ $s->customer_name ?? '—' }}</td>
            <td>{{ $s->patient->full_name ?? '—' }}</td>
            <td>{{ $s->date }}</td>
            <td>৳{{ number_format($s->total,0) }}</td>
            <td><span class="badge blue">{{ $s->payment_method }}</span></td>
            <td><span class="badge {{ $s->status === 'completed' ? 'green' : ($s->status === 'returned' ? 'red' : 'amber') }}">{{ $s->status }}</span></td>
        </tr>
        @empty
        <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No sales in range.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
