@extends('layouts.app')
@section('title', 'New Imaging Study')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px">
 <h2 style="margin:0">New Imaging Study</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('pacs.index') }}">← Studies</a>
</div>

<div class="card" style="max-width:720px">
 <form method="POST" action="{{ route('pacs.store') }}" enctype="multipart/form-data">
  @csrf
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
   <div><label>Patient *</label>
    <select name="patient_id" required style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px">
     <option value="">— select —</option>
     @foreach($patients as $p)<option value="{{ $p->id }}" @selected(old('patient_id')==$p->id)>{{ $p->full_name }} ({{ $p->patient_no }})</option>@endforeach
    </select></div>
   <div><label>Modality *</label>
    <select name="modality" required style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px">
     @foreach(['CT','MRI','XR','US','MG','NM','PT','OT'] as $m)<option @selected(old('modality')===$m)>{{ $m }}</option>@endforeach
    </select></div>
   <div><label>Body Part</label><input name="body_part" value="{{ old('body_part') }}" style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px" placeholder="e.g. Chest, Abdomen"></div>
   <div><label>Study Date *</label><input type="date" name="study_date" value="{{ old('study_date', today()->toDateString()) }}" required style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px"></div>
   <div><label>Description</label><input name="description" value="{{ old('description') }}" style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px" placeholder="e.g. CT Chest without contrast"></div>
   <div><label>Performed By</label><input name="performed_by" value="{{ old('performed_by') }}" style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px"></div>
  </div>
  <div style="margin-top:12px"><label>Images / DICOM files</label>
   <input type="file" name="images[]" multiple accept="image/*,.dcm,.dicom" style="width:100%;padding:9px;border:1.5px dashed #cbd5e1;border-radius:8px">
   <p class="muted" style="font-size:11px;margin-top:4px">JPG/PNG/WebP display in the viewer; .dcm DICOM files are stored securely for download (use a DICOM viewer for full rendering).</p>
  </div>
  <div style="margin-top:12px"><label>Notes</label><textarea name="notes" rows="2" style="width:100%;padding:9px;border:1.5px solid #cbd5e1;border-radius:8px">{{ old('notes') }}</textarea></div>
  <button class="btn" style="margin-top:14px">Store Study</button>
 </form>
</div>
@endsection
