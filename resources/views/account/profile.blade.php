@extends('layouts.site')
@section('title', 'My profile')
@section('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/css/account.css?v={{ filemtime(public_path('css/account.css')) }}">
@endsection
@section('content')
<div class="my"><div class="wrap my-narrow">
  <p style="margin:0 0 14px"><a href="/account" style="color:var(--p);font-weight:700">← Back to My Account</a></p>
  @include('account.partials.flash')
  <div class="my-box ac-main" style="padding:clamp(20px,3vw,32px)">
    <h2>Your details</h2><p class="lead">Your email is <b>{{ $c->email }}</b> @if($c->email_verified_at)<span class="pillx ok">confirmed</span>@else<span class="pillx warn">not confirmed</span>@endif</p>
    <form method="post" action="/account/profile" novalidate>@csrf
      <label class="ac-f">Full name<input type="text" name="name" value="{{ old('name', $c->name) }}" required></label>
      <div class="ac-2">
        <label class="ac-f">Phone number<input type="tel" name="phone" value="{{ old('phone', $c->phone) }}" required></label>
        <label class="ac-f">WhatsApp number<input type="tel" name="whatsapp" value="{{ old('whatsapp', $c->whatsapp) }}">
          @if(\App\Services\Accounts::waVerify() && $c->whatsapp)<small>{{ $c->whatsapp_verified_at ? '✓ Confirmed' : 'Not confirmed yet' }}. If you change it you must confirm the new number again.</small>@endif</label>
      </div>
      <button class="ac-btn sm" type="submit">Save my details</button>
    </form>
  </div>
  <div class="my-box ac-main" style="padding:clamp(20px,3vw,32px)">
    <h2>Change password</h2><p class="lead">Use at least 8 characters.</p>
    <form method="post" action="/account/password" novalidate>@csrf
      <label class="ac-f">Current password<input type="password" name="current" autocomplete="current-password" required></label>
      @error('current')<span class="er" style="display:block;margin:-8px 0 12px;color:#dc2626;font-weight:600;font-size:13px">{{ $message }}</span>@enderror
      <div class="ac-2">
        <label class="ac-f">New password<input type="password" name="password" autocomplete="new-password" required></label>
        <label class="ac-f">Repeat new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
      </div>
      <button class="ac-btn sm" type="submit">Change password</button>
    </form>
  </div>
  <form method="post" action="/account/logout">@csrf<button class="ac-btn ghost sm" type="submit">Log out</button></form>
</div></div>
@endsection
