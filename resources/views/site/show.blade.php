@extends('layouts.site')
@section('title', $item->meta_title ?: $item->title)
@section('description', $item->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($item->excerpt ?: $item->body)), 160))
@section('head')
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $item->meta_title ?: $item->title }}">
<meta property="og:description" content="{{ $item->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($item->excerpt ?: $item->body)), 160) }}">
@if($item->image)<meta property="og:image" content="{{ url($item->image) }}">@else<meta property="og:image" content="{{ url(setting('seo_og_image') ?: '/images/og-default.jpg') }}">@endif
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ $item->canonical_url ?: url()->current() }}">
@if(! $item->isLive() || $item->noindex)<meta name="robots" content="noindex, nofollow">@elseif(setting('seo_max_preview') && ! setting('seo_noindex'))<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">@endif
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
  @if($type === 'courses' && ! empty($item->curriculum))
    @php
        $unlocked = auth()->check() || ! $item->access_code || session('course_unlocked.'.$item->id) || ($type === 'courses' && auth('customer')->check() && auth('customer')->user()->ownsCourse($item));
        $nLessons = collect($item->curriculum)->sum(fn ($m) => count($m['lessons'] ?? []));
        $icons = ['video' => '▶', 'document' => '📄', 'text' => '📝', 'link' => '🔗'];
    @endphp
    <section id="content" class="course-content">
      <h2 class="h2" style="font-size:26px;margin:36px 0 6px">Course content</h2>
      <p class="muted" style="margin:0 0 14px">{{ count($item->curriculum) }} module{{ count($item->curriculum) === 1 ? '' : 's' }} · {{ $nLessons }} lesson{{ $nLessons === 1 ? '' : 's' }}</p>
      @if(! $unlocked)
        <form method="post" action="/courses/{{ $item->slug }}/unlock" class="unlock">
          @csrf
          <b>🔒 Enter your access code to open all lessons</b>
          <span><input name="code" required autocomplete="off" placeholder="Access code"><button class="btn btn-p" type="submit">Unlock</button></span>
          @if(session('unlock_err'))<small class="cms-err">{{ session('unlock_err') }}</small>@endif
          @if($item->enrollUrl())<small>Don't have a code? <a href="{{ $item->enrollUrl() }}" @if(! str_starts_with((string) $item->enrollUrl(), '/f/order')) data-track="InitiateCheckout" data-track-name="{{ $item->title }}"@endif>Enroll now</a> and you will get it.</small>@endif
        </form>
      @endif
      @foreach($item->curriculum as $mi => $m)
        <details class="cmod" @if($loop->first) open @endif>
          <summary><b>{{ $m['title'] }}</b><span class="muted">{{ count($m['lessons'] ?? []) }} lesson{{ count($m['lessons'] ?? []) === 1 ? '' : 's' }}</span></summary>
          @if(! empty($m['description']))<p class="muted" style="margin:0 0 8px">{{ $m['description'] }}</p>@endif
          <ul>
            @foreach($m['lessons'] ?? [] as $l)
              @php($open = $unlocked || ! empty($l['free']))
              <li class="les {{ $open ? '' : 'locked' }}">
                @if(! $open)
                  <span class="lt"><i>🔒</i> {{ $l['title'] }}</span><span class="muted">{{ $l['duration'] ?? '' }}</span>
                @elseif($l['type'] === 'video' && ! empty($l['url']))
                  <a class="lt" data-yt-link href="{{ $l['url'] }}" aria-label="Play {{ $l['title'] }}"><i>▶</i> {{ $l['title'] }}</a><span class="muted">{{ $l['duration'] ?? '' }}@if(! empty($l['free'])) · free preview @endif</span>
                @elseif($l['type'] === 'text')
                  <details class="lt-text"><summary class="lt"><i>📝</i> {{ $l['title'] }}</summary><div class="prose" style="padding:10px 0">{!! nl2br(e($l['body'] ?? '')) !!}</div></details><span class="muted">{{ $l['duration'] ?? '' }}@if(! empty($l['free'])) · free preview @endif</span>
                @else
                  <a class="lt" href="{{ $l['url'] ?? '#' }}" target="_blank" rel="noopener" @if($l['type'] === 'document') download @endif><i>{{ $icons[$l['type']] ?? '🔗' }}</i> {{ $l['title'] }}</a><span class="muted">{{ $l['type'] === 'document' ? 'Download' : 'Open' }}@if(! empty($l['free'])) · free preview @endif</span>
                @endif
              </li>
            @endforeach
          </ul>
        </details>
      @endforeach
    </section>
  @endif
  @if($type === 'courses' && $item->enrollUrl())
    <p style="margin-top:28px"><a class="btn btn-p" href="{{ $item->enrollUrl() }}" @if(! str_starts_with((string) $item->enrollUrl(), '/f/order')) data-track="InitiateCheckout" data-track-name="{{ $item->title }}"@endif>Enroll now @if($item->sale_price ?: $item->price) — {{ $item->sale_price ?: $item->price }}@endif</a></p>
  @endif
<script>window.addEventListener('load',function(){if(!window.evt)return;@if($type === 'courses')evt('view_course',{content_name:@json($item->title),content_type:'course',content_category:'course'@if((float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($item->sale_price ?: $item->price))) > 0),value:{{ (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($item->sale_price ?: $item->price))) }},currency:'BDT'@endif});@else evt('view_post',{content_name:@json($item->title),content_type:'article'});@endif});</script>
</article>
@endsection
