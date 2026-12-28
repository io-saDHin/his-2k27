<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\FamilyMember;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class PatientDashboardController extends Controller
{
    public function show(int $id)
    {
        $patient = Patient::findOrFail($id);

        $stats = [
            'visits' => Visit::where('patient_id', $id)->count(),
            'appointments' => Appointment::where('patient_id', $id)->count(),
            'prescriptions' => Visit::where('patient_id', $id)->whereNotNull('prescription')->where('prescription', '!=', '')->count(),
            'invoices' => Invoice::where('patient_id', $id)->count(),
            'admissions' => Admission::where('patient_id', $id)->count(),
            'lab_orders' => LabOrder::where('patient_id', $id)->count(),
            'lab_results' => LabResult::whereHas('labOrder', fn ($q) => $q->where('patient_id', $id))->count(),
            'payments_received' => InvoicePayment::whereHas('invoice', fn ($q) => $q->where('patient_id', $id))->sum('amount'),
        ];

        $invoices = Invoice::where('patient_id', $id)->latest()->limit(10)->get();
        $due = Invoice::where('patient_id', $id)->sum(DB::raw('total - amount_received'));
        $received = Invoice::where('patient_id', $id)->sum('amount_received');
        $family = FamilyMember::where('patient_id', $id)->get();

        $recentVisits = Visit::where('patient_id', $id)->latest('visit_date')->limit(5)->get();
        $recentLab = LabOrder::where('patient_id', $id)
            ->with(['items.labTest', 'results'])
            ->latest()->limit(5)->get();

        return view('patient.dashboard', compact('patient', 'stats', 'invoices', 'due', 'received', 'family', 'recentVisits', 'recentLab'));
    }
}
