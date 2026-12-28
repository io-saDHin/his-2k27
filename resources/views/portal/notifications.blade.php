@extends('portal.layout')
@section('title','Notifications')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">Notification Center</h1><span class="sp"></span>
<form method="POST" action="{{ route('portal.notifications.readall') }}">@csrf<button class="btn sm sec">Mark all read</button></form></div>
<div class="card">
 @forelse($notifications as $n)
 <div style="border-bottom:1px solid var(--line);padding:10px 0;{{ $n->read_at?'opacity:.65':'' }}">
  <div class="row"><span class="badge b-info">{{ str_replace('_',' ',$n->type) }}</span>
  @if(!$n->read_at)<span style="width:8px;height:8px;border-radius:99px;background:#f59e0b;display:inline-block"></span>@endif
  <a href="{{ route('portal.notifications.read', $n) }}"><b>{{ $n->title }}</b></a>
  <span class="sp"></span><span class="muted">{{ $n->created_at->diffForHumans() }}</span></div>
  @if($n->body)<p style="margin:4px 0 0">{{ $n->body }}</p>@endif
 </div>
 @empty<p class="muted">No notifications.</p>@endforelse
 {{ $notifications->links() }}
</div>
@endsection
