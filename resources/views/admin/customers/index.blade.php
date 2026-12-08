@extends('admin.layout')
@section('title', 'Customers')
@php
    use App\Services\Accounts;
    $tabUrl = fn ($f) => '/admin/customers?'.http_build_query(array_filter(['f' => $f, 'q' => $q]));
@endphp
@push('head')
<style>
.ltabs{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:14px}
.ltabs a{padding:6px 12px;border-radius:99px;text-decoration:none;color:var(--muted);font-weight:600;font-size:13px;border:1px solid transparent}
.ltabs a:hover{background:var(--soft)}
.ltabs a.on{background:var(--p-soft);color:var(--p);border-color:color-mix(in srgb,var(--p) 25%,transparent)}
.ltabs a small{opacity:.75;margin-left:4px}
.ck{display:flex;gap:8px;align-items:center;margin-bottom:10px;font-weight:600}.ck input{width:auto;margin:0}
.as{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:0 28px}
details.box>summary{cursor:pointer;font-weight:800;font-size:16px;list-style:none}
details.box>summary::-webkit-details-marker{display:none}
details.box>summary:after{content:"▾";float:right;color:var(--muted)}
details[open].box>summary{margin-bottom:14px}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>Customers</h1><p class="sub">People who created an account on your website. They can only see their own My Account page, never this admin.</p></div>
</div>

<details class="box"><summary>Account settings <span class="muted" style="font-weight:500">· login, sign-up, verification</span></summary>
<form method="post" action="/admin/customers/settings">@csrf
<div class="as">
  <div>
    <label class="ck"><input type="checkbox" name="acct_on" value="1" @checked(Accounts::on())> Customer accounts are on (Login / Register button on the website)</label>
    <label class="ck"><input type="checkbox" name="acct_reg" value="1" @checked(Accounts::registrationOpen())> Visitors can create new accounts</label>
    <label class="ck"><input type="checkbox" name="acct_email_verify" value="1" @checked(Accounts::emailVerify())> Require email confirmation <span class="muted">(a link is emailed to them)</span></label>
    <label class="ck"><input type="checkbox" name="acct_wa_required" value="1" @checked(Accounts::waRequired())> WhatsApp number is required when signing up</label>
    <label class="ck"><input type="checkbox" name="acct_wa_on" value="1" @checked((int) setting('acct_wa_on', 0) === 1)> Confirm the WhatsApp number with a 6-digit code</label>
    <p class="muted" style="margin:0 0 12px">The code is handed to your own n8n / WhatsApp sender (address below). Until that address is set, WhatsApp confirmation stays off.</p>
    <label class="f">WhatsApp code webhook <span class="muted">(n8n production URL that sends the message)</span><input name="acct_wa_hook" value="{{ old('acct_wa_hook', setting('acct_wa_hook')) }}" placeholder="https://your-n8n.example.com/webhook/whatsapp-otp"></label>
    <label class="f">Webhook secret <span class="muted">(optional, sent as X-Webhook-Secret)</span><input name="acct_wa_secret" type="password" autocomplete="new-password" placeholder="{{ \App\Services\Payments::secret('acct_wa_secret') !== '' ? '•••••• saved. Leave empty to keep it' : 'Optional' }}"></label>
    @if(\App\Services\Payments::secret('acct_wa_secret') !== '')<label class="ck muted"><input type="checkbox" name="acct_wa_secret_clear" value="1"> Remove the saved secret</label>@endif
  </div>
  <div>
    <label class="f">"What you can get" cards on My Account <span class="muted">(one per line: Title | short text | link)</span>
      <textarea name="acct_offers" rows="9" maxlength="3000" placeholder="{{ Accounts::DEFAULT_OFFERS }}">{{ old('acct_offers', setting('acct_offers')) }}</textarea></label>
    <p class="muted" style="margin:0">These cards show customers what you offer, so they want to buy more. Empty = the built-in cards.</p>
  </div>
</div>
<div class="row" style="margin-top:10px"><button class="btn" type="submit">Save account settings</button></div>
</form></details>

<div class="ltabs">
  <a href="{{ $tabUrl('') }}" class="{{ $f === '' ? 'on' : '' }}">All<small>{{ $stats['all'] }}</small></a>
  <a href="{{ $tabUrl('unverified') }}" class="{{ $f === 'unverified' ? 'on' : '' }}">Email not confirmed<small>{{ $stats['unverified'] }}</small></a>
  <a href="{{ $tabUrl('off') }}" class="{{ $f === 'off' ? 'on' : '' }}">Switched off<small>{{ $stats['off'] }}</small></a>
  <span class="muted" style="align-self:center;margin-left:8px">{{ $stats['week'] }} new in the last 7 days</span>
</div>

<form method="get" class="row" style="margin-bottom:14px"><input type="hidden" name="f" value="{{ $f }}"><input class="in" name="q" value="{{ $q }}" placeholder="Search name, email, phone…" style="min-width:250px"><button class="btn">Search</button>@if($q)<a class="btn g" href="/admin/customers">Clear</a>@endif</form>

<div class="box"><div class="tscroll"><table>
  <tr><th>Customer</th><th>Phone / WhatsApp</th><th>Checks</th><th>Orders</th><th>Joined</th><th>Last login</th><th></th></tr>
  @forelse($items as $c)
    <tr>
      <td><a href="/admin/customers/{{ $c->id }}" style="font-weight:700;text-decoration:none;color:var(--ink)">{{ $c->name }}</a><div class="muted">{{ $c->email }}</div></td>
      <td>{{ $c->phone ?: '—' }}<div class="muted">{{ $c->whatsapp ?: '—' }}</div></td>
      <td><span class="pill {{ $c->email_verified_at ? 'ok' : 'warn' }}">Email {{ $c->email_verified_at ? '✓' : '✗' }}</span> @if($c->whatsapp)<span class="pill {{ $c->whatsapp_verified_at ? 'ok' : '' }}">WA {{ $c->whatsapp_verified_at ? '✓' : '—' }}</span>@endif @unless($c->is_active)<span class="pill err">Off</span>@endunless</td>
      <td>{{ $c->orders()->count() }}</td>
      <td style="white-space:nowrap">{{ $c->created_at->format('d M Y') }}</td>
      <td style="white-space:nowrap">{{ $c->last_login_at?->diffForHumans() ?: '—' }}</td>
      <td><a class="btn g s" href="/admin/customers/{{ $c->id }}">Open</a></td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted" style="padding:26px;text-align:center">No customers yet. They appear here when someone creates an account on your website.</td></tr>
  @endforelse
</table></div>{{ $items->links() }}</div>
@endsection
