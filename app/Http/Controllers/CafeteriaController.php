<?php

namespace App\Http\Controllers;

use App\Models\CafeteriaItem;
use App\Models\CafeteriaOrder;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CafeteriaController extends Controller
{
    private const ORDER_FLOW = [
        'pending' => ['preparing', 'served', 'cancelled'],
        'preparing' => ['served', 'cancelled'],
        'served' => [],
        'cancelled' => [],
    ];

    public function index()
    {
        $today = today()->toDateString();

        $orders = CafeteriaOrder::with(['items.item:id,name', 'patient:id,full_name'])
            ->whereDate('order_date', $today)
            ->latest('id')->get();

        $stats = [
            'orders_today' => $orders->where('status', '!=', 'cancelled')->count(),
            'revenue_today' => $orders->where('status', '!=', 'cancelled')->sum('total'),
            'revenue_month' => CafeteriaOrder::where('status', '!=', 'cancelled')
                ->where('order_date', '>=', today()->startOfMonth())->sum('total'),
            'active_orders' => $orders->whereIn('status', ['pending', 'preparing'])->count(),
            'low_stock' => CafeteriaItem::whereNotNull('stock_qty')->get()->filter->isLowStock()->count(),
        ];

        $menu = CafeteriaItem::orderBy('category')->orderBy('name')->get();

        return view('cafeteria.index', compact('orders', 'stats', 'menu', 'today'));
    }

    public function pos()
    {
        $menu = CafeteriaItem::where('available', true)->orderBy('category')->orderBy('name')->get();
        $patients = Patient::orderBy('full_name')->get(['id', 'full_name', 'patient_no']);

        return view('cafeteria.pos', compact('menu', 'patients'));
    }

    public function storeOrder(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_type' => ['nullable', 'string', 'in:customer,staff,patient'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'order_date' => ['nullable', 'date'],
            'dietary_notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'min:0'],
        ]);

        $lines = collect($data['items'])->filter(fn ($qty) => (int) $qty > 0);
        abort_if($lines->isEmpty(), 422, 'Add at least one item.');

        $menuItems = CafeteriaItem::whereIn('id', $lines->keys())->get()->keyBy('id');
        abort_if($menuItems->count() !== $lines->count(), 422, 'Unknown menu item.');

        $order = DB::transaction(function () use ($data, $lines, $menuItems) {
            $total = 0;
            $orderItems = [];

            foreach ($lines as $itemId => $qty) {
                $item = $menuItems[$itemId];
                if ($item->stock_qty !== null && $item->stock_qty < $qty) {
                    abort(422, "Insufficient stock for {$item->name} (have {$item->stock_qty}).");
                }
                $lineTotal = $item->price * $qty;
                $total += $lineTotal;
                $orderItems[] = [
                    'cafeteria_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => $item->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($item->stock_qty !== null) {
                    $item->decrement('stock_qty', $qty);
                }
            }

            $next = CafeteriaOrder::where('order_no', 'like', 'CAF-%')->count() + 1;

            $order = CafeteriaOrder::create([
                'order_no' => sprintf('CAF-%04d', $next),
                'customer_name' => $data['customer_name'],
                'customer_type' => $data['customer_type'] ?? 'customer',
                'patient_id' => $data['patient_id'] ?? null,
                'order_date' => $data['order_date'] ?? today()->toDateString(),
                'status' => 'pending',
                'total' => $total,
                'dietary_notes' => $data['dietary_notes'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->items()->createMany($orderItems);

            return $order;
        });

        return redirect()->route('cafeteria.index')->with('success', "Order {$order->order_no} placed — total ৳{$order->total}.");
    }

    public function updateOrderStatus(Request $request, CafeteriaOrder $order)
    {
        $data = $request->validate(['status' => ['required', 'string']]);

        $allowed = self::ORDER_FLOW[$order->status] ?? [];
        abort_unless(in_array($data['status'], $allowed), 422, 'Invalid status transition.');

        $order->update(['status' => $data['status']]);

        return back()->with('success', 'Order status updated.');
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'in:food,beverage,snack,dessert'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
        ]);

        CafeteriaItem::create($data);

        return back()->with('success', 'Menu item added.');
    }
}
