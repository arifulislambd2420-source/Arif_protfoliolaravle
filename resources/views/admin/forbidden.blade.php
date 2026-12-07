@extends('admin.layout')
@section('title', 'No access')
@section('content')
<div class="box" style="max-width:520px;margin:60px auto;text-align:center;padding:36px">
  <div style="font-size:44px">🔒</div>
  <h1 style="margin:8px 0">Your role can't open this page</h1>
  <p class="muted">You're signed in as <b>{{ auth()->user()->roleLabel() }}</b>. Ask a Super Admin if you need access.</p>
  <a class="btn" href="/admin">Back to dashboard</a>
</div>
@endsection
