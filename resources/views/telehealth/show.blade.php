@extends('layouts.app')
@section('title', 'Tele-Consult '.$session->session_no)
@section('content')
@php
    $statusBadge = ['scheduled' => 'blue', 'in_progress' => 'red', 'completed' => 'green', 'cancelled' => 'red', 'no_show' => 'amber'];
    $closed = in_array($session->status, ['completed', 'cancelled', 'no_show']);
@endphp

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">{{ $session->session_no }} <span class="badge {{ $statusBadge[$session->status] ?? '' }}">{{ strtoupper(str_replace('_', ' ', $session->status)) }}</span></h2>
        <div class="muted">
            {{ $session->scheduled_at?->format('l, d M Y h:i A') }} · {{ ucfirst(str_replace('_', ' ', $session->type)) }} · {{ $session->duration_mins }} min
            @if($session->started_at) · started {{ $session->started_at->format('h:i A') }} @endif
            @if($session->ended_at) · ended {{ $session->ended_at->format('h:i A') }} @endif
        </div>
    </div>
    <a class="btn btn-outline btn-sm" href="{{ route('telehealth.schedule', ['date' => $session->scheduled_at?->toDateString()]) }}">← Schedule</a>
</div>

@if($allowedStatuses)
<div class="card" style="margin-top:14px">
    <h3 style="margin-bottom:10px">Session Status</h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        @foreach($allowedStatuses as $st)
        <form method="POST" action="{{ route('telehealth.status', $session) }}" style="display:flex;gap:6px;align-items:center">
            @csrf
            <input type="hidden" name="status" value="{{ $st }}">
            <input name="notes" placeholder="Note (optional)" style="padding:8px 12px;border:1px solid var(--border);border-radius:6px;background:var(--input-bg);color:var(--text);min-width:200px">
            <button class="btn btn-sm {{ $st === 'cancelled' || $st === 'no_show' ? 'btn-danger' : 'btn-primary' }}" type="submit">→ {{ ucfirst(str_replace('_', ' ', $st)) }}</button>
        </form>
        @endforeach
    </div>
</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:10px">Session Details</h3>
        <div class="table-wrap"><table>
            <tbody>
            <tr><td class="muted">Patient</td><td><b>{{ $session->patient->full_name ?? '—' }}</b><br><span class="muted" style="font-size:11px">{{ $session->patient->patient_no ?? '' }} · {{ $session->patient->phone ?? '' }}</span></td></tr>
            <tr><td class="muted">Doctor</td><td>{{ $session->doctor->name ?? '—' }}</td></tr>
            <tr><td class="muted">Reason</td><td>{{ $session->reason ?: '—' }}</td></tr>
            <tr><td class="muted">Meeting URL</td><td>
                @if($session->meeting_url)
                <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener">{{ $session->meeting_url }}</a>
                @else <span class="muted">—</span> @endif
            </td></tr>
            <tr><td class="muted">Notes</td><td style="white-space:pre-line">{{ $session->notes ?: '—' }}</td></tr>
            </tbody>
        </table></div>

        @if($session->status === 'in_progress' || $session->status === 'scheduled')
        <div style="margin-top:12px;padding:12px;border:1px dashed var(--border);border-radius:8px">
            <strong>Consult Room</strong>
            <div class="muted" style="font-size:12px;margin:6px 0">Patient: {{ $session->patient->full_name ?? '—' }} · {{ $session->patient->patient_no ?? '' }}</div>
            @if($session->meeting_url)
            <a class="btn btn-primary btn-sm" href="{{ $session->meeting_url }}" target="_blank" rel="noopener">Join Meeting ↗</a>
            @else
            <span class="muted" style="font-size:12px">No external meeting link set — add one via Edit below, or conduct by phone.</span>
            @endif
        </div>
        @endif

        @unless($closed)
        <details style="margin-top:12px">
            <summary class="muted" style="cursor:pointer;font-size:13px">Edit session</summary>
            <form method="POST" action="{{ route('telehealth.update', $session) }}" style="margin-top:10px">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label>Doctor</label>
                        <select name="doctor_id">
                            <option value="">—</option>
                            @foreach(\App\Models\Doctor::where('status', 'active')->orderBy('name')->get() as $d)
                            <option value="{{ $d->id }}" @selected($session->doctor_id === $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Type</label>
                        <select name="type">
                            @foreach(['video' => 'Video', 'phone' => 'Phone Call', 'follow_up' => 'Follow-up'] as $k => $v)
                            <option value="{{ $k }}" @selected($session->type === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Scheduled at</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ $session->scheduled_at?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="field">
                        <label>Duration (min)</label>
                        <input type="number" name="duration_mins" value="{{ $session->duration_mins }}" min="5" max="480">
                    </div>
                    <div class="field">
                        <label>Reason</label>
                        <input type="text" name="reason" value="{{ $session->reason }}">
                    </div>
                    <div class="field">
                        <label>Meeting URL</label>
                        <input type="text" name="meeting_url" value="{{ $session->meeting_url }}">
                    </div>
                    <div class="field full">
                        <label>Notes</label>
                        <textarea name="notes" rows="2">{{ $session->notes }}</textarea>
                    </div>
                </div>
                <div style="margin-top:10px"><button class="btn btn-outline btn-sm" type="submit">Save Changes</button></div>
            </form>
        </details>
        @endunless
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Patient Context</h3>
        <div class="muted" style="font-size:12px">
            <p><b>{{ $session->patient->full_name ?? '—' }}</b> ({{ $session->patient->patient_no ?? '—' }})</p>
            <p>Gender: {{ $session->patient->gender ?? '—' }} · DOB: {{ $session->patient->dob ?? '—' }}</p>
            <p>Phone: {{ $session->patient->phone ?? '—' }}</p>
        </div>
        <hr style="border:none;border-top:1px solid var(--border);margin:12px 0">
        <p class="muted" style="font-size:12px">For full history, open the patient's EMR or dashboard:</p>
        <a class="btn btn-outline btn-sm" href="{{ route('patient.dashboard', $session->patient_id) }}">Patient Dashboard</a>
        <a class="btn btn-outline btn-sm" href="{{ route('emr.history', $session->patient_id) }}">EMR History</a>
    </div>
</div>
@endsection
