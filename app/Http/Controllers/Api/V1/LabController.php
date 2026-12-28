<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalyzerResultResource;
use App\Http\Resources\LabOrderResource;
use App\Models\AnalyzerResult;
use App\Models\LabOrder;
use Illuminate\Http\Request;

class LabController extends Controller
{
    public function orders(Request $request)
    {
        abort_unless($request->user()->canModule('lab_orders', 'view'), 403);

        $q = LabOrder::with([
            'patient:id,patient_no,full_name',
            'doctor:id,name',
            'items.labTest:id,name',
            'results',
        ])->latest('order_date')->latest('id');

        if ($request->patient_id) {
            $q->where('patient_id', $request->patient_id);
        }
        if ($request->status) {
            $q->where('status', $request->status);
        }
        if ($request->date) {
            $q->whereDate('order_date', $request->date);
        }

        return LabOrderResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }

    public function show(Request $request, LabOrder $labOrder)
    {
        abort_unless($request->user()->canModule('lab_orders', 'view'), 403);

        $labOrder->load([
            'patient', 'doctor',
            'items.labTest',
            'results',
        ]);

        return new LabOrderResource($labOrder);
    }

    // Live feed of analyzer results (HL7/ASTM machine output)
    public function analyzerResults(Request $request)
    {
        abort_unless($request->user()->canModule('analyzer_results', 'view'), 403);

        $q = AnalyzerResult::with(['machine:id,name', 'labOrder:id,order_no'])
            ->latest('received_at')->latest('id');

        if ($request->flag) {
            $q->where('flag', $request->flag);
        }
        if ($request->abnormal === '1') {
            $q->where('flag', '!=', 'normal');
        }

        return AnalyzerResultResource::collection(
            $q->paginate(min((int) $request->per_page ?: 50, 100))->withQueryString()
        );
    }
}
