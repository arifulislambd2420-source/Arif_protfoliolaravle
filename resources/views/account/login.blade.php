@extends('account.shell')
@section('title', 'Login')
@section('side_title', 'Welcome back')
@section('form')
<h1>Log in</h1>
<p class="lead">Log in to see your courses, downloads and orders.</p>
<form method="post" action="/account/login" novalidate>@csrf
  <label class="ac-f">Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com"></label>
  <label class="ac-f ac-pw">Password<input type="password" name="password" autocomplete="current-password" required placeholder="Your password"><button type="button" data-showpw>Show</button></label>
  <div class="ac-row"><label><input type="checkbox" name="remember" value="1"> Keep me logged in</label><a href="/account/forgot">Forgot password?</a></div>
  <button class="ac-btn" type="submit">Log in</button>
</form>
@if(\App\Services\Accounts::registrationOpen())<p class="ac-alt">New here? <a href="/account/register">Create a free account</a></p>@endif
@endsection
