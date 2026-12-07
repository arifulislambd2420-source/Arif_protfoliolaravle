<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    // title: the page's own → the one set under Settings → SEO → this page → the site name (+ optional suffix)
    $pk = str_replace('-', '_', \App\Support\Cms::pageKey());
    $siteName = setting('site_name', 'Ariful Islam — Digital Marketer');
    $ownTitle = trim($__env->yieldContent('title')) ?: (string) setting("seo_{$pk}_title", '');
    $suf = trim((string) setting('seo_title_suffix', ''));
    $pageTitle = $ownTitle !== '' ? $ownTitle.($suf !== '' && ! str_ends_with($ownTitle, $suf) ? ' '.$suf : '') : $siteName;
    $pageDesc = trim($__env->yieldContent('description')) ?: (string) setting("seo_{$pk}_desc", '') ?: (string) setting('site_description', 'Digital marketing, Meta & Google Ads, tracking, websites and automation.');
    $shareImg = setting('seo_og_image');
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if(setting('seo_noindex'))<meta name="robots" content="noindex, nofollow">@endif
@yield('head')
@unless($__env->hasSection('head'))
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDesc }}">
<meta property="og:url" content="{{ url()->current() }}">
@if($shareImg)<meta property="og:image" content="{{ url($shareImg) }}">@endif
@endunless
<meta property="og:site_name" content="{{ $siteName }}">
<meta name="twitter:card" content="{{ $shareImg ? 'summary_large_image' : 'summary' }}">
@if(setting('favicon'))<link rel="icon" href="{{ setting('favicon') }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Playfair+Display:wght@700;800&family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/site.css?v=1">
<link rel="stylesheet" href="/css/app.css?v=1">
<style>{!! \App\Support\Cms::themeCss() !!}{!! setting('custom_css') !!}</style>
<style id="page-styles">{!! \App\Support\Cms::visualCss() !!}</style>
@php($ve = auth()->check() && request()->has('_editor'))
@if($ve)<script>window.track=function(){};window.trackServer=function(){};</script>@else @include('partials.tracking-head') @endif
@auth<link rel="stylesheet" href="/css/editor.css?v=1">@endauth
</head>
<body>
@if(setting('gtm_id'))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ setting('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
{!! setting('body_code') !!}
<div id="site" style="font-family:'Plus Jakarta Sans','Hind Siliguri',sans-serif;color:var(--ink);background:var(--bg);overflow-x:hidden;min-height:100vh">
@include('partials.header')
@if(session('form_ok'))<div class="flash-ok">{{ session('form_ok') }}</div>@endif
@yield('content')
@include('partials.footer')
</div>
<script src="/js/site.js?v=1" defer></script>
@if(auth()->check() && ! $ve) @include('partials.editor') @endif
</body>
</html>
