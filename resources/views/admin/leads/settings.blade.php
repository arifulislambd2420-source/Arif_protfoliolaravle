@extends('admin.layout')
@section('title', 'Spam & alerts')
@section('content')
<div class="pagehead"><div><h1>Spam filter & alerts</h1><p class="sub">Keep junk out of your inbox and hear about real leads straight away.</p></div><a class="btn g" href="/admin/leads">← Leads</a></div>

<form method="post" action="/admin/inbox-settings">@csrf
  @if($errors->any())<div class="box" style="background:var(--err-soft);border-color:transparent">{{ $errors->first() }}</div>@endif
  <div class="grid g2" style="align-items:start">
    <div class="box">
      <h2>Spam filter</h2>
      <p class="muted" style="margin-top:0">Caught messages go to the Spam tab. Visitors still see “thank you”, so bots don't learn what failed. Spam older than 30 days is deleted automatically.</p>
      <label class="f">Too fast to be human <span class="muted">(seconds — a form sent sooner than this is spam)</span><input type="number" name="spam_min_seconds" value="{{ old('spam_min_seconds', $opts['spam_min_seconds']) }}" min="0" max="60"></label>
      <label class="f">Max links in one message <span class="muted">(more than this = spam)</span><input type="number" name="spam_max_links" value="{{ old('spam_max_links', $opts['spam_max_links']) }}" min="0" max="20"></label>
      <label class="f">Max submissions per IP in 10 minutes <span class="muted">(0 = no limit)</span><input type="number" name="spam_rate_limit" value="{{ old('spam_rate_limit', $opts['spam_rate_limit']) }}" min="0" max="100"></label>
      <label class="f">Merge repeat sends from the same email/phone within <span class="muted">(hours — 0 = off)</span><input type="number" name="spam_dup_hours" value="{{ old('spam_dup_hours', $opts['spam_dup_hours']) }}" min="0" max="720"></label>
      <label class="f" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="spam_block_cyrillic" value="1" @checked($opts['spam_block_cyrillic']) style="width:auto;margin:0"> Treat Russian (Cyrillic) text as spam</label>
      <p class="muted" style="margin-bottom:0">Always on: a hidden trap field bots fill in, and your blocklist below.</p>
    </div>

    <div class="box">
      <h2>New-lead alerts</h2>
      <p class="muted" style="margin-top:0">The bell in the top bar is always on. You can also be told by email and by a webhook (for n8n, Zapier, Make, a Telegram bot…).</p>
      <label class="f">Email me at <span class="muted">(comma-separate for several)</span><input type="text" name="notify_email" value="{{ old('notify_email', $notify['email']) }}" placeholder="you@example.com"></label>
      <label class="f" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="notify_email_on" value="1" @checked($notify['email_on']) style="width:auto;margin:0"> Send an email for every new lead</label>
      @if($mailer === 'log')<p class="pill warn" style="white-space:normal">Your site's mail is set to “log”, so emails are not really sent yet. Set MAIL_* in .env to your SMTP.</p>@endif
      @if($formsWithEmail->isNotEmpty())<p class="muted">Some forms also email their own address: {{ $formsWithEmail->map(fn ($f) => $f->name.' → '.$f->notify_email)->implode('; ') }}</p>@endif
      <label class="f">Webhook URL <span class="muted">(we POST the lead as JSON)</span><input type="url" name="notify_webhook" value="{{ old('notify_webhook', $notify['webhook']) }}" placeholder="https://n8n.example.com/webhook/…"></label>
      <label class="f">Webhook secret <span class="muted">(optional — sent as X-Webhook-Secret)</span><input type="text" name="notify_webhook_secret" value="{{ old('notify_webhook_secret', $notify['secret']) }}" autocomplete="off"></label>
    </div>
  </div>
  <button class="btn">Save settings</button>
</form>

<div class="row" style="margin:14px 0 26px">
  <form method="post" action="/admin/inbox-settings/test-email">@csrf<button class="btn g s">Send test email</button></form>
  <form method="post" action="/admin/inbox-settings/test-webhook">@csrf<button class="btn g s">Send test webhook</button></form>
  <span class="muted">Test buttons use the saved values.</span>
</div>

<div class="box">
  <h2>Blocklist</h2>
  <p class="muted" style="margin-top:0">Anything that matches goes straight to spam.</p>
  <form method="post" action="/admin/inbox-settings/block" class="row" style="margin-bottom:14px">@csrf
    <select name="type" class="in">@foreach($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <input class="in" name="value" placeholder="spammer@example.com · example.com · 1.2.3.4 · casino" required style="min-width:280px">
    <input class="in" name="note" placeholder="Note (optional)">
    <button class="btn">Add</button>
  </form>
  <div class="tscroll"><table>
    <tr><th>Type</th><th>Value</th><th>Note</th><th>Blocked</th><th></th></tr>
    @forelse($blocklist as $b)
      <tr><td>{{ $types[$b->type] ?? $b->type }}</td><td><code>{{ $b->value }}</code></td><td class="muted">{{ $b->note }}</td><td class="muted">{{ $b->hits }}×</td>
        <td style="text-align:right"><form method="post" action="/admin/inbox-settings/block/{{ $b->id }}" style="display:inline">@csrf @method('DELETE')<button class="btn g s">Remove</button></form></td></tr>
    @empty
      <tr><td colspan="5" class="empty">Nothing blocked yet.</td></tr>
    @endforelse
  </table></div>
</div>

<div class="box">
  <h2>Spam folder</h2>
  <p class="muted" style="margin-top:0">{{ $spamCount }} message(s) in spam. <a href="/admin/leads?status=spam">Review them</a> in case a real person was caught.</p>
  @if($spamCount && auth()->user()->isSuper())<form method="post" action="/admin/inbox-settings/spam/empty" data-confirm="Delete all {{ $spamCount }} spam messages?">@csrf<button class="btn r s">Empty spam folder</button></form>@endif
</div>
@endsection
