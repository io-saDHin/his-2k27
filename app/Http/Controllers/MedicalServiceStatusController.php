<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusSearchRequest;
use App\Models\AuditLog;
use App\Models\LabOrder;
use App\Models\TrackingToken;
use App\Services\MedicalServiceTrackingService as Tracker;
use Illuminate\Http\Request;

class MedicalServiceStatusController extends Controller
{
    public function index()
    {
        return view('status.index');
    }

    public function search(StatusSearchRequest $request)
    {
        $result = Tracker::search($request->validated('identifier'));

        return view('status.index', [
            'identifier' => $request->validated('identifier'),
            'result' => $result,
        ]);
    }

    public function requestOtp(Request $request)
    {
        $request->validate(['order_id' => 'required|integer|exists:lab_orders,id']);
        $order = LabOrder::with('patient')->findOrFail($request->order_id);

        if (! Tracker::requestReportOtp($order)) {
            return redirect()->route('status.index')->with('error', 'No phone number on file for this patient — please collect the report at the hospital.');
        }

        session()->put('otp_order_id', $order->id);

        return redirect()->route('status.report.otp');
    }

    public function otpForm()
    {
        abort_unless(session()->has('otp_order_id'), 404);

        return view('status.otp', ['order' => LabOrder::with('patient')->findOrFail(session('otp_order_id'))]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $order = LabOrder::with('patient')->findOrFail(session('otp_order_id'));

        if (! $order->patient?->phone || ! Tracker::verifyReportOtp($order->patient->phone, $request->code)) {
            return redirect()->route('status.report.otp')->with('error', 'Invalid or expired code. Please try again.');
        }

        $token = Tracker::issueReportToken($order, $request->ip());

        return redirect()->route('status.report', $token->token);
    }

    // Secure report view — token-gated, audit-logged, one-time-ish (30 min expiry)
    public function report(string $token)
    {
        $t = TrackingToken::where('token', $token)->firstOrFail();
        abort_unless($t->isValid(), 403, 'This report link has expired. Please verify again.');

        $t->update(['used_at' => now()]);
        $order = LabOrder::with(['patient', 'doctor.department', 'items.labTest', 'results.labTest'])->findOrFail($t->lab_order_id);

        AuditLog::create([
            'user_id' => null, 'module' => 'status_tracking', 'action' => 'report_access',
            'record_id' => $order->id,
            'new_values' => ['order_no' => $order->order_no, 'patient_id' => $order->patient_id, 'ip' => request()->ip()],
            'ip' => request()->ip(),
        ]);

        // Reuse the LIS printable report view
        $results = $order->results;
        $testNames = $order->items->map(fn ($i) => $i->labTest?->name)->filter();
        $statuses = $results->pluck('status');
        $reportStatus = $statuses->contains('delivered') ? 'delivered'
            : ($statuses->contains('verified') ? 'verified' : 'draft');

        return view('lis.report', compact('order', 'results', 'testNames', 'reportStatus'));
    }
}
