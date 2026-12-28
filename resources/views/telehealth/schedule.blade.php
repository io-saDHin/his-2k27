@extends('layouts.app')
@section('title', 'Schedule Tele-Consult')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <h2 style="margin:0">Tele-Consult Schedule — {{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</h2>
    <div style="display:flex;gap:8px;align-items:center">
        <a class="btn btn-outline btn-sm" href="{{ route('telehealth.index') }}">← Telehealth</a>
        <form method="GET" style="display:flex;gap:6px">
            <input type="date" name="date" value="{{ $date }}">
            <button class="btn btn-outline btn-sm" type="submit">Go</button>
        </form>
    </div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(320px,1fr);gap:16px;margin-top:14px">
    <div class="card">
        <h3 style="margin-bottom:10px">Sessions ({{ $sessions->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Time</th><th>Session</th><th>Patient</th><th>Doctor</th><th>Type</th><th>Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($sessions as $s)
            <tr>
                <td>{{ $s->scheduled_at?->format('h:i A') }}</td>
                <td><b>{{ $s->session_no }}</b></td>
                <td>{{ $s->patient->full_name ?? '—' }}<br><span class="muted" style="font-size:11px">{{ $s->patient->patient_no ?? '' }}</span></td>
                <td>{{ $s->doctor->name ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $s->type)) }}</td>
                <td>{{ $s->reason ?: '—' }}</td>
                <td><span class="badge {{ $s->status === 'completed' ? 'green' : ($s->status === 'in_progress' ? 'red' : 'blue') }}">{{ strtoupper(str_replace('_', ' ', $s->status)) }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('telehealth.show', $s) }}">Open</a></td>
            </tr>
            @empty
            <tr><td colspan="8" class="muted">No sessions on this date.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Book Tele-Consult</h3>
        <form method="POST" action="{{ route('telehealth.sessions.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field full">
                    <label for="f_patient">Patient <span class="req">*</span></label>
                    <select name="patient_id" id="f_patient" required>
                        <option value="">— select patient —</option>
                        @foreach($patients as $p)
                        <option value="{{ $p->id }}" @selected((string) old('patient_id') === (string) $p->id)>{{ $p->full_name }} ({{ $p->patient_no }})</option>
                        @endforeach
                    </select>
                    @error('patient_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="f_doctor">Doctor</label>
                    <select name="doctor_id" id="f_doctor">
                        <option value="">—</option>
                        @foreach($doctors as $d)
                        <option value="{{ $d->id }}" @selected((string) old('doctor_id') === (string) $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_type">Type</label>
                    <select name="type" id="f_type">
                        @foreach(['video' => 'Video', 'phone' => 'Phone Call', 'follow_up' => 'Follow-up'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('type', 'video') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_sched">Scheduled <span class="req">*</span></label>
                    <input type="datetime-local" name="scheduled_at" id="f_sched" value="{{ old('scheduled_at') }}" required>
                    @error('scheduled_at')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="f_dur">Duration (min)</label>
                    <input type="number" name="duration_mins" id="f_dur" value="{{ old('duration_mins', 15) }}" min="5" max="480">
                </div>
                <div class="field">
                    <label for="f_reason">Reason / Chief Complaint</label>
                    <input type="text" name="reason" id="f_reason" value="{{ old('reason') }}">
                </div>
                <div class="field full">
                    <label for="f_meeting">Meeting URL (optional)</label>
                    <input type="text" name="meeting_url" id="f_meeting" value="{{ old('meeting_url') }}" placeholder="External video link, if any">
                </div>
                <div class="field full">
                    <label for="f_notes">Notes</label>
                    <textarea name="notes" id="f_notes" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div style="margin-top:14px"><button class="btn btn-primary" type="submit">Schedule Session</button></div>
        </form>
    </div>
</div>
@endsection
