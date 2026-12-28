@extends('layouts.app')
@section('title', 'Patient Dashboard')
@section('content')
@php
    $age = $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age : '—';
    $actions = [
        ['Doctor Payment', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#0f766e'],
        ['Doctor Payment Due', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#ef4444'],
        ['Investigation Payment', route('his.index', 'lab_orders').'?f_patient_id='.$patient->id, '#2563eb'],
        ['Investigation Payment Due', route('his.index', 'lab_orders').'?f_patient_id='.$patient->id, '#f97316'],
        ['Hospital Payment', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#7c3aed'],
        ['Hospital Payment Due', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#dc2626'],
        ['Accounts Profile', route('his.show', ['patients', $patient->id]), '#0891b2'],
        ['Invoice List', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#0d9488'],
        ['Bill List', route('his.index', 'invoice_items'), '#14b8a6'],
        ['Received Transaction List', route('his.index', 'invoice_payments'), '#22c55e'],
        ['Appointment List', route('his.index', 'appointments').'?f_patient_id='.$patient->id, '#eab308'],
        ['SMS History', route('his.index', 'sms_logs'), '#a855f7'],
        ['Admission Detail', route('his.index', 'admissions').'?f_patient_id='.$patient->id, '#f43f5e'],
        ['Admission Form', route('his.create', 'admissions'), '#fb7185'],
        ['OT Agreement', route('his.index', 'ot_surgeries').'?f_patient_id='.$patient->id, '#6366f1'],
        ['Hospital Total Bill', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#8b5cf6'],
        ['Total Bill (Patient Copy)', route('his.index', 'invoices').'?f_patient_id='.$patient->id, '#06b6d4'],
        ['Discharge Certificate', route('his.index', 'discharge_summaries').'?f_patient_id='.$patient->id, '#10b981'],
        ['Medical Certificate', route('his.create', 'medical_certificates'), '#84cc16'],
    ];
@endphp

<div class="card">
    <div class="actions" style="justify-content:space-between">
        <h3>{{ $patient->full_name }} <span class="badge blue">{{ $patient->patient_no }}</span></h3>
        <div>
            <a class="btn btn-outline btn-sm" href="{{ route('patient.health-card', $patient->id) }}">Health Card</a>
            <a class="btn btn-outline btn-sm" href="{{ route('his.edit', ['patients', $patient->id]) }}">Edit Patient</a>
            <a class="btn btn-outline btn-sm" href="{{ route('his.index', 'patients') }}">&larr; Patients</a>
        </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;font-size:14px">
        <div><span class="muted">UHID:</span> <strong>{{ $patient->patient_no }}</strong></div>
        <div><span class="muted">Gender:</span> {{ ucfirst($patient->gender) }}</div>
        <div><span class="muted">Age:</span> {{ $age }} yrs</div>
        <div><span class="muted">DOB:</span> {{ $patient->dob }}</div>
        <div><span class="muted">Blood Group:</span> {{ $patient->blood_group ?? '—' }}</div>
        <div><span class="muted">Religion:</span> {{ $patient->religion ?? '—' }}</div>
        <div><span class="muted">Profession:</span> {{ $patient->profession ?? '—' }}</div>
        <div><span class="muted">Contact:</span> {{ $patient->contact_name ?? $patient->emergency_contact ?? '—' }} {{ $patient->contact_number ? '('.$patient->contact_number.')' : '' }}</div>
        <div><span class="muted">Phone:</span> {{ $patient->phone ?? '—' }}</div>
        <div><span class="muted">Address:</span> {{ $patient->address ?? '—' }}</div>
        <div><span class="muted">Registered:</span> {{ $patient->created_at?->format('d M Y') }}</div>
        <div><span class="muted">Family #:</span> {{ $patient->family_no ?? '—' }}</div>
        <div><span class="muted">House #:</span> {{ $patient->house_no ?? '—' }}</div>
        <div><span class="muted">Status:</span> <span class="badge {{ $patient->status === 'active' ? 'green' : 'red' }}">{{ ucfirst($patient->status) }}</span></div>
        <div><span class="muted">Total Due:</span> <strong style="color:#ef4444">{{ number_format($due, 0) }}</strong></div>
        <div><span class="muted">Total Received:</span> <strong style="color:#22c55e">{{ number_format($received, 0) }}</strong></div>
    </div>
    <div style="display:flex;gap:20px;margin-top:14px;flex-wrap:wrap">
        <span class="badge blue">Visits: {{ $stats['visits'] }}</span>
        <span class="badge blue">Appointments: {{ $stats['appointments'] }}</span>
        <span class="badge green">Prescriptions: {{ $stats['prescriptions'] }}</span>
        <span class="badge amber">Invoices: {{ $stats['invoices'] }}</span>
        <span class="badge amber">Admissions: {{ $stats['admissions'] }}</span>
        <span class="badge blue">Lab Orders: {{ $stats['lab_orders'] }}</span>
        <span class="badge green">Lab Results: {{ $stats['lab_results'] }}</span>
    </div>
</div>

<div class="card">
    <h3 style="margin-bottom:14px">Actions</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px">
        @foreach($actions as [$label, $url, $color])
            <a href="{{ $url }}" class="btn" style="background:{{ $color }};color:#fff;text-align:center">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px">
    <div class="card">
        <h3 style="margin-bottom:10px">Recent Visits</h3>
        <table><tbody>
        @forelse($recentVisits as $v)
            <tr><td>{{ $v->visit_date }}</td><td class="muted">{{ \Illuminate\Support\Str::limit($v->diagnosis ?? $v->symptoms, 40) }}</td><td>{{ number_format($v->fee,0) }}</td></tr>
        @empty
            <tr><td class="muted">No visits yet</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="card">
        <h3 style="margin-bottom:10px">Recent Lab Orders</h3>
        <table><tbody>
        @forelse($recentLab as $o)
            <tr><td><a href="{{ route('his.show', ['lab_orders', $o->id]) }}">{{ $o->order_no }}</a></td><td>{{ $o->order_date }}</td><td><span class="badge blue">{{ $o->status }}</span></td></tr>
            @foreach($o->items->take(4) as $it)
                @php $lr = $o->results->firstWhere('lab_test_id', $it->lab_test_id); @endphp
                <tr><td colspan="3" style="font-size:12px;padding-top:0">
                    {{ $it->labTest->name ?? 'Test' }}:
                    @if($lr && $lr->result_value)
                        <strong>{{ $lr->result_value }}</strong>{{ $lr->unit ? ' '.$lr->unit : '' }}
                        <span class="badge {{ str_contains(strtolower($lr->remarks ?? ''),'flag:high') ? 'red' : (str_contains(strtolower($lr->remarks ?? ''),'flag:low') ? 'blue' : 'green') }}" style="font-size:10px">{{ str_contains(strtolower($lr->remarks ?? ''),'flag:high') ? 'HIGH' : (str_contains(strtolower($lr->remarks ?? ''),'flag:low') ? 'LOW' : 'OK') }}</span>
                    @else
                        <span class="muted">pending</span>
                    @endif
                </td></tr>
            @endforeach
            <tr><td colspan="3"><a class="btn btn-outline btn-sm" href="{{ route('lab.report', $o->id) }}" target="_blank">Print Report</a></td></tr>
        @empty
            <tr><td class="muted">No lab orders</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="card">
        <h3 style="margin-bottom:10px">Invoices</h3>
        <table><tbody>
        @forelse($invoices as $inv)
            <tr>
                <td><a href="{{ route('his.show', ['invoices', $inv->id]) }}">{{ $inv->invoice_no }}</a></td>
                <td>{{ $inv->date }}</td>
                <td>{{ number_format($inv->total,0) }}</td>
                <td><span class="badge {{ $inv->status === 'paid' ? 'green' : ($inv->status === 'unpaid' ? 'red' : 'amber') }}">{{ $inv->status }}</span></td>
            </tr>
        @empty
            <tr><td class="muted">No invoices</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="card">
        <h3 style="margin-bottom:10px">Family Members</h3>
        <table><tbody>
        @forelse($family as $f)
            <tr><td>{{ $f->name }}</td><td class="muted">{{ $f->relation }}</td><td>{{ $f->age }}</td><td>{{ $f->sex }}</td></tr>
        @empty
            <tr><td class="muted">No family members recorded</td></tr>
        @endforelse
        </tbody></table>
        <a class="btn btn-outline btn-sm" style="margin-top:10px" href="{{ route('his.index', 'family_members') }}?f_patient_id={{ $patient->id }}">Manage Family →</a>
    </div>
</div>
@endsection
