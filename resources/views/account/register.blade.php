@extends('account.shell')
@section('title', 'Create account')
@section('side_title', 'Join in 1 minute')
@section('side_text', 'Create your free account to get your courses, downloads and order updates in one place.')
@section('inline_errors', '1')
@php($waOn = \App\Services\Accounts::waVerify())
@section('form')
<h1>Create your account</h1>
<p class="lead">It is free. @if(\App\Services\Accounts::emailVerify())We will send a link to confirm your email.@endif @if($waOn) We will also confirm your WhatsApp number with a code.@endif</p>
<form method="post" action="/account/register" novalidate>@csrf
  <input class="ac-hp" type="text" name="website_hp" tabindex="-1" autocomplete="off" aria-hidden="true">
  <label class="ac-f">Full name *<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required placeholder="Your name">@error('name')<span class="er">{{ $message }}</span>@enderror</label>
  <label class="ac-f">Email *<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required placeholder="you@example.com">@error('email')<span class="er">{{ $message }}</span>@enderror</label>
  <div class="ac-2">
    <label class="ac-f">Phone number *<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" required placeholder="01712345678" id="acPhone">@error('phone')<span class="er">{{ $message }}</span>@enderror</label>
    <label class="ac-f">WhatsApp number @if(\App\Services\Accounts::waRequired())*@endif<input type="tel" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="01712345678" id="acWa">@error('whatsapp')<span class="er">{{ $message }}</span>@enderror</label>
  </div>
  <label class="ac-ck" style="margin-top:-6px"><input type="checkbox" name="wa_same" value="1" id="acSame" @checked(old('wa_same'))> My WhatsApp number is the same as my phone number</label>
  <div class="ac-2">
    <label class="ac-f ac-pw">Password *<input type="password" name="password" autocomplete="new-password" required placeholder="At least 8 characters"><button type="button" data-showpw>Show</button>@error('password')<span class="er">{{ $message }}</span>@enderror</label>
    <label class="ac-f">Repeat password *<input type="password" name="password_confirmation" autocomplete="new-password" required placeholder="Type it again"></label>
  </div>
  <label class="ac-ck"><input type="checkbox" name="agree" value="1" @checked(old('agree')) required><span>I agree to the <a href="/terms-and-conditions" target="_blank">Terms &amp; Conditions</a> and the <a href="/privacy-policy" target="_blank">Privacy Policy</a>.</span></label>
  @error('agree')<span class="er" style="display:block;margin:-10px 0 12px;color:#dc2626;font-weight:600;font-size:13px">{{ $message }}</span>@enderror
  <button class="ac-btn" type="submit">Create my account</button>
</form>
<p class="ac-alt">Already have an account? <a href="/account/login">Log in</a></p>
<script>
(function () {
  var s = document.getElementById('acSame'), p = document.getElementById('acPhone'), w = document.getElementById('acWa');
  function sync() { if (s.checked) { w.value = p.value; w.readOnly = true; } else { w.readOnly = false; } }
  s.addEventListener('change', sync); p.addEventListener('input', function () { if (s.checked) w.value = p.value; }); sync();
})();
</script>
@endsection
