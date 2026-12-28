@extends('site.layout')
@section('title', $post->title . ' — ' . $hospital)
@section('body')
<div class="content">
 <span class="tag">{{ ucfirst($post->type) }}</span>
 <h1>{{ $post->title }}</h1>
 <p class="meta" style="margin-bottom:20px">{{ $post->published_at?->format('d F Y') }}</p>
 @if($post->image)<img src="{{ $post->image }}" alt="" style="margin-bottom:20px">@endif
 <div>{!! nl2br(e($post->content)) !!}</div>
</div>
@endsection
