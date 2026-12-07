@extends('admin.layout')
@section('title', 'My account')
@section('content')
<div class="pagehead"><div><h1>My account</h1><p class="sub">Signed in as {{ $user->email }} · {{ $user->roleLabel() }}</p></div></div>

<div class="grid g2" style="align-items:start">
  <div>
    <div class="box">
      <h2>Profile</h2>
      <form method="post" action="/admin/account/profile">@csrf
        <label class="f">Name<input name="name" value="{{ old('name', $user->name) }}" required></label>
        <label class="f">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
        <button class="btn">Save profile</button>
      </form>
    </div>

    <div class="box">
      <h2>Change password</h2>
      <form method="post" action="/admin/account/password">@csrf
        <label class="f">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="f">New password <span class="muted">(10+ characters)</span><input type="password" name="password" autocomplete="new-password" required></label>
        <label class="f">Repeat new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button class="btn">Change password</button>
      </form>
    </div>

    <div class="box" id="2fa">
      <h2>Two-step verification
        @if($user->hasTwoFactor())<span class="pill ok">On</span>@else<span class="pill warn">Off</span>@endif
      </h2>

      @if($recovery)
        <div style="background:var(--warn-soft);border-radius:12px;padding:14px;margin-bottom:16px">
          <b>Save these recovery codes now.</b>
          <p class="muted" style="margin:4px 0 10px">Each works once if you lose your phone. They will not be shown again.</p>
          <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:6px;font:600 14px ui-monospace,Consolas,monospace">@foreach($recovery as $c)<span>{{ $c }}</span>@endforeach</div>
        </div>
      @endif

      @if($user->hasTwoFactor())
        <p class="muted">Sign-in needs a 6-digit code from your authenticator app. {{ count($user->two_factor_recovery ?? []) }} recovery code(s) left.</p>
        <form method="post" action="/admin/account/2fa/recovery" class="row" style="margin-bottom:10px">@csrf
          <input class="in" type="password" name="password" placeholder="Your password" required style="max-width:220px">
          <button class="btn g">Make new recovery codes</button>
        </form>
        <form method="post" action="/admin/account/2fa/disable" class="row" data-confirm="Turn off two-step verification?">@csrf
          <input class="in" type="password" name="password" placeholder="Your password" required style="max-width:220px">
          <button class="btn r">Turn off</button>
        </form>
        @error('password')<p style="color:var(--err)">{{ $message }}</p>@enderror
      @elseif($setup)
        <ol class="muted" style="padding-left:18px;line-height:1.7"><li>Open Google Authenticator, Authy or 1Password.</li><li>Scan this code (or type the key).</li><li>Enter the 6-digit code it shows.</li></ol>
        <div class="row" style="align-items:flex-start;gap:20px">
          <div style="background:#fff;padding:6px;border-radius:10px;line-height:0">{!! $setup['svg'] !!}</div>
          <div style="flex:1;min-width:220px">
            <div class="muted">Setup key</div>
            <code style="display:block;word-break:break-all;margin:4px 0 14px;font-size:14px">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</code>
            <form method="post" action="/admin/account/2fa/confirm">@csrf
              <input class="in" name="code" inputmode="numeric" placeholder="123456" autocomplete="one-time-code" required style="letter-spacing:3px;max-width:160px">
              <button class="btn">Turn on</button>
              <button class="btn g" formaction="/admin/account/2fa/cancel" formnovalidate>Cancel</button>
            </form>
            @error('code')<p style="color:var(--err)">{{ $message }}</p>@enderror
          </div>
        </div>
      @else
        <p class="muted">Add a second step to sign-in so a stolen password alone is not enough.</p>
        <form method="post" action="/admin/account/2fa/start">@csrf<button class="btn">Set up two-step verification</button></form>
      @endif
    </div>
  </div>

  <div class="box">
    <h2>Recent sign-in activity</h2>
    @forelse($recent as $a)
      <div style="padding:8px 0;border-bottom:1px solid var(--line)">
        <b style="font-size:13px">{{ \App\Http\Controllers\Admin\ActivityController::label($a->action) }}</b>
        <div class="muted">{{ $a->created_at->diffForHumans() }} · {{ $a->ip }}</div>
      </div>
    @empty
      <p class="muted">Nothing yet.</p>
    @endforelse
    @if($user->last_login_at)<p class="muted" style="margin-bottom:0">Last sign-in: {{ $user->last_login_at->format('d M Y, H:i') }} from {{ $user->last_login_ip }}</p>@endif
  </div>
</div>
@endsection
