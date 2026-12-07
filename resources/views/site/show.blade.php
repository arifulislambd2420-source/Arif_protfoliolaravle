@extends('layouts.site')
@section('title', $item->meta_title ?: $item->title)
@section('description', $item->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($item->excerpt ?: $item->body)), 160))
@section('head')
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $item->meta_title ?: $item->title }}">
<meta property="og:description" content="{{ $item->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($item->excerpt ?: $item->body)), 160) }}">
@if($item->image)<meta property="og:image" content="{{ url($item->image) }}">@elseif(setting('seo_og_image'))<meta property="og:image" content="{{ url(setting('seo_og_image')) }}">@endif
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ url()->current() }}">
@unless($item->isLive())<meta name="robots" content="noindex">@endunless
@endsection
@section('content')
@unless($item->isLive())
  <div style="background:#fef3c7;color:#92400e;padding:10px 16px;text-align:center;font:600 14px system-ui">Preview — this is {{ $item->statusKey() === 'scheduled' ? 'scheduled for '.$item->publish_at->format('d M Y, H:i') : 'a draft' }}. Visitors can't see it yet.</div>
@endunless
<article class="wrap sec" style="max-width:860px;padding-bottom:80px">
  <a href="{{ $type === 'courses' ? '/courses' : '/blog' }}" class="eyebrow">← {{ $type === 'courses' ? 'Courses' : 'Blog' }}</a>
  <h1 class="h2">{{ $item->title }}</h1>
  @if($item->excerpt)<p class="lead">{{ $item->excerpt }}</p>@endif
  @if($item->image)<img src="{{ $item->image }}" alt="{{ $item->title }}" style="width:100%;border-radius:20px;margin-top:24px">@endif
  @if($type === 'courses' && $item->youtube_url && preg_match('~(?:youtu\.be/|v=|embed/)([\w-]{11})~', $item->youtube_url, $m))
    <button class="yt card" style="margin-top:24px" type="button" data-yt="{{ $m[1] }}" data-title="{{ $item->title }}"><img src="https://i.ytimg.com/vi/{{ $m[1] }}/hqdefault.jpg" alt="" loading="lazy"><span class="play">▶</span></button>
  @endif
  <div class="prose">{!! \App\Support\Cms::shortcodes((string) $item->body) !!}</div>
  @if($type === 'courses' && $item->buy_url)
    <p style="margin-top:28px"><a class="btn btn-p" href="{{ $item->buy_url }}" data-track="InitiateCheckout" data-track-name="{{ $item->title }}">Enroll now @if($item->sale_price ?: $item->price) — {{ $item->sale_price ?: $item->price }}@endif</a></p>
  @endif
</article>
@endsection
