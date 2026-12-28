@extends('layouts.app')
@section('title', 'Study ' . $study->study_no)
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#7c3aed,#6d28d9);border:none">
    <div>
        <h2 style="margin:0;color:#fff">🩻 {{ $study->study_no }} <span class="badge" style="background:#fff;color:#6d28d9">{{ $study->modality }}</span></h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">
            {{ $study->patient->full_name ?? '—' }} ({{ $study->patient->patient_no ?? '—' }}) · {{ $study->body_part ?? '—' }} · {{ $study->study_date?->format('d M Y') }} · {{ ucfirst(str_replace('_',' ',$study->status)) }}
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" style="background:#fff;color:#6d28d9" href="{{ route('pacs.index') }}">← Studies</a>
        <button class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" onclick="window.print()">🖨️ Print</button>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    <div class="card">
        <h3>Study Details</h3>
        <table>
            <tbody>
                <tr><th style="width:130px">Patient</th><td><strong>{{ $study->patient->full_name ?? '—' }}</strong><br><span class="muted">{{ $study->patient->patient_no ?? '—' }}</span></td></tr>
                <tr><th>Modality</th><td><span class="badge" style="background:#7c3aed;color:#fff">{{ $study->modality }}</span></td></tr>
                <tr><th>Body Part</th><td>{{ $study->body_part ?? '—' }}</td></tr>
                <tr><th>Date</th><td>{{ $study->study_date?->format('d M Y') }}</td></tr>
                <tr><th>Performed By</th><td>{{ $study->performed_by ?? '—' }}</td></tr>
                <tr><th>Description</th><td>{{ $study->description ?? '—' }}</td></tr>
                <tr><th>Status</th><td><span class="badge {{ in_array($study->status, ['reported','completed','verified']) ? 'green' : 'amber' }}">{{ ucfirst(str_replace('_',' ',$study->status)) }}</span></td></tr>
                <tr><th>Images</th><td><span class="badge blue">{{ $study->images->count() }}</span></td></tr>
            </tbody>
        </table>
        @if($study->notes)<p class="muted" style="font-size:12px;border-top:1px solid var(--border);padding-top:8px;margin-top:8px">{{ $study->notes }}</p>@endif
    </div>

    <div class="card" style="grid-column:1/-1">
        <h3>Image Viewer <span class="muted" style="font-weight:400;font-size:12px">({{ $study->images->count() }} images)</span></h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
            @forelse($study->images as $img)
            <div style="border:1px solid var(--border);border-radius:10px;overflow:hidden;background:#0f172a">
                @if($img->isViewable())
                    <a href="{{ $img->url() }}" target="_blank"><img src="{{ $img->url() }}" loading="lazy" style="width:100%;height:180px;object-fit:contain;display:block" alt="{{ $img->original_name }}"></a>
                @else
                    <div style="height:180px;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:13px">DICOM file<br><span style="font-size:11px">{{ strtoupper(pathinfo($img->original_name ?? '', PATHINFO_EXTENSION) ?: 'DCM') }}</span></div>
                @endif
                <div style="padding:8px 10px;font-size:11px;color:#cbd5e1;display:flex;justify-content:space-between;align-items:center">
                    <span>#{{ $img->instance_no }} {{ $img->series_name }}</span>
                    <a href="{{ route('pacs.image', $img) }}" style="color:#5eead4">Download</a>
                </div>
            </div>
            @empty
            <p class="muted">No images attached to this study.</p>
            @endforelse
        </div>
        <p class="muted" style="margin-top:10px;font-size:11px">DICOM (.dcm) files are stored securely and available for download — open them in a certified DICOM viewer for diagnostic rendering. Web images (JPG/PNG) display inline.</p>
    </div>
</div>
@endsection
