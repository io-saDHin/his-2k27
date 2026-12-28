@extends('layouts.app')
@section('title', 'Cafeteria & Logistics')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">Cafeteria &amp; Logistics</h2>
        <div class="muted">Kitchen POS, staff meals, menu &amp; inventory — {{ \Carbon\Carbon::parse($today)->format('l, d M Y') }}</div>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn btn-primary" href="{{ route('cafeteria.pos') }}">🧾 New Order (POS)</a>
    </div>
</div>

<div class="stats" style="margin-top:14px">
    <div class="stat"><div class="num">{{ $stats['orders_today'] }}</div><div class="lbl">Orders Today</div></div>
    <div class="stat"><div class="num" style="color:#16a34a">৳{{ number_format($stats['revenue_today'], 0) }}</div><div class="lbl">Revenue Today</div></div>
    <div class="stat"><div class="num" style="color:#0ea5e9">৳{{ number_format($stats['revenue_month'], 0) }}</div><div class="lbl">Revenue This Month</div></div>
    <div class="stat"><div class="num" style="color:#f59e0b">{{ $stats['active_orders'] }}</div><div class="lbl">Active Orders</div></div>
    <div class="stat"><div class="num" style="color:#dc2626">{{ $stats['low_stock'] }}</div><div class="lbl">Low Stock Items</div></div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(320px,1fr);gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:10px">Today's Orders ({{ $orders->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($orders as $o)
            <tr>
                <td><b>{{ $o->order_no }}</b><br><span class="muted" style="font-size:11px">{{ $o->created_at->format('h:i A') }}</span></td>
                <td>{{ $o->customer_name }}<br>
                    <span class="badge {{ $o->customer_type === 'staff' ? 'blue' : ($o->customer_type === 'patient' ? 'green' : '') }}">{{ strtoupper($o->customer_type) }}</span>
                    @if($o->dietary_notes)<br><span class="muted" style="font-size:10px">Diet: {{ $o->dietary_notes }}</span>@endif
                </td>
                <td style="font-size:12px">
                    @foreach($o->items as $li){{ $li->item->name ?? '?' }} ×{{ $li->quantity }}<br>@endforeach
                </td>
                <td>৳{{ number_format($o->total, 2) }}</td>
                <td><span class="badge {{ $o->status === 'served' ? 'green' : ($o->status === 'cancelled' ? 'red' : 'amber') }}">{{ strtoupper($o->status) }}</span></td>
                <td>
                    @php $allowed = ['pending' => ['preparing' => 'Start', 'served' => 'Serve', 'cancelled' => 'Cancel'], 'preparing' => ['served' => 'Serve', 'cancelled' => 'Cancel']][$o->status] ?? []; @endphp
                    <div style="display:flex;gap:4px;flex-wrap:wrap">
                        @foreach($allowed as $st => $lbl)
                        <form method="POST" action="{{ route('cafeteria.orders.status', $o) }}" @if($st === 'cancelled') onsubmit="return confirm('Cancel order?')" @endif>@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="btn {{ $st === 'cancelled' ? 'btn-danger' : 'btn-outline' }} btn-sm" type="submit">{{ $lbl }}</button></form>
                        @endforeach
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted">No orders yet today — open the POS to start.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div>
        <div class="card">
            <h3 style="margin-bottom:10px">Menu &amp; Stock ({{ $menu->count() }})</h3>
            <div class="table-wrap" style="max-height:420px;overflow-y:auto"><table>
                <thead><tr><th>Item</th><th>Price</th><th>Stock</th></tr></thead>
                <tbody>
                @forelse($menu as $item)
                <tr>
                    <td>{{ $item->name }} <span class="muted" style="font-size:10px">{{ ucfirst($item->category) }}</span>
                        @unless($item->available)<span class="badge red">OFF</span>@endunless
                        @if($item->isLowStock())<span class="badge amber">LOW</span>@endif
                    </td>
                    <td>৳{{ number_format($item->price, 0) }}</td>
                    <td>{{ $item->stock_qty === null ? '—' : $item->stock_qty }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="muted">No menu items yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <a class="btn btn-outline btn-sm" style="margin-top:8px" href="{{ route('his.index', 'cafeteria_items') }}">Manage Menu (full editor)</a>
        </div>

        <div class="card" style="margin-top:16px">
            <h3 style="margin-bottom:10px">Quick Add Menu Item</h3>
            <form method="POST" action="{{ route('cafeteria.items.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field full"><label>Name <span class="req">*</span></label><input type="text" name="name" required></div>
                    <div class="field">
                        <label>Category</label>
                        <select name="category">
                            @foreach(['food' => 'Food', 'beverage' => 'Beverage', 'snack' => 'Snack', 'dessert' => 'Dessert'] as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>Price (৳) <span class="req">*</span></label><input type="number" name="price" step="0.01" min="0" required></div>
                    <div class="field"><label>Stock qty (blank = untracked)</label><input type="number" name="stock_qty" min="0"></div>
                    <div class="field"><label>Low-stock alert at</label><input type="number" name="low_stock_threshold" value="5" min="0"></div>
                </div>
                <div style="margin-top:10px"><button class="btn btn-outline btn-sm" type="submit">+ Add Item</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
