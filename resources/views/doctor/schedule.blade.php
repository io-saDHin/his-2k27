@extends('doctor.layout')
@section('title','Monthly Schedule')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">My Schedule</h1><div class="sp"></div>
 <form method="GET" class="row">@if(request('month'))<input type="hidden" name="month" value="{{ request('month') }}">@endif
  <input type="month" name="month" value="{{ $month->format('Y-m') }}" style="width:auto;margin:0">
  <button class="btn sm">Go</button></form>
</div>
<div class="card" style="padding:8px;overflow-x:auto">
 <table class="cal" style="min-width:640px">
  <tr><th style="width:14.2%">Day</th>@for($i=0;$i<7;$i++)<th>{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$i] }}</th>@endfor</tr>
  @php
   $cells = array_merge(array_fill(0, $month->copy()->startOfMonth()->dayOfWeek, null), range(1, $month->daysInMonth));
   $rows = array_chunk($cells, 7);
  @endphp
  @foreach($rows as $row)
  <tr>@foreach($row as $d)
   @if($d===null)<td></td>@else
   @php $date=$month->copy()->day($d); $dow=$date->dayOfWeek; $ents=$schedules->get($dow,collect()); @endphp
   <td class="{{ $date->isToday()?'today':'' }}" style="border:1px solid var(--line)">
    <div class="dnum">{{ $date->format('j M') }}</div>
    @foreach($ents as $s)<div class="ent">{{ $s->shift?->name ?? 'Shift' }} {{ $s->start_time }}–{{ $s->end_time }}@if($s->room) · {{ $s->room }}@endif @if($s->substitute) <i>→{{ $s->substitute->name }}</i>@endif</div>@endforeach
   </td>@endif
  @endforeach</tr>
  @endforeach
 </table>
</div>
@endsection
