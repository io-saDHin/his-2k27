<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\ServiceStatusDefinition;
use App\Models\ServiceStatusEvent;
use App\Services\MedicalServiceTrackingService as Tracker;
use Illuminate\Http\Request;

class ServiceTrackingController extends Controller
{
    public function dashboard()
    {
        $defs = ServiceStatusDefinition::active()->orderBy('sort_order')->get();
        $recentEvents = ServiceStatusEvent::with(['trackable', 'changer:id,name'])->latest()->limit(15)->get();
        $delayed = LabOrder::with('patient:id,full_name,patient_no')
            ->whereIn('status', ['ordered', 'sent', 'in_progress', 'result_received'])
            ->where('order_date', '<=', now()->subHours(24)->toDateString())
            ->latest('order_date')->limit(20)->get();
        $reportAccess = AuditLog::where('module', 'status_tracking')->latest()->limit(10)->get();

        return view('tracking.dashboard', compact('defs', 'recentEvents', 'delayed', 'reportAccess'));
    }

    // Lab orders worklist with per-order status update
    public function orders(Request $request)
    {
        $q = LabOrder::with(['patient:id,full_name,patient_no', 'items.labTest:id,name'])
            ->latest('order_date')->latest('id');
        if ($s = $request->status) {
            $q->where('status', $s);
        }
        if ($term = $request->q) {
            $q->where(fn ($w) => $w->where('order_no', 'like', "%{$term}%")
                ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$term}%")->orWhere('patient_no', 'like', "%{$term}%")));
        }

        return view('tracking.orders', [
            'orders' => $q->paginate(25)->withQueryString(),
            'defs' => ServiceStatusDefinition::active()->where('is_exception', false)->orderBy('sort_order')->get(),
            'exceptions' => ServiceStatusDefinition::active()->where('is_exception', true)->orderBy('sort_order')->get(),
        ]);
    }

    // code → lab_orders.status reverse map for the workflow codes
    private const CODE_TO_LAB = [
        'order_received' => 'ordered',
        'sample_collection_pending' => 'awaiting_sample',
        'sample_collected' => 'collected',
        'sample_received_in_lab' => 'sent',
        'processing' => 'in_progress',
        'under_verification' => 'result_received',
        'report_ready' => 'completed',
        'report_delivered' => 'delivered',
        'on_hold' => 'on_hold',
        'rejected_sample' => 'rejected',
        'recollection_required' => 'recollection',
        'cancelled' => 'cancelled',
    ];

    public function updateStatus(Request $request, LabOrder $order)
    {
        $data = $request->validate([
            'status_code' => 'required|string|exists:service_status_definitions,code',
            'remarks' => 'nullable|string|max:500',
            'department' => 'nullable|string|max:60',
        ]);

        $def = ServiceStatusDefinition::where('code', $data['status_code'])->firstOrFail();
        abort_unless(in_array('lab_order', $def->applies_to ?? []), 422, 'Status does not apply to lab orders.');

        $newStatus = self::CODE_TO_LAB[$def->code] ?? 'in_progress';
        $oldStatus = $order->status;
        $order->update(['status' => $newStatus]); // model hook records the event

        // attach remarks/department to the latest event for this status
        ServiceStatusEvent::where('trackable_type', $order->getMorphClass())
            ->where('trackable_id', $order->id)->where('status_code', $def->code)
            ->latest()->first()
            ?->update(['remarks' => $data['remarks'] ?? 'Status: → '.$newStatus, 'department' => $data['department']]);

        AuditLog::create([
            'user_id' => $request->user()->id, 'module' => 'status_tracking',
            'action' => 'status_update', 'record_id' => $order->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus, 'code' => $def->code, 'remarks' => $data['remarks'] ?? null],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "{$order->order_no} → {$def->name}");
    }

    public function history(LabOrder $order)
    {
        return view('tracking.history', [
            'order' => $order->load(['patient:id,full_name,patient_no', 'items.labTest:id,name']),
            'events' => Tracker::eventsFor($order),
        ]);
    }

    public function statuses()
    {
        return view('tracking.statuses', ['defs' => ServiceStatusDefinition::orderBy('sort_order')->get()]);
    }

    public function storeStatus(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:40|alpha_dash|unique:service_status_definitions,code',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'required|integer|min:0|max:999',
            'color' => 'nullable|string|max:20',
            'applies_to' => 'nullable|array',
            'is_exception' => 'nullable|boolean',
            'active' => 'nullable|boolean',
        ]);
        $data['applies_to'] = $data['applies_to'] ?? null;
        ServiceStatusDefinition::create($data);

        return back()->with('success', 'Status definition created.');
    }

    public function updateStatusDef(Request $request, ServiceStatusDefinition $definition)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'required|integer|min:0|max:999',
            'color' => 'nullable|string|max:20',
            'applies_to' => 'nullable|array',
            'is_exception' => 'nullable|boolean',
            'active' => 'nullable|boolean',
        ]);
        $data['is_exception'] = $request->boolean('is_exception');
        $data['active'] = $request->boolean('active');
        $definition->update($data);

        return back()->with('success', 'Status updated.');
    }

    // Patient service search (staff side — full details, not masked)
    public function lookup(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate(['identifier' => 'required|string|min:3|max:60']);
            $result = Tracker::search($request->identifier);

            return view('tracking.lookup', ['identifier' => $request->identifier, 'result' => $result]);
        }

        return view('tracking.lookup', ['identifier' => '', 'result' => null]);
    }
}
