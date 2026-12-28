@extends('layouts.app')
@section('title', 'Surgery '.$surgery->surgery_no)
@section('content')
@php
    $statusBadge = ['scheduled' => 'blue', 'pre_op' => 'amber', 'in_ot' => 'red', 'post_op' => 'amber', 'completed' => 'green', 'cancelled' => 'red'];
    $closed = in_array($surgery->status, ['completed', 'cancelled']);
    $vitalCols = ['hr' => 'HR', 'sbp' => 'SBP', 'dbp' => 'DBP', 'spo2' => 'SpO₂', 'rr' => 'RR', 'temperature' => 'Temp', 'etco2' => 'EtCO₂'];
@endphp

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">{{ $surgery->surgery_no }} <span class="badge {{ $statusBadge[$surgery->status] ?? '' }}">{{ strtoupper(str_replace('_', ' ', $surgery->status)) }}</span></h2>
        <div class="muted">
            {{ $surgery->scheduled_at?->format('l, d M Y h:i A') }} · {{ $surgery->otRoom->name ?? 'No room' }} · {{ $surgery->duration_mins }} min planned
            @if($surgery->actual_start) · started {{ $surgery->actual_start->format('h:i A') }} @endif
            @if($surgery->actual_end) · ended {{ $surgery->actual_end->format('h:i A') }} @endif
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-outline btn-sm" href="{{ route('ot.schedule', ['date' => $surgery->scheduled_at?->toDateString()]) }}">← Schedule</a>
        <a class="btn btn-outline btn-sm" href="{{ route('patient.dashboard', $surgery->patient_id) }}">Patient Dashboard</a>
    </div>
</div>

@if($allowedStatuses)
<div class="card" style="margin-top:14px">
    <h3 style="margin-bottom:10px">Status Transition</h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        @foreach($allowedStatuses as $st)
        <form method="POST" action="{{ route('ot.surgeries.status', $surgery) }}" style="display:flex;gap:6px;align-items:center">
            @csrf
            <input type="hidden" name="status" value="{{ $st }}">
            @if($st === 'completed')
            <input name="notes" placeholder="Post-op notes (optional)" style="padding:8px 12px;border:1px solid var(--border);border-radius:6px;background:var(--input-bg);color:var(--text);min-width:220px">
            @endif
            <button class="btn btn-sm {{ $st === 'cancelled' ? 'btn-danger' : 'btn-primary' }}" type="submit">→ {{ ucfirst(str_replace('_', ' ', $st)) }}</button>
        </form>
        @endforeach
    </div>
