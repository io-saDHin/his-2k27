@extends('layouts.app')
@section('title', 'PACS / Imaging')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#7c3aed,#6d28d9);border:none">
    <div>
        <h2 style="margin:0;color:#fff">🩻 PACS / Imaging Studies</h2>
        <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">DICOM studies & image archive · {{ $studies->total() }} studies</div>
    </div>
    <a class="btn" style="background:#fff;color:#6d28d9" href="{{ route('pacs.create') }}">+ New Study</a>
</div>

<div class="card">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;padding:12px;background:var(--thead);border-radius:8px;align-items:end">
        <div class="field" style="min-width:220px">
            <label>Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Study no / patient / body part">
        </div>
        <div class="field" style="min-width:150px">
            <label>Modality</label>
            <select name="modality">
                <option value="">All modalities</option>
                @foreach($modalities as $m)<option value="{{ $m }}" @selected(request('modality')===$m)>{{ $m }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-outline btn-sm" type="submit">Filter</button>
        <a class="btn btn-outline btn-sm" href="{{ route('pacs.index') }}">Reset</a>
    </form>

    <div class="table-wrap"><table>
        <thead><tr><th>Study</th><th>Patient</th><th>Modality</th><th>Body Part</th><th>Date</th><th>Images</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($studies as $s)
            <tr>
                <td><strong>{{ $s->study_no }}</strong><br><span class="muted">{{ $s->description }}</span></td>
                <td>{{ $s->patient->full_name ?? '—' }}<br><span class="muted">{{ $s->patient->patient_no ?? '' }}</span></td>
                <td><span class="badge" style="background:#7c3aed;color:#fff">{{ $s->modality }}</span></td>
                <td>{{ $s->body_part ?? '—' }}</td>
                <td>{{ $s->study_date?->format('d M Y') }}</td>
                <td><span class="badge blue">{{ $s->images->count() }}</span></td>
                <td><span class="badge {{ in_array($s->status, ['reported','completed','verified']) ? 'green' : ($s->status === 'cancelled' ? 'red' : 'amber') }}">{{ ucfirst(str_replace('_',' ',$s->status)) }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('pacs.show', $s) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:30px">No imaging studies yet. <a href="{{ route('pacs.create') }}">Create one</a>.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination">
        {{ $studies->links() }}
    </div>
</div>
@endsection
