@extends('admin.layout')
@section('title', 'Admins & roles')
@section('content')
<div class="pagehead">
  <div><h1>Admins & roles</h1><p class="sub">Who can sign in, and what they can touch.</p></div>
  <a class="btn" href="/admin/admins/create">{!! admin_icon('plus', 15) !!} Add admin</a>
</div>

<div class="tscroll"><table>
  <tr><th>Admin</th><th>Role</th><th>2-step</th><th>Last sign-in</th><th>Status</th><th></th></tr>
  @foreach($users as $u)
    <tr>
      <td><b>{{ $u->name }}</b>@if($u->id === auth()->id()) <span class="pill info">you</span>@endif<div class="muted">{{ $u->email }}</div></td>
      <td>{{ $u->roleLabel() }}</td>
      <td>@if($u->hasTwoFactor())<span class="pill ok">On</span>@else<span class="pill warn">Off</span>@endif</td>
      <td class="muted">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}@if($u->last_login_ip)<div>{{ $u->last_login_ip }}</div>@endif</td>
      <td>@if($u->is_active)<span class="pill ok">Active</span>@else<span class="pill err">Disabled</span>@endif</td>
      <td style="white-space:nowrap;text-align:right">
        <a class="btn g s" href="/admin/admins/{{ $u->id }}/edit">Edit</a>
        @if($u->hasTwoFactor() && $u->id !== auth()->id())
          <form method="post" action="/admin/admins/{{ $u->id }}/reset-2fa" style="display:inline" data-confirm="Reset two-step verification for {{ $u->name }}?">@csrf<button class="btn g s">Reset 2-step</button></form>
        @endif
        @if($u->id !== auth()->id())
          <form method="post" action="/admin/admins/{{ $u->id }}" style="display:inline" data-confirm="Delete {{ $u->name }}? This cannot be undone.">@csrf @method('DELETE')<button class="btn r s">Delete</button></form>
        @endif
      </td>
    </tr>
  @endforeach
</table></div>

<div class="box" style="margin-top:20px">
  <h2>What each role can do</h2>
  <div class="grid g3">
    @foreach($roles as $key => $r)
      <div>
        <b>{{ $r['label'] }}</b>
        <p class="muted" style="margin:4px 0 0">{{ $r['desc'] }}</p>
      </div>
    @endforeach
  </div>
</div>
@endsection
