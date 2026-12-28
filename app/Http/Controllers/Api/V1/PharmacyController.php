<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Http\Resources\PharmacySaleResource;
use App\Models\Medicine;
use App\Models\PharmacySale;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function medicines(Request $request)
    {
        abort_unless($request->user()->canModule('medicines', 'view'), 403);

        $q = Medicine::with('batches')->latest('id');

        if ($term = $request->q) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('generic_name', 'like', "%{$term}%"));
        }
        if ($request->low_stock === '1') {
            $q->whereRaw('(SELECT COALESCE(SUM(qty),0) FROM medicine_batches WHERE medicine_batches.medicine_id = medicines.id) <= medicines.reorder_level');
        }

        $medicines = $q->paginate(min((int) $request->per_page ?: 50, 100))->withQueryString();
        $medicines->getCollection()->each(fn ($m) => $m->stock_qty = $m->batches->sum('qty'));

        return MedicineResource::collection($medicines);
    }

    public function sales(Request $request)
    {
        abort_unless($request->user()->canModule('pharmacy_sales', 'view'), 403);

        $q = PharmacySale::with(['patient:id,patient_no,full_name', 'items'])->latest('id');

        if ($request->date) {
            $q->whereDate('date', $request->date);
        }
        if ($request->status) {
            $q->where('status', $request->status);
        }

        return PharmacySaleResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }
}
