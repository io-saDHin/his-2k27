<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\PortalUser;
use App\Services\SmsService;
use Illuminate\Http\Request;

class LabReportController extends Controller
{
    // P11 — printable lab report for an order
    public function report(int $id)
    {
        $order = LabOrder::with(['patient', 'doctor.department', 'items.labTest', 'results.labTest'])->findOrFail($id);

        $results = $order->results;
        $testNames = $order->items->map(fn ($i) => $i->labTest?->name)->filter();

        // Overall report status: Draft → Verified → Delivered
        $statuses = $results->pluck('status');
        $reportStatus = $statuses->contains('delivered') ? 'delivered'
            : ($statuses->contains('verified') ? 'verified' : 'draft');

        return view('lis.report', compact('order', 'results', 'testNames', 'reportStatus'));
    }

    // P12 Step 2 — lab technician marks sample collected, then order is sent to analyzers
    public function collect(int $id)
    {
        $order = LabOrder::findOrFail($id);
        if (in_array($order->status, ['ordered', 'collected'], true)) {
            $order->update(['status' => 'collected', 'collected_at' => now()]);
            $order->dispatchToAnalyzers();

            return back()->with('success', "Sample for {$order->order_no} collected — order dispatched to analyzers.");
        }

        return back()->with('error', "Cannot collect — order is {$order->status}.");
    }

    // P11 — pathologist verifies all results on the report
    public function verify(int $id)
    {
        $order = LabOrder::findOrFail($id);
        $order->results()->update(['status' => 'verified']);
        if ($order->status !== 'completed') {
            $order->update(['status' => 'completed']);
        }

        return back()->with('success', 'Report verified by pathologist.');
    }

    // P11 — mark delivered + notify patient by SMS (simulated gateway)
    public function deliver(Request $request, int $id)
    {
        $order = LabOrder::with('patient')->findOrFail($id);
        $order->results()->update(['status' => 'delivered']);

        $phone = $order->patient?->phone;
        if ($phone) {
            SmsService::send($phone, "Dear {$order->patient->full_name}, your lab report ({$order->order_no}) is ready. Please collect it from the hospital.", 'report_delivered');
        }
        // Portal notification (patient self-service)
        if ($order->patient_id) {
            PortalUser::notifyPatient(
                $order->patient_id, 'report_ready',
                'Lab Report Ready',
                "Your report {$order->order_no} is now available for download in the Patient Portal.",
                route('portal.reports')
            );
        }

        return back()->with('success', 'Report marked delivered'.($phone ? ' — SMS notification sent.' : '.'));
    }
}
