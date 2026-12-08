@extends('account.shell')
@section('title', 'Confirm your account')
@section('side_title', 'One more step')
@section('side_text', 'We need to confirm it is really you. It only takes a moment.')
@section('form')
<h1>Confirm your account</h1>
<p class="lead">Hi {{ $c->firstName() }}, please finish these steps to open My Account.</p>

@if(\App\Services\Accounts::emailVerify())
<div class="ac-step {{ $c->email_verified_at ? 'done' : '' }}">
  <span class="ic">{{ $c->email_verified_at ? '✅' : '✉️' }}</span>
  <div style="flex:1">
    <h3>Confirm your email</h3>
    @if($c->email_verified_at)<p>{{ $c->email }} is confirmed.</p>
    @else<p>We sent a link to <b>{{ $c->email }}</b>. Open it to confirm. Check your spam folder too.</p>
      <form method="post" action="/account/verify/email">@csrf<button class="ac-btn ghost sm" type="submit">Send the email again</button></form>@endif
  </div>
</div>
@endif

@if(\App\Services\Accounts::waVerify() && $c->whatsapp)
<div class="ac-step {{ $c->whatsapp_verified_at ? 'done' : '' }}">
  <span class="ic">{{ $c->whatsapp_verified_at ? '✅' : '💬' }}</span>
  <div style="flex:1">
    <h3>Confirm your WhatsApp number</h3>
    @if($c->whatsapp_verified_at)<p>{{ $c->whatsapp }} is confirmed.</p>
    @else<p>We will send a 6-digit code to <b>{{ $c->whatsapp }}</b> on WhatsApp.</p>
      <form method="post" action="/account/verify/whatsapp" style="margin-bottom:10px">@csrf<button class="ac-btn ghost sm" type="submit">Send me the code</button></form>
      <form method="post" action="/account/verify/whatsapp/check" class="ac-code">@csrf<input name="code" inputmode="numeric" maxlength="6" placeholder="••••••" autocomplete="one-time-code"><button class="ac-btn sm" type="submit">Confirm</button></form>@endif
  </div>
</div>
@endif

<p class="ac-alt"><a href="/account">I have done it, continue</a> &nbsp;·&nbsp; <a href="/account/profile">Change my number</a></p>
<form method="post" action="/account/logout" class="ac-alt" style="margin-top:6px">@csrf<button type="submit" style="background:none;border:0;color:var(--muted);cursor:pointer;font:inherit">Log out</button></form>
@endsection
