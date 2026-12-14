@extends('admin.auth-layout')
@section('title', 'Sign in')
@section('card')
<h1>Admin sign in</h1>
<p class="sub">{{ setting('site_name', 'Ariful CMS') }}</p>
@if($errors->any())<div class="auth-err">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ \App\Http\Controllers\Admin\AuthController::loginUrl() }}">@csrf
  <label>Email<input class="in" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
  <label>Password<input class="in" type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn">Sign in</button>
</form>
@endsection
