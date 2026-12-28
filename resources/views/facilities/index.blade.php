@extends('layouts.app')
@section('title', 'Facilities — Maintenance & Sanitation')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <h2 style="margin:0">Facilities — Maintenance &amp; Sanitation</h2>
        <div class="muted">Biomedical calibration, preventive maintenance, housekeeping — {{ \Carbon\Carbon::parse($today)->format('l, d M Y') }}</div>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn btn-outline" href="{{ route('his.index', 'assets') }}">Assets</a>
        <a class="btn btn-outline" href="{{ route('his.index', 'office_tickets') }}">All Tickets</a>
    </div>
</div>

<div class="stats" style="margin-top:14px">
    <div class="stat"><div class="num">{{ $stats['assets'] }}</div><div class="lbl">Assets</div></div>
    <div class="stat"><div class="num" style="color:#f59e0b">{{ $stats['in_maintenance'] }}</div><div class="lbl">In Maintenance</div></div>
    <div class="stat"><div class="num" style="color:#dc2626">{{ $stats['overdue'] }}</div><div class="lbl">Overdue Schedules</div></div>
    <div class="stat"><div class="num" style="color:#f59e0b">{{ $stats['schedules_due'] }}</div><div class="lbl">Due ≤14 Days</div></div>
    <div class="stat"><div class="num">{{ $stats['sanitation_done'] }}/{{ $stats['sanitation_today'] }}</div><div class="lbl">Sanitation Today</div></div>
    <div class="stat"><div class="num" style="color:#8b5cf6">{{ $stats['open_tickets'] }}</div><div class="lbl">Open Work Orders</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:16px;margin-top:16px">
    {{-- Maintenance schedules --}}
    <div class="card">
        <h3 style="margin-bottom:10px">Maintenance &amp; Calibration ({{ $schedules->count() }} active)</h3>
        <div class="table-wrap" style="max-height:300px;overflow-y:auto"><table>
            <thead><tr><th>Task</th><th>Asset</th><th>Type</th><th>Next Due</th><th></th></tr></thead>
            <tbody>
            @forelse($schedules as $s)
            <tr>
                <td><b>{{ $s->title }}</b><br><span class="muted" style="font-size:10px">{{ $s->assigned_to ?: '' }}</span></td>
                <td>{{ $s->asset->name ?? '—' }}<br><span class="muted" style="font-size:10px">{{ $s->asset->asset_no ?? '' }} {{ $s->asset->location ?? '' }}</span></td>
                <td><span class="badge {{ $s->type === 'calibration' ? 'blue' : 'amber' }}">{{ ucfirst($s->type) }}</span></td>
                <td class="{{ $s->next_due?->isPast() ? '' : '' }}" style="{{ $s->next_due?->isPast() ? 'color:#dc2626;font-weight:700' : '' }}">{{ $s->next_due?->format('d M Y') ?? '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('facilities.schedules.complete', $s) }}" style="display:inline">@csrf<button class="btn btn-outline btn-sm" type="submit">Done</button></form>
                    <form method="POST" action="{{ route('facilities.schedules.destroy', $s) }}" style="display:inline" onsubmit="return confirm('Remove schedule?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">✕</button></form>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted">No active maintenance schedules.</td></tr>
            @endforelse
            </tbody>
        </table></div>

        <h4 style="margin:14px 0 8px">New Schedule</h4>
        <form method="POST" action="{{ route('facilities.schedules.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label>Asset <span class="req">*</span></label>
                    <select name="asset_id" required>
                        <option value="">— select —</option>
                        @foreach($assets as $a)
                        <option value="{{ $a->id }}">{{ $a->asset_no }} — {{ $a->name }} ({{ $a->location ?: 'no loc' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Type</label>
                    <select name="type">
                        @foreach(['preventive' => 'Preventive Maintenance', 'calibration' => 'Calibration', 'inspection' => 'Inspection'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field full"><label>Task title <span class="req">*</span></label><input type="text" name="title" placeholder="e.g. Annual calibration, filter replacement" required></div>
                <div class="field"><label>Frequency (days, blank = one-off)</label><input type="number" name="frequency_days" min="1"></div>
                <div class="field"><label>Next due</label><input type="date" name="next_due"></div>
                <div class="field"><label>Assigned to</label><input type="text" name="assigned_to" placeholder="Technician / team"></div>
                <div class="field full"><label>Notes</label><input type="text" name="notes"></div>
            </div>
            <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">+ Schedule</button></div>
        </form>
    </div>

    {{-- Sanitation today --}}
    <div class="card">
        <h3 style="margin-bottom:10px">Sanitation Today ({{ $sanitation->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Area</th><th>Task</th><th>Shift</th><th>Assigned</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($sanitation as $l)
            <tr>
                <td><b>{{ $l->area }}</b></td>
                <td>{{ ucfirst(str_replace('_', ' ', $l->task_type)) }}</td>
                <td>{{ $l->shift ? ucfirst($l->shift) : '—' }}</td>
                <td>{{ $l->assigned_to ?: '—' }}</td>
                <td><span class="badge {{ $l->status === 'done' ? 'green' : ($l->status === 'in_progress' ? 'amber' : 'blue') }}">{{ strtoupper(str_replace('_', ' ', $l->status)) }}</span></td>
                <td>
                    <form method="POST" action="{{ route('facilities.sanitation.update', $l) }}" style="display:flex;gap:4px">
                        @csrf
                        <select name="status" style="max-width:110px;min-height:30px;padding:4px 6px">
                            @foreach(['scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'done' => 'Done', 'missed' => 'Missed'] as $k => $v)
                            <option value="{{ $k }}" @selected($l->status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline btn-sm" type="submit">Set</button>
                    </form>
                    <form method="POST" action="{{ route('facilities.sanitation.destroy', $l) }}" style="display:inline;margin-top:4px" onsubmit="return confirm('Delete log?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">✕</button></form>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted">No sanitation tasks scheduled today.</td></tr>
            @endforelse
            </tbody>
        </table></div>

        <h4 style="margin:14px 0 8px">Schedule Sanitation</h4>
        <form method="POST" action="{{ route('facilities.sanitation.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field"><label>Area <span class="req">*</span></label><input type="text" name="area" placeholder="e.g. OT-1, Ward 3, Kitchen" required></div>
                <div class="field">
                    <label>Task</label>
                    <select name="task_type">
                        @foreach(['cleaning' => 'Cleaning', 'disinfection' => 'Disinfection', 'waste' => 'Waste Disposal', 'pest_control' => 'Pest Control', 'other' => 'Other'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Date <span class="req">*</span></label><input type="date" name="scheduled_date" value="{{ today()->toDateString() }}" required></div>
                <div class="field">
                    <label>Shift</label>
                    <select name="shift">
                        <option value="">—</option>
                        @foreach(['morning' => 'Morning', 'evening' => 'Evening', 'night' => 'Night'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Assigned to</label><input type="text" name="assigned_to" placeholder="Housekeeping staff"></div>
                <div class="field"><label>Notes</label><input type="text" name="notes"></div>
            </div>
            <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">+ Add Task</button></div>
        </form>
    </div>

    {{-- Work orders --}}
    <div class="card">
        <h3 style="margin-bottom:10px">Open Work Orders ({{ $openTickets->count() }})</h3>
        <div class="table-wrap"><table>
            <thead><tr><th>Ticket</th><th>Title</th><th>Dept</th><th>Priority</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($openTickets as $t)
            <tr>
                <td><b>{{ $t->ticket_no }}</b></td>
                <td>{{ $t->title }}<br><span class="muted" style="font-size:10px">→ {{ $t->assigned_to ?: 'unassigned' }}</span></td>
                <td>{{ $t->department }}</td>
                <td><span class="badge {{ $t->priority === 'urgent' ? 'red' : ($t->priority === 'high' ? 'amber' : 'blue') }}">{{ strtoupper($t->priority) }}</span></td>
                <td>{{ ucfirst(str_replace('_', ' ', $t->status)) }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted">No open work orders.</td></tr>
            @endforelse
            </tbody>
        </table></div>

        <h4 style="margin:14px 0 8px">New Work Order</h4>
        <form method="POST" action="{{ route('facilities.tickets.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field full"><label>Title <span class="req">*</span></label><input type="text" name="title" placeholder="e.g. OT-2 light fixture flickering" required></div>
                <div class="field">
                    <label>Department</label>
                    <select name="department">
                        @foreach(['Maintenance' => 'Maintenance', 'Housekeeping' => 'Housekeeping', 'Biomedical' => 'Biomedical'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Priority</label>
                    <select name="priority">
                        @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Assigned to</label><input type="text" name="assigned_to"></div>
                <div class="field full"><label>Description</label><input type="text" name="description"></div>
            </div>
            <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">+ Create Ticket</button></div>
        </form>
    </div>

    {{-- Asset status summary --}}
    <div class="card">
        <h3 style="margin-bottom:10px">Asset Status</h3>
        <div class="table-wrap" style="max-height:300px;overflow-y:auto"><table>
            <thead><tr><th>Asset</th><th>Category</th><th>Location</th><th>Status</th><th>Schedules</th></tr></thead>
            <tbody>
            @forelse($assets as $a)
            <tr>
                <td><b>{{ $a->asset_no }}</b> {{ $a->name }}</td>
                <td>{{ $a->category ?: '—' }}</td>
                <td>{{ $a->location ?: '—' }}</td>
                <td><span class="badge {{ $a->status === 'available' ? 'green' : ($a->status === 'maintenance' ? 'amber' : 'red') }}">{{ strtoupper($a->status) }}</span></td>
                <td>{{ $a->maintenance_schedules_count }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted">No assets registered.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="muted" style="font-size:11px;margin-top:8px">Register or edit assets via <a href="{{ route('his.index', 'assets') }}">Fixed Assets</a>. Completing a recurring schedule rolls <code>next_due</code> forward by its frequency.</p>
    </div>
</div>
@endsection
