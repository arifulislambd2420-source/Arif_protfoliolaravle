@extends('admin.auth-layout')
@section('title', 'Two-step verification')
@section('card')
<h1>Two-step verification</h1>
<p class="sub">Open your authenticator app and type the 6-digit code. Lost your phone? Use a recovery code instead.</p>
@if($errors->any())<div class="auth-err">{{ $errors->first() }}</div>@endif
<form method="post" action="/admin/2fa">@csrf
  <label>Code<input class="in" name="code" inputmode="text" autocomplete="one-time-code" autofocus required placeholder="123456" style="letter-spacing:3px;font-size:18px;text-align:center"></label>
  <button class="btn">Verify</button>
</form>
<a class="alt" href="{{ \App\Http\Controllers\Admin\AuthController::loginUrl() }}">← Back to sign in</a>
@endsection
