@extends('site.layout')
@section('title', $page->title . ' — ' . $hospital)
@section('body')
<div class="content">
 <h1>{{ $page->title }}</h1>
 <div>{!! nl2br(e($page->content)) !!}</div>
</div>
@endsection
