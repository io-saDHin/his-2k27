<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Ward;

class BedLayoutController extends Controller
{
    public function index()
    {
        $wards = Ward::with('beds')->orderBy('type')->orderBy('name')->get();

        $total = Bed::count();
        $available = Bed::where('status', 'available')->count();
        $booked = Bed::where('status', 'occupied')->count();

        $groups = $wards->groupBy(fn ($w) => $w->type ?: 'general');

        $admittedPatientBeds = Admission::where('status', 'admitted')
            ->whereNotNull('bed_id')
            ->with('patient')
            ->get()
            ->keyBy('bed_id');

        return view('ipd.beds', compact('wards', 'groups', 'total', 'available', 'booked', 'admittedPatientBeds'));
    }
}
