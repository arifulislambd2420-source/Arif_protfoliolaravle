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
    // share picture: this page's own → the default one set in Settings → the built-in portrait
    $shareImg = setting("seo_{$pk}_og") ?: setting('seo_og_image') ?: '/images/og-default.jpg';
    $canonical = trim((string) setting("seo_{$pk}_canonical", '')) ?: url()->current();
    $pageNoindex = setting('seo_noindex') || setting("seo_{$pk}_noindex");
    $seoLocale = setting('og_locale') ?: 'en_US';
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if($pageNoindex)<meta name="robots" content="noindex, nofollow">@elseif(setting('seo_max_preview') && ! $__env->hasSection('head'))<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">@endif
@yield('head')
@unless($__env->hasSection('head'))
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDesc }}">
<meta property="og:url" content="{{ url()->current() }}">
@if($shareImg)<meta property="og:image" content="{{ url($shareImg) }}">@endif
@endunless
<meta property="og:site_name" content="{{ $siteName }}">
<meta name="twitter:card" content="{{ $shareImg ? 'summary_large_image' : 'summary' }}">
@include('partials.seo-head')
@if(setting('favicon'))
<link rel="icon" href="{{ setting('favicon') }}"><link rel="apple-touch-icon" href="{{ setting('favicon') }}">
@else
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png"><link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Playfair+Display:wght@700;800&family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}">
<link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
<style>{!! \App\Support\Cms::themeCss() !!}{!! setting('custom_css') !!}</style>
@guest<style>/* buttons that do not have an address yet stay hidden from visitors (the owner still sees them to fill in) */a[href="#"]{display:none!important}</style>@endguest
<style id="page-styles">{!! \App\Support\Cms::visualCss() !!}</style>
@php($ve = auth()->check() && request()->has('_editor'))
@if($ve)<script>window.track=function(){};window.trackServer=function(){};window.evt=function(){};</script>@else @include('partials.tracking-head') @endif
@auth<link rel="stylesheet" href="/css/editor.css?v=1">@endauth
</head>
<body>
@unless($ve)@include('partials.cookie')@endunless
@if(setting('gtm_id'))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ setting('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
{!! setting('body_code') !!}
<div id="site" style="font-family:'Plus Jakarta Sans','Hind Siliguri',sans-serif;color:var(--ink);background:var(--bg);overflow-x:hidden;min-height:100vh">
@include('partials.header')
@if(session('form_ok'))<div class="flash-ok">{{ session('form_ok') }}</div>@endif
@yield('content')
@include('partials.footer')
</div>
<script src="/js/site.js?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
<script src="/js/extras.js?v={{ filemtime(public_path('js/extras.js')) }}" defer></script>
@if(! $ve)
@if((int) setting('social_launcher', 1) === 1 && ! request()->is('account*', 'pay/*'))@include('partials.social-launcher')@endif
<script src="/js/float.js?v={{ filemtime(public_path('js/float.js')) }}" defer></script>
@endif
@if(\App\Services\ChatBot::on() && ! $ve && ! request()->is('f/*'))
<?php
  $chatCfg = [
    'on' => true,
    'wa' => \App\Services\LeadParser::waNumber(setting('whatsapp')) ?: '8801874783819',
    'name' => setting('chat_name') ?: 'Chat with Ariful',
    'welcome' => setting('chat_welcome') ?: 'আসসালামু আলাইকুম! 👋 আমি Ariful-এর সহকারী। কী জানতে চান? নম্বর লিখুন অথবা নিচের বাটনে চাপুন।',
    'menu' => \App\Services\ChatBot::chips(),
    'placeholder' => 'আপনার প্রশ্ন লিখুন…',
    'capture' => (bool) setting('chat_capture', 1),
    'autoOpen' => (int) setting('chat_auto_open', 0),
    'waiting' => setting('chat_wait_text') ?: null,
  ];
?>
<script>window.__chat = {!! json_encode($chatCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
<script src="/js/chat.js?v={{ filemtime(public_path('js/chat.js')) }}" defer></script>
@endif
@if(auth()->check() && ! $ve) @include('partials.editor') @endif
</body>
</html>
