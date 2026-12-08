@extends('layouts.site')
@php
    $meta = \App\Services\Catalog::TYPES[$type];
    $desc = $item->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($item->excerpt ?: $item->body)), 160);
    $cta = $item->ctaUrl();
    $ctaText = $item->link_label ?: ['services' => 'Get this service', 'products' => 'Buy now', 'projects' => 'Visit the project', 'cases' => 'See the result'][$type];
    $ph = \App\Services\Catalog::priceHtml($item);
@endphp
@section('title', $item->meta_title ?: $item->title)
@section('description', $desc)
@section('head')
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $item->meta_title ?: $item->title }}">
<meta property="og:description" content="{{ $desc }}">
@if($item->image)<meta property="og:image" content="{{ url($item->image) }}">@else<meta property="og:image" content="{{ url(setting('seo_og_image') ?: '/images/og-default.jpg') }}">@endif
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ $item->canonical_url ?: url()->current() }}">
@if(! $item->isLive() || $item->noindex)<meta name="robots" content="noindex, nofollow">@elseif(setting('seo_max_preview') && ! setting('seo_noindex'))<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">@endif
@endsection
@section('content')
@unless($item->isLive())
  <div style="background:#fef3c7;color:#92400e;padding:10px 16px;text-align:center;font:600 14px system-ui">Preview — this is {{ $item->statusKey() === 'scheduled' ? 'scheduled for '.$item->publish_at->format('d M Y, H:i') : 'a draft' }}. Visitors can't see it yet.</div>
@endunless
<article class="wrap sec" style="max-width:900px;padding-bottom:80px">
  <a href="{{ $meta['list'] }}" class="eyebrow">← {{ $meta['label'] }}</a>
  @if($item->category)<div style="margin-top:10px"><span class="cat-pill">{{ $item->category }}</span></div>@endif
  <h1 class="h2">{{ $item->title }}</h1>
  @if($item->excerpt)<p class="lead">{{ $item->excerpt }}</p>@endif
  @if($item->client || $ph !== '')
    <div class="cat-facts">
      @if($item->client)<div><small>{{ in_array($type, ['projects', 'cases'], true) ? 'Client' : 'For' }}</small><b>{{ $item->client }}</b></div>@endif
      @if($ph !== '')<div><small>Price</small><span class="price">{!! $ph !!}</span></div>@endif
    </div>
  @endif
  @if($item->image)<img src="{{ $item->image }}" alt="{{ $item->title }}" style="width:100%;border-radius:20px;margin-top:24px">@endif
  <div class="prose">{!! \App\Support\Cms::shortcodes((string) $item->body) !!}</div>
  @if($cta)
    <p style="margin-top:28px"><a class="btn btn-p" href="{{ $cta }}" @if(! str_starts_with($cta, '/')) target="_blank" rel="noopener" @endif>{{ $ctaText }}@if(in_array($type, ['services', 'products'], true) && $ph !== '') — {{ strip_tags($ph) }}@endif</a></p>
  @elseif(in_array($type, ['services', 'products'], true))
    <p style="margin-top:28px"><a class="btn btn-p" href="{{ cms_link('home.l67') }}" data-track="Contact">Ask about this</a></p>
  @endif
  @if($item->tagList())<div class="cat-tags">@foreach($item->tagList() as $t)<span>#{{ $t }}</span>@endforeach</div>@endif
  @if($related->isNotEmpty())
    <h2 class="h2" style="font-size:26px;margin:48px 0 0">More {{ \Illuminate\Support\Str::lower($meta['label']) }}</h2>
    @include('partials.catalog-cards', ['type' => $type, 'items' => $related])
  @endif
</article>
@endsection