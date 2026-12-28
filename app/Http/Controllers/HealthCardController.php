<?php

namespace App\Http\Controllers;

use App\Models\HealthCard;
use App\Models\Patient;
use Picqer\Barcode\BarcodeGeneratorSVG;

class HealthCardController extends Controller
{
    // Printable patient health card (pre-existing route /patients/{id}/health-card)
    public function show(int $id)
    {
        $patient = Patient::findOrFail($id);
        $variant = (int) request('variant', 1);

        return view('patient.health-card', compact('patient', 'variant'));
    }

    public function index()
    {
        return view('healthcards.index', [
            'cards' => HealthCard::with('patient:id,full_name,patient_no')->latest()->paginate(30),
        ]);
    }

    public function label(HealthCard $healthCard)
    {
        $svg = (new BarcodeGeneratorSVG)->getBarcode(
            $healthCard->card_no, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 50
        );

        return view('healthcards.label', ['card' => $healthCard->load('patient'), 'barcode' => $svg]);
    }
}
