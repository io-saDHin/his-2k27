<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;

class QuickGoController extends Controller
{
    public function go(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        abort_unless($q !== '', 404);

        $patient = Patient::where('full_name', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->orWhere('patient_no', 'like', "%{$q}%")
            ->orderBy('id')
            ->first();

        if ($patient) {
            return redirect()->route('patient.dashboard', $patient->id);
        }

        return redirect()->route('his.index', 'patients').'?q='.urlencode($q);
    }
}
