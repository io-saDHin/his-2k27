@extends('site.layout')
@section('title', $hospital . ' — Official Website')
@section('body')
<section class="hero">
 <h1>{{ $hospital }}</h1>
 <p>Compassionate, technology-driven healthcare — OPD, IPD, laboratory, pharmacy, emergency and more under one roof.</p>
 <a class="cta" href="{{ route('status.index') }}">Track Your Service Status</a>
</section>

<div class="wrap">
 @if($pages->count())
 <h2 class="sec">About &amp; Services</h2>
 <p class="sub">Explore what we offer</p>
 <div class="grid" style="margin-bottom:44px">
  @foreach($pages as $p)
  <a class="card" href="{{ url('/site/page/'.$p->slug) }}" style="text-decoration:none">
   <span class="tag">Page</span>
   <h3>{{ $p->title }}</h3>
   <p>{{ \Illuminate\Support\Str::limit(strip_tags($p->content), 110) ?: 'Learn more about our services.' }}</p>
  </a>
  @endforeach
 </div>
 @endif

 <h2 class="sec">News &amp; Updates</h2>
 <p class="sub">Latest announcements from {{ $hospital }}</p>
 <div class="grid">
  @forelse($posts as $post)
  <a class="card" href="{{ url('/site/post/'.$post->slug) }}" style="text-decoration:none">
   <span class="tag">{{ ucfirst($post->type) }}</span>
   <h3>{{ $post->title }}</h3>
   <p>{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 110) }}</p>
   <span class="meta">{{ $post->published_at?->format('d M Y') }}</span>
  </a>
  @empty
  <p style="color:#64748b">No posts published yet.</p>
  @endforelse
 </div>
</div>
@endsection
