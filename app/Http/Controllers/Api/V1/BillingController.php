<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function invoices(Request $request)
    {
        abort_unless($request->user()->canModule('invoices', 'view'), 403);

        $q = Invoice::with(['patient:id,patient_no,full_name', 'doctor:id,name'])->latest('id');

        if ($request->patient_id) {
            $q->where('patient_id', $request->patient_id);
        }
        if ($request->status) {
            $q->where('status', $request->status);
        }
        if ($request->service_type) {
            $q->where('service_type', $request->service_type);
        }
        if ($request->date) {
            $q->whereDate('date', $request->date);
        }

        return InvoiceResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->canModule('invoices', 'view'), 403);

        $invoice->load(['patient', 'doctor', 'items', 'payments']);

        return new InvoiceResource($invoice);
    }

    // Outstanding dues list — billing app home screen
    public function dues(Request $request)
    {
        abort_unless($request->user()->canModule('invoices', 'view'), 403);

        $q = Invoice::with(['patient:id,patient_no,full_name', 'doctor:id,name'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->latest('id');

        return InvoiceResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }
}