</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:10px">Case Details</h3>
        <div class="table-wrap"><table>
            <tbody>
            <tr><td class="muted">Patient</td><td><b>{{ $surgery->patient->full_name ?? '—' }}</b><br><span class="muted" style="font-size:11px">{{ $surgery->patient->patient_no ?? '' }} · {{ $surgery->patient->phone ?? '' }}</span></td></tr>
            <tr><td class="muted">Diagnosis</td><td>{{ $surgery->diagnosis ?: '—' }}</td></tr>
            <tr><td class="muted">Procedure</td><td>{{ $surgery->procedure ?: '—' }}</td></tr>
            <tr><td class="muted">Surgeon</td><td>{{ $surgery->surgeon->name ?? '—' }}</td></tr>
            <tr><td class="muted">Anaesthetist</td><td>{{ $surgery->anaesthetist->name ?? '—' }} @if($surgery->anaesthesia_type)<span class="muted">({{ ucfirst($surgery->anaesthesia_type) }})</span>@endif</td></tr>
            <tr><td class="muted">Priority / Type</td><td><span class="badge {{ $surgery->priority === 'emergency' ? 'red' : ($surgery->priority === 'urgent' ? 'amber' : 'blue') }}">{{ strtoupper($surgery->priority ?? 'elective') }}</span> <span class="muted">{{ ucfirst(str_replace('_', ' ', $surgery->type)) }}</span></td></tr>
            <tr><td class="muted">Blood loss</td><td>{{ $surgery->blood_loss_ml !== null ? $surgery->blood_loss_ml.' mL' : '—' }}</td></tr>
            <tr><td class="muted">Complications</td><td>{{ $surgery->complications ?: 'None recorded' }}</td></tr>
            <tr><td class="muted">Notes</td><td>{{ $surgery->notes ?: '—' }}</td></tr>
            @if($surgery->post_op_notes)<tr><td class="muted">Post-op notes</td><td>{{ $surgery->post_op_notes }}</td></tr>@endif
            </tbody>
        </table></div>

        @unless($closed)
        <details style="margin-top:12px">
            <summary class="muted" style="cursor:pointer;font-size:13px">Edit schedule / clinical details</summary>
            <form method="POST" action="{{ route('ot.surgeries.update', $surgery) }}" style="margin-top:10px">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label>OT Room</label>
                        <select name="ot_room_id">
                            <option value="">— unassigned —</option>
                            @foreach(\App\Models\OtRoom::orderBy('name')->get() as $r)
                            <option value="{{ $r->id }}" @selected($surgery->ot_room_id === $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Scheduled at</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ $surgery->scheduled_at?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="field">
                        <label>Duration (min)</label>
                        <input type="number" name="duration_mins" value="{{ $surgery->duration_mins }}" min="5" max="1440">
                    </div>
                    <div class="field">
                        <label>Priority</label>
                        <select name="priority">
                            @foreach(['elective' => 'Elective', 'urgent' => 'Urgent', 'emergency' => 'Emergency'] as $k => $v)
                            <option value="{{ $k }}" @selected($surgery->priority === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Anaesthesia</label>
                        <select name="anaesthesia_type">
                            <option value="">—</option>
                            @foreach(['general' => 'General', 'regional' => 'Regional', 'spinal' => 'Spinal', 'epidural' => 'Epidural', 'local' => 'Local', 'sedation' => 'Sedation', 'none' => 'None'] as $k => $v)
                            <option value="{{ $k }}" @selected($surgery->anaesthesia_type === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Blood loss (mL)</label>
                        <input type="number" name="blood_loss_ml" value="{{ $surgery->blood_loss_ml }}" min="0">
                    </div>
                    <div class="field">
                        <label>Complications</label>
                        <input type="text" name="complications" value="{{ $surgery->complications }}" placeholder="None">
                    </div>
                    <div class="field full">
                        <label>Diagnosis</label>
                        <input type="text" name="diagnosis" value="{{ $surgery->diagnosis }}">
                    </div>
                    <div class="field full">
                        <label>Procedure</label>
                        <input type="text" name="procedure" value="{{ $surgery->procedure }}">
                    </div>
                    <div class="field full">
                        <label>Notes</label>
                        <textarea name="notes" rows="2">{{ $surgery->notes }}</textarea>
                    </div>
                </div>
                <div style="margin-top:10px"><button class="btn btn-outline btn-sm" type="submit">Save Changes</button></div>
            </form>
        </details>
        @endunless
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h3 style="margin:0">Safety Checklist</h3>
            <span class="badge {{ $checklistProgress['percent'] === 100 ? 'green' : 'amber' }}">{{ $checklistProgress['done'] }}/{{ $checklistProgress['total'] }} · {{ $checklistProgress['percent'] }}%</span>
        </div>
        @php $currentCat = null; @endphp
        @foreach($surgery->checklistItems->groupBy('category') as $cat => $items)
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:10px 0 4px">{{ \App\Http\Controllers\OtController::CHECKLIST_CATEGORIES[$cat] ?? ucfirst(str_replace('_', ' ', $cat)) }}</div>
        @foreach($items as $item)
        <form method="POST" action="{{ route('ot.checklist.toggle', $item) }}" style="display:flex;gap:8px;align-items:flex-start;padding:6px 0;border-bottom:1px solid var(--border)">
            @csrf
            <button type="submit" class="btn btn-sm {{ $item->is_done ? 'btn-primary' : 'btn-outline' }}" style="min-width:34px">{{ $item->is_done ? '✓' : '' }}</button>
            <div style="flex:1">
                <div style="{{ $item->is_done ? 'text-decoration:line-through;color:var(--muted)' : '' }}">{{ $item->label }}</div>
                @if($item->is_done && $item->doneBy)
                <div class="muted" style="font-size:10px">by {{ $item->doneBy->name }} · {{ $item->done_at?->format('h:i A') }}</div>
                @endif
            </div>
        </form>
        @endforeach
        @endforeach
        @unless($closed)
        <form method="POST" action="{{ route('ot.checklist.store', $surgery) }}" style="display:flex;gap:8px;margin-top:10px">
            @csrf
            <select name="category" style="max-width:160px">
                @foreach(\App\Http\Controllers\OtController::CHECKLIST_CATEGORIES as $k => $v)
                <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            <input name="label" placeholder="Add custom checklist item" required style="flex:1">
            <button class="btn btn-outline btn-sm" type="submit">+</button>
        </form>
        @endunless
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:16px;margin-top:16px">
    <div class="card">
        <h3 style="margin-bottom:10px">Anaesthesia Record ({{ $surgery->anesthesiaRecords->count() }})</h3>
        @unless($closed)
        <form method="POST" action="{{ route('ot.anesthesia.store', $surgery) }}" style="margin-bottom:12px">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label>Phase</label>
                    <select name="phase">
                        @foreach(['induction' => 'Induction', 'maintenance' => 'Maintenance', 'emergence' => 'Emergence', 'recovery' => 'Recovery'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Time</label><input type="datetime-local" name="recorded_at" value="{{ now()->format('Y-m-d\TH:i') }}"></div>
                <div class="field"><label>HR</label><input type="number" name="hr" min="0" max="300"></div>
                <div class="field"><label>BP sys/dia</label><div style="display:flex;gap:6px"><input type="number" name="sbp" placeholder="Sys" min="0" max="300"><input type="number" name="dbp" placeholder="Dia" min="0" max="200"></div></div>
                <div class="field"><label>SpO₂ %</label><input type="number" name="spo2" step="0.1" min="0" max="100"></div>
                <div class="field"><label>RR</label><input type="number" name="rr" min="0" max="80"></div>
                <div class="field"><label>Temp °C</label><input type="number" name="temperature" step="0.1" min="20" max="45"></div>
                <div class="field"><label>EtCO₂</label><input type="number" name="etco2" step="0.1" min="0" max="150"></div>
                <div class="field"><label>FiO₂ %</label><input type="number" name="fio2" step="0.1" min="0" max="100"></div>
                <div class="field"><label>Agent</label><input type="text" name="agent" placeholder="e.g. Sevoflurane"></div>
                <div class="field"><label>Dose</label><input type="text" name="dose" placeholder="e.g. 2% / 1 mg/kg"></div>
                <div class="field full"><label>Notes</label><input type="text" name="notes" placeholder="Events, interventions…"></div>
            </div>
            <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">+ Add Record</button></div>
        </form>
        @endunless
        <div class="table-wrap" style="max-height:340px;overflow-y:auto"><table>
            <thead><tr><th>Time</th><th>Phase</th><th>HR</th><th>BP</th><th>SpO₂</th><th>RR</th><th>EtCO₂</th><th>Agent</th><th></th></tr></thead>
            <tbody>
            @forelse($surgery->anesthesiaRecords as $r)
            <tr>
                <td>{{ $r->recorded_at?->format('d H:i') }}</td>
                <td>{{ ucfirst($r->phase) }}</td>
                <td>{{ $r->hr ?? '—' }}</td>
                <td>{{ $r->sbp && $r->dbp ? $r->sbp.'/'.$r->dbp : '—' }}</td>
                <td>{{ $r->spo2 ?? '—' }}</td>
                <td>{{ $r->rr ?? '—' }}</td>
                <td>{{ $r->etco2 ?? '—' }}</td>
                <td>{{ $r->agent ? $r->agent.($r->dose ? ' '.$r->dose : '') : '—' }}</td>
                <td>
                    @unless($closed)
                    <form method="POST" action="{{ route('ot.anesthesia.destroy', $r) }}" onsubmit="return confirm('Delete record?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">✕</button></form>
                    @endunless
                </td>
            </tr>
            @if($r->notes)<tr><td colspan="9" class="muted" style="font-size:11px">↳ {{ $r->notes }} <span class="muted">· {{ $r->recordedBy->name ?? '' }}</span></td></tr>@endif
            @empty
            <tr><td colspan="9" class="muted">No anaesthesia records yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Intra-Op Vitals ({{ $surgery->vitals->count() }})</h3>
        @unless($closed)
        <form method="POST" action="{{ route('ot.vitals.store', $surgery) }}" style="margin-bottom:12px">
            @csrf
            <div class="form-grid">
                <div class="field"><label>Time</label><input type="datetime-local" name="recorded_at" value="{{ now()->format('Y-m-d\TH:i') }}"></div>
                <div class="field"><label>HR</label><input type="number" name="hr" min="0" max="300"></div>
                <div class="field"><label>BP sys/dia</label><div style="display:flex;gap:6px"><input type="number" name="sbp" placeholder="Sys" min="0" max="300"><input type="number" name="dbp" placeholder="Dia" min="0" max="200"></div></div>
                <div class="field"><label>SpO₂ %</label><input type="number" name="spo2" step="0.1" min="0" max="100"></div>
                <div class="field"><label>RR</label><input type="number" name="rr" min="0" max="80"></div>
                <div class="field"><label>Temp °C</label><input type="number" name="temperature" step="0.1" min="20" max="45"></div>
                <div class="field"><label>EtCO₂</label><input type="number" name="etco2" step="0.1" min="0" max="150"></div>
                <div class="field"><label>Notes</label><input type="text" name="notes"></div>
            </div>
            <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">+ Record Vitals</button></div>
        </form>
        @endunless
        <div class="table-wrap" style="max-height:340px;overflow-y:auto"><table>
            <thead><tr><th>Time</th><th>HR</th><th>BP</th><th>SpO₂</th><th>RR</th><th>Temp</th><th>EtCO₂</th><th></th></tr></thead>
            <tbody>
            @forelse($surgery->vitals->sortByDesc('recorded_at') as $v)
            <tr>
                <td>{{ $v->recorded_at?->format('d H:i') }}</td>
                <td>{{ $v->hr ?? '—' }}</td>
                <td>{{ $v->sbp && $v->dbp ? $v->sbp.'/'.$v->dbp : '—' }}</td>
                <td>{{ $v->spo2 ?? '—' }}</td>
                <td>{{ $v->rr ?? '—' }}</td>
                <td>{{ $v->temperature ?? '—' }}</td>
                <td>{{ $v->etco2 ?? '—' }}</td>
                <td>
                    @unless($closed)
                    <form method="POST" action="{{ route('ot.vitals.destroy', $v) }}" onsubmit="return confirm('Delete record?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">✕</button></form>
                    @endunless
                </td>
            </tr>
            @if($v->notes)<tr><td colspan="8" class="muted" style="font-size:11px">↳ {{ $v->notes }} <span class="muted">· {{ $v->recordedBy->name ?? '' }}</span></td></tr>@endif
            @empty
            <tr><td colspan="8" class="muted">No vital signs recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
