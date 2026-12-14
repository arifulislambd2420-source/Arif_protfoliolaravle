@extends('account.shell')
@section('title', 'Login')
@section('side_title', 'Welcome back. Your growth dashboard is ready')
@section('side_text', 'Log in to continue with your courses, tools, downloads and orders.')
@section('form')
<h1>Log in</h1>
<p class="lead">Log in to see your courses, downloads and orders.</p>
<form method="post" action="/account/login" novalidate>@csrf
  <label class="ac-f">Email<span class="ac-in"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com"></span></label>
  <label class="ac-f ac-pw">Password<span class="ac-in"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><input type="password" name="password" autocomplete="current-password" required placeholder="Your password">@include('account.partials.eye')</span></label>
  <div class="ac-row"><label><input type="checkbox" name="remember" value="1"> Keep me logged in</label><a href="/account/forgot">Forgot password?</a></div>
  <button class="ac-btn" type="submit">Log in <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
</form>
@if(\App\Services\Accounts::registrationOpen())<p class="ac-alt">New here? <a href="/account/register">Create a free account</a></p>@endif
@endsection
