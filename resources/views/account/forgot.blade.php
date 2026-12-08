@extends('account.shell')
@section('title', 'Forgot password')
@section('side_title', 'No problem, it happens')
@section('side_text', 'Type your email. We will send you a link to choose a new password.')
@section('form')
<h1>Forgot your password?</h1>
<p class="lead">Enter the email you signed up with.</p>
<form method="post" action="/account/forgot" novalidate>@csrf
  <label class="ac-f">Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com"></label>
  <button class="ac-btn" type="submit">Send me the link</button>
</form>
<p class="ac-alt"><a href="/account/login">Back to log in</a></p>
@endsection
