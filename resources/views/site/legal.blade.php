@extends('layouts.site')
@php
    $name = setting('site_name', 'Ariful Islam');
    $mail = setting('schema_email') ?: 'ariful68173@gmail.com';
    $titles = ['privacy' => 'Privacy Policy', 'terms' => 'Terms & Conditions', 'cookies' => 'Cookie Policy'];
    $title = $titles[$doc];
    $defaults = [
        'privacy' => "<p>This page explains what information this website collects and how it is used. By using the site you agree to this policy.</p>
<h2>What we collect</h2>
<p>If you send a message through a form, or contact us by email or WhatsApp, we receive the details you give us (for example your name, phone number, email address and message). The site also collects basic visit information such as pages viewed, device type and approximate location, through analytics and advertising tools.</p>
<h2>How we use it</h2>
<p>We use your details to reply to you, to deliver the service you asked for, and to understand which pages and campaigns work so we can improve the site. We do not sell your personal information.</p>
<h2>Analytics and advertising tools</h2>
<p>This site may use Google Analytics, Google Tag Manager, Meta (Facebook) Pixel and TikTok Pixel. These tools may set cookies and receive information about your visit. See the Cookie Policy for details.</p>
<h2>Your choices</h2>
<p>You can ask us to see, correct or delete the information we hold about you by writing to <a href=\"mailto:{$mail}\">{$mail}</a>. You can also block cookies in your browser settings.</p>
<h2>Contact</h2>
<p>Questions about this policy? Email <a href=\"mailto:{$mail}\">{$mail}</a>.</p>",
        'terms' => "<p>By using this website you agree to these terms. If you do not agree, please do not use the site.</p>
<h2>Services</h2>
<p>The site describes digital marketing, tracking, website and automation services offered by {$name}. Descriptions are for information only. A project is agreed separately, in writing, with its own scope, price and timeline.</p>
<h2>Results</h2>
<p>Marketing results depend on many things outside our control, such as your product, budget, market and platform rules. Examples and reviews shown here do not guarantee the same outcome for you.</p>
<h2>Content</h2>
<p>The text, designs and images on this site belong to {$name} or are used with permission. Please do not copy them without asking first.</p>
<h2>Links to other sites</h2>
<p>This site may link to other websites. We are not responsible for their content or policies.</p>
<h2>Changes</h2>
<p>We may update these terms from time to time. The latest version is always on this page.</p>
<h2>Contact</h2>
<p>Email <a href=\"mailto:{$mail}\">{$mail}</a> with any question about these terms.</p>",
        'cookies' => "<p>Cookies are small files saved in your browser when you visit a website. This page explains how this site uses them.</p>
<h2>Cookies we use</h2>
<ul><li><b>Necessary cookies</b> keep the site working, for example to remember a form session and keep it secure.</li>
<li><b>Analytics cookies</b> (Google Analytics / Tag Manager) help us see which pages are visited so we can improve the site.</li>
<li><b>Advertising cookies</b> (Meta Pixel, TikTok Pixel) help us measure and improve our ads.</li></ul>
<h2>Managing cookies</h2>
<p>You can delete or block cookies in your browser settings. If you block them, some parts of the site may not work as expected.</p>
<h2>Contact</h2>
<p>Questions? Email <a href=\"mailto:{$mail}\">{$mail}</a>.</p>",
    ];
@endphp
@section('title', $title)
@section('description', 'The '.strtolower($title).' of '.$name.'.')
@section('content')
<article class="wrap sec" style="max-width:860px;padding-bottom:80px">
  <a href="/" class="eyebrow">← Home</a>
  <h1 class="h2" data-edit="legal.{{ $doc }}.title">{!! cms("legal.$doc.title", $title) !!}</h1>
  <p class="muted" style="margin-top:4px">Last updated: <span data-edit="legal.{{ $doc }}.date">{!! cms("legal.$doc.date", now()->format('F Y')) !!}</span></p>
  @if(trim((string) setting("legal_{$doc}_html")) !== '')<div class="prose">{!! setting("legal_{$doc}_html") !!}</div>@else<div class="prose" data-edit="legal.{{ $doc }}.body">{!! cms("legal.$doc.body", $defaults[$doc]) !!}</div>@endif
</article>
@endsection
