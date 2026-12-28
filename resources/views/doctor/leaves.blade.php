@extends('doctor.layout')
@section('title','My Requests')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">Leave &amp; Schedule Requests</h1><div class="sp"></div>
 <a class="btn sm" href="{{ route('doctor.leave.form') }}">New Request</a></div>
<div class="card">
 <div class="grid" style="margin-bottom:12px">
  <div class="stat"><div class="n">{{ $leaveBalance['remaining'] }}</div><div class="l">Leave days remaining (of {{ $leaveBalance['entitled'] }})</div></div>
  <div class="stat"><div class="n">{{ $leaveBalance['used'] }}</div><div class="l">Days used this year</div></div>
 </div>
 <table>
  <tr><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Decision</th><th>Submitted</th></tr>
  @forelse($requests as $r)
  <tr>
   <td>{{ $r->type==='leave'?'Leave':'Schedule change' }}</td>
   <td>{{ $r->from_date->format('d M y') }} → {{ $r->to_date->format('d M y') }}</td>
   <td class="muted">{{ \Illuminate\Support\Str::limit($r->reason,40) }}</td>
   <td><span class="badge {{ $r->status==='approved'?'b-ok':($r->status==='rejected'?'b-bad':'b-warn') }}">{{ ucfirst($r->status) }}</span></td>
   <td class="muted">{{ $r->status!=='pending' ? $r->updated_at->format('d M y') : '—' }}</td>
   <td class="muted">{{ $r->created_at->format('d M y') }}</td>
  </tr>
  @empty<tr><td colspan="6" class="muted">No requests yet.</td></tr>@endforelse
 </table>
 {{ $requests->links() }}
</div>
@endsection
