@extends('account.shell')
@section('title', 'Choose a new password')
@section('side_title', 'Choose a new password')
@section('side_text', 'Pick something you do not use anywhere else.')
@section('form')
<h1>New password</h1>
<p class="lead">For {{ $c->email }}</p>
<form method="post" action="{{ $action }}" novalidate>@csrf
  <label class="ac-f ac-pw">New password<input type="password" name="password" autocomplete="new-password" required autofocus placeholder="At least 8 characters"><button type="button" data-showpw>Show</button></label>
  <label class="ac-f">Repeat new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
  <button class="ac-btn" type="submit">Save new password</button>
</form>
@endsection
