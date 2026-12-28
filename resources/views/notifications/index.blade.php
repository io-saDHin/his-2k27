@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#475569,#334155);border:none">
 <div>
  <h2 style="margin:0;color:#fff">🔔 Notifications</h2>
  <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ $unread }} unread</div>
 </div>
 @if($unread)<form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="btn" style="background:#fff;color:#334155">Mark all read</button></form>@endif
</div>
<div class="card">
 <div class="table-wrap"><table>
  <thead><tr><th></th><th>Notification</th><th>For</th><th>Type</th><th>Received</th><th></th></tr></thead>
  <tbody>
  @forelse($notifications as $n)
   <tr style="{{ $n->read_at ? 'opacity:.6' : '' }}">
    <td style="width:14px">@if(!$n->read_at)<span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#f59e0b"></span>@endif</td>
    <td><b>{{ $n->title }}</b>@if($n->body)<br><small class="muted">{{ $n->body }}</small>@endif</td>
    <td class="muted">{{ $n->user->name ?? 'All staff' }}</td>
    <td><span class="badge">{{ $n->type }}</span></td>
    <td class="muted">{{ $n->created_at->diffForHumans() }}</td>
    <td>@if(!$n->read_at)<a class="btn btn-outline btn-sm" href="{{ route('notifications.read', $n) }}">Open</a>@endif</td>
   </tr>
  @empty<tr><td colspan="6" class="muted">No notifications.</td></tr>@endforelse
  </tbody>
 </table></div>
 {{ $notifications->links() }}
</div>
@endsection
