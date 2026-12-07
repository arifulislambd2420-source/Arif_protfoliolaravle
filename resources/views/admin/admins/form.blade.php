@extends('admin.layout')
@section('title', $u->exists ? 'Edit admin' : 'Add admin')
@section('content')
<div class="pagehead"><div><h1>{{ $u->exists ? 'Edit '.$u->name : 'Add admin' }}</h1></div><a class="btn g" href="/admin/admins">← Back</a></div>

<form method="post" action="{{ $u->exists ? '/admin/admins/'.$u->id : '/admin/admins' }}" class="box" style="max-width:640px">
  @csrf @if($u->exists) @method('PUT') @endif
  @if($errors->any())<div class="pill err" style="margin-bottom:14px;white-space:normal">{{ $errors->first() }}</div>@endif
  <label class="f">Name<input name="name" value="{{ old('name', $u->name) }}" required></label>
  <label class="f">Email<input type="email" name="email" value="{{ old('email', $u->email) }}" required></label>
  <label class="f">Role
    <select name="role">
      @foreach($roles as $key => $r)<option value="{{ $key }}" @selected(old('role', $u->role) === $key)>{{ $r['label'] }} — {{ $r['desc'] }}</option>@endforeach
    </select>
  </label>
  <label class="f">Password @if($u->exists)<span class="muted">(leave empty to keep the current one)</span>@else<span class="muted">(10+ characters)</span>@endif
    <input type="password" name="password" autocomplete="new-password" @required(! $u->exists)>
  </label>
  @if($u->exists)
    <label class="f" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $u->is_active)) style="width:auto;margin:0"> Active (can sign in)</label>
  @endif
  <button class="btn">{{ $u->exists ? 'Save changes' : 'Create admin' }}</button>
</form>
@endsection
