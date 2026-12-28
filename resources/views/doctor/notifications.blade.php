@extends('doctor.layout')
@section('title','Notifications')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">Notifications</h1><div class="sp"></div>
 @if($notifications->total())<form method="POST" action="{{ route('doctor.notifications.readall') }}">@csrf<button class="btn sm sec">Mark all read</button></form>@endif</div>
<div class="card">
 @forelse($notifications as $n)
  <div class="row" style="padding:10px 0;border-bottom:1px solid var(--line)">
   <span style="width:10px;height:10px;border-radius:99px;background:{{ $n->read_at?'#cbd5e1':'var(--warn)' }};flex:none"></span>
   <div style="flex:1">
    <div style="font-weight:{{ $n->read_at?'400':'700' }}">{{ $n->title }}</div>
    @if($n->body)<div class="muted" style="font-size:13px">{{ $n->body }}</div>@endif
    <div class="muted" style="font-size:11.5px">{{ $n->created_at->diffForHumans() }}</div>
   </div>
   @if(!$n->read_at && $n->link)<a class="btn sm sec" href="{{ route('doctor.notifications.read',$n) }}">Open</a>@endif
  </div>
 @empty<p class="muted">No notifications yet.</p>@endforelse
 {{ $notifications->links() }}
</div>
@endsection
