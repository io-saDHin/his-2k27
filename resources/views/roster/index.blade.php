@extends('layouts.app')
@section('title', 'Doctor Roster')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#1d4ed8,#1e40af);border:none">
 <div>
  <h2 style="margin:0;color:#fff">🗓️ Doctor Roster</h2>
  <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">Week of {{ $weekStart->format('d M Y') }} — {{ $weekStart->copy()->addDays(6)->format('d M Y') }}</div>
 </div>
 <div style="display:flex;gap:8px;flex-wrap:wrap">
  <a class="btn" style="background:#fff;color:#1e40af" href="{{ route('roster.index', ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}">← Prev</a>
  <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('roster.index') }}">This week</a>
  <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('roster.index', ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}">Next →</a>
  <a class="btn" style="background:#0f766e;color:#fff" href="{{ route('his.index', 'doctor_schedules') }}">Edit Roster</a>
 </div>
</div>

<div class="card">
 <div class="table-wrap"><table>
  <thead><tr>
   <th>Doctor</th>
   @foreach($days as $d)
   <th style="text-align:center;{{ $d->isToday() ? 'color:var(--accent,#2563eb);' : '' }}">{{ $d->format('D') }}<br><small>{{ $d->format('d/m') }}</small></th>
   @endforeach
  </tr></thead>
  <tbody>
  @foreach($doctors as $doc)
  @php $entries = ($schedules[$doc->id] ?? collect())->groupBy('day_of_week'); @endphp
  <tr>
   <td><b>{{ $doc->name }}</b><br><small class="muted">{{ $doc->specialization }}</small></td>
   @foreach($days as $i => $d)
   <td style="vertical-align:top;min-width:130px">
    @foreach(($entries[$i] ?? []) as $s)
     @php $conflicted = isset($conflictMap[$s->id]); @endphp
     <div @if($conflicted) title="{{ implode("\n", array_unique($conflictMap[$s->id])) }}" @endif
      style="border-left:3px solid {{ $conflicted ? '#dc2626' : '#2563eb' }};padding:4px 8px;margin-bottom:6px;background:{{ $conflicted ? '#fef2f2' : '#f8fafc' }};border-radius:0 6px 6px 0">
      <b style="font-size:12.5px">{{ $s->shift->name ?? ($s->start_time ? "{$s->start_time}–{$s->end_time}" : 'On duty') }}</b>
      @if($conflicted)<span style="color:#dc2626;font-size:11px;font-weight:700"> ⚠ CONFLICT</span>@endif
      @if($s->room)<div class="muted">Room {{ $s->room }}</div>@endif
      @if($s->department)<div class="muted">{{ $s->department->name }}</div>@endif
     </div>
    @endforeach
   </td>
   @endforeach
  </tr>
  @endforeach
  </tbody>
 </table></div>
 <p class="muted" style="margin-top:10px">Manage entries under <b>Hospital → Doctor Roster</b> (sidebar).</p>
</div>
@endsection
