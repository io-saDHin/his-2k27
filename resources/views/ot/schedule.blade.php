@extends('layouts.app')
@section('title', 'OT Surgery Schedule')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <h2 style="margin:0">Surgery Schedule</h2>
    <div style="display:flex;gap:8px;align-items:center">
        <a class="btn btn-outline btn-sm" href="{{ route('ot.index') }}">← OT Board</a>
        <form method="GET" style="display:flex;gap:6px">
            <input type="date" name="date" value="{{ $date }}" style="padding:8px 12px;border:1px solid var(--border);border-radius:6px;background:var(--input-bg);color:var(--text)">
            <button class="btn btn-outline btn-sm" type="submit">Go</button>
        </form>
    </div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(320px,1fr);gap:16px;margin-top:14px">
    <div class="card">
        <h3 style="margin-bottom:10px">Cases — {{ \Carbon\Carbon::parse($date)->format('l, d M Y') }} ({{ $surgeries->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Time</th><th>Surg. No</th><th>Patient</th><th>Procedure</th><th>Room</th><th>Surgeon</th><th>Type</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($surgeries as $s)
            <tr>
                <td>{{ $s->scheduled_at?->format('h:i A') }}</td>
                <td><b>{{ $s->surgery_no }}</b></td>
                <td>{{ $s->patient->full_name ?? '—' }}<br><span class="muted" style="font-size:11px">{{ $s->patient->patient_no ?? '' }}</span></td>
                <td>{{ $s->procedure ?: $s->diagnosis ?: '—' }}</td>
                <td>{{ $s->otRoom->name ?? '—' }}</td>
                <td>{{ $s->surgeon->name ?? '—' }}</td>
                <td><span class="badge {{ $s->priority === 'emergency' ? 'red' : ($s->priority === 'urgent' ? 'amber' : 'blue') }}">{{ strtoupper($s->priority ?? $s->type) }}</span></td>
                <td>{{ ucfirst(str_replace('_', ' ', $s->status)) }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('ot.surgeries.show', $s) }}">Open</a></td>
            </tr>
            @empty
            <tr><td colspan="9" class="muted">No surgeries scheduled for this date.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Book Surgery</h3>
        <form method="POST" action="{{ route('ot.surgeries.store') }}">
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
                    <label for="f_surgeon">Surgeon</label>
                    <select name="surgeon_id" id="f_surgeon">
                        <option value="">—</option>
                        @foreach($surgeons as $d)
                        <option value="{{ $d->id }}" @selected((string) old('surgeon_id') === (string) $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_anaes">Anaesthetist</label>
                    <select name="anaesthetist_id" id="f_anaes">
                        <option value="">—</option>
                        @foreach($anaesthetists as $d)
                        <option value="{{ $d->id }}" @selected((string) old('anaesthetist_id') === (string) $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_room">OT Room</label>
                    <select name="ot_room_id" id="f_room">
                        <option value="">— unassigned —</option>
                        @foreach($rooms as $r)
                        <option value="{{ $r->id }}" @selected((string) old('ot_room_id') === (string) $r->id)>{{ $r->name }} ({{ $r->type }})</option>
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
                    <input type="number" name="duration_mins" id="f_dur" value="{{ old('duration_mins', 60) }}" min="5" max="1440">
                </div>
                <div class="field">
                    <label for="f_prio">Priority</label>
                    <select name="priority" id="f_prio">
                        @foreach(['elective' => 'Elective', 'urgent' => 'Urgent', 'emergency' => 'Emergency'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('priority', 'elective') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_type">Type</label>
                    <select name="type" id="f_type">
                        @foreach(['elective' => 'Elective', 'emergency' => 'Emergency', 'day_case' => 'Day Case'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('type', 'elective') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_anaestype">Anaesthesia</label>
                    <select name="anaesthesia_type" id="f_anaestype">
                        <option value="">—</option>
                        @foreach(['general' => 'General', 'regional' => 'Regional', 'spinal' => 'Spinal', 'epidural' => 'Epidural', 'local' => 'Local', 'sedation' => 'Sedation', 'none' => 'None'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('anaesthesia_type') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f_diag">Diagnosis</label>
                    <input type="text" name="diagnosis" id="f_diag" value="{{ old('diagnosis') }}" placeholder="Diagnosis / indication">
                </div>
                <div class="field">
                    <label for="f_proc">Procedure</label>
                    <input type="text" name="procedure" id="f_proc" value="{{ old('procedure') }}" placeholder="Operation name">
                </div>
                <div class="field full">
                    <label for="f_notes">Notes</label>
                    <textarea name="notes" id="f_notes" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div style="margin-top:14px">
                <button class="btn btn-primary" type="submit">Schedule Surgery</button>
            </div>
            <p class="muted" style="font-size:11px;margin:8px 0 0">Creates a SUR-#### case with the standard WHO surgical safety checklist attached.</p>
        </form>
    </div>
</div>
@endsection
