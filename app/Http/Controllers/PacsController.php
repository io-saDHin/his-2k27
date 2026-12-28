<?php

namespace App\Http\Controllers;

use App\Models\PacsImage;
use App\Models\PacsStudy;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PacsController extends Controller
{
    public function index(Request $request)
    {
        $q = PacsStudy::with(['patient:id,full_name,patient_no', 'images'])->latest('study_date')->latest('id');
        if ($m = $request->modality) {
            $q->where('modality', $m);
        }
        if ($term = $request->q) {
            $q->where(fn ($w) => $w->where('study_no', 'like', "%{$term}%")
                ->orWhere('body_part', 'like', "%{$term}%")
                ->orWhereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$term}%")->orWhere('patient_no', 'like', "%{$term}%")));
        }

        return view('pacs.index', [
            'studies' => $q->paginate(20)->withQueryString(),
            'modalities' => ['CT', 'MRI', 'XR', 'US', 'MG', 'NM', 'PT', 'OT'],
        ]);
    }

    public function create()
    {
        return view('pacs.create', ['patients' => Patient::orderBy('full_name')->get(['id', 'full_name', 'patient_no'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'modality' => 'required|string|max:10',
            'body_part' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:255',
            'study_date' => 'required|date',
            'performed_by' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'images' => 'nullable|array|max:200',
            'images.*' => 'file|max:51200', // 50MB per file
        ]);

        unset($data['images']);
        $study = PacsStudy::create([
            ...$data,
            'study_no' => 'IMG-'.str_pad((string) (PacsStudy::count() + 1), 4, '0', STR_PAD_LEFT),
        ]);

        $dir = 'pacs/'.$study->study_no;
        $n = 1;
        foreach ($request->file('images', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $isDicom = $ext === 'dcm';
            $name = sprintf('%s-%03d.%s', $study->study_no, $n++, $isDicom ? 'dcm' : $ext);
            $path = $file->storeAs($dir, $name, 'public');
            PacsImage::create([
                'pacs_study_id' => $study->id,
                'series_name' => $data['body_part'] ?? 'Series 1',
                'instance_no' => $n - 1,
                'file_path' => $path,
                'mime' => $isDicom ? 'application/dicom' : ($file->getMimeType() ?: 'application/octet-stream'),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        return redirect()->route('pacs.show', $study)->with('success', "Study {$study->study_no} stored with {$study->images()->count()} image(s).");
    }

    public function show(PacsStudy $study)
    {
        $study->load(['patient', 'images']);

        return view('pacs.show', compact('study'));
    }

    public function image(PacsImage $image)
    {
        abort_unless(Storage::disk('public')->exists($image->file_path), 404);

        return Storage::disk('public')->download($image->file_path, $image->original_name ?: basename($image->file_path));
    }
}
