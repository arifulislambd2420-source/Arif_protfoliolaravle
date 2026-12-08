@extends('admin.layout')
@section('title', 'Chat '.strtoupper(substr($session, 0, 5)))
@push('head')
<style>
.thread{display:flex;flex-direction:column;gap:8px;max-height:60vh;overflow:auto;padding:4px 2px}
.b{max-width:78%;padding:9px 13px;border-radius:14px;line-height:1.5;white-space:pre-wrap;word-break:break-word;font-size:14px}
.b small{display:block;opacity:.7;font-size:11px;margin-top:3px}
.b.user{align-self:flex-start;background:var(--soft);border-bottom-left-radius:4px}
.b.bot{align-self:flex-end;background:color-mix(in srgb,var(--p) 10%,var(--card));border:1px solid var(--line);border-bottom-right-radius:4px}
.b.admin{align-self:flex-end;background:var(--p);color:#fff;border-bottom-right-radius:4px}
.b.admin a{color:#fff}
.b.flag{outline:2px dashed var(--warn);outline-offset:2px}
.rep{display:flex;gap:8px;margin-top:12px}
.rep textarea{flex:1;min-height:64px;resize:vertical}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div>
    <a class="muted" href="/admin/chats">&larr; All chats</a>
    <h1 style="margin-top:4px">Visitor {{ strtoupper(substr($session, 0, 5)) }}</h1>
    <p class="sub">{{ $ip ?: 'IP unknown' }}@if($page) &middot; started on {{ \Illuminate\Support\Str::limit(preg_replace('~^https?://[^/]+~', '', $page) ?: '/', 60) }}@endif &middot; deleted automatically on {{ $expires->format('d M Y') }} unless the visitor writes again</p>
  </div>
  <form method="post" action="/admin/chats/{{ $session }}" onsubmit="return confirm('Delete this whole conversation permanently?')">@csrf @method('DELETE')<button class="btn g">{!! admin_icon('trash', 15) !!} Delete conversation</button></form>
</div>

<div class="box" style="max-width:820px">
  <div class="thread" id="thread">
    @foreach($msgs as $m)
      <div class="b {{ $m->role }} {{ $m->needs_human ? 'flag' : '' }}" data-id="{{ $m->id }}">{{ $m->content }}<small>{{ $m->role === 'user' ? 'Visitor' : ($m->role === 'admin' ? 'You ('.$m->admin_name.')' : 'Bot'.($m->needs_human ? ' - could not answer' : '')) }} &middot; {{ \Illuminate\Support\Carbon::parse($m->created_at)->format('d M, H:i') }}</small></div>
    @endforeach
  </div>
  <form class="rep" id="repf" method="post" action="/admin/chats/{{ $session }}/reply">@csrf
    <textarea class="in" name="message" id="msg" maxlength="2000" placeholder="Type your reply. The visitor sees it in the chat bubble within a few seconds. (Enter = send, Shift+Enter = new line)" required></textarea>
    <button class="btn" id="sendb">Send reply</button>
  </form>
  <p class="muted" style="margin:8px 0 0">While you are talking, the chatbot stays quiet for the visitor for {{ \App\Services\ChatLog::humanMinutes() }} minutes after each of your replies.</p>
</div>
@endsection

@push('scripts')
<script>
(function(){
  var th = document.getElementById('thread'), f = document.getElementById('repf'), ta = document.getElementById('msg'), btn = document.getElementById('sendb');
  var csrf = document.querySelector('meta[name=csrf-token]').content, sid = @json($session), last = {{ (int) $msgs->max('id') }};
  function add(m) {
    if (th.querySelector('[data-id="' + m.id + '"]')) return;
    var d = document.createElement('div'); d.className = 'b ' + m.role; d.dataset.id = m.id;
    d.appendChild(document.createTextNode(m.content));
    var s = document.createElement('small'); s.textContent = (m.role === 'user' ? 'Visitor' : m.role === 'admin' ? 'You (' + (m.who || '') + ')' : 'Bot') + ' · ' + m.at; d.appendChild(s);
    th.appendChild(d); th.scrollTop = th.scrollHeight; if (m.id > last) last = m.id;
  }
  th.scrollTop = th.scrollHeight;
  function poll() {
    if (document.hidden) return;
    fetch('/admin/chats/poll?session=' + sid + '&after=' + last, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
      .then(function (j) { (j.messages || []).forEach(add); }).catch(function () {});
  }
  setInterval(poll, 5000);
  f.addEventListener('submit', function (e) {
    e.preventDefault(); var t = ta.value.trim(); if (!t) return; btn.disabled = true;
    fetch(f.action, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ message: t }) })
      .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) { add(j.message); ta.value = ''; } else { alert(j.message || 'Could not send.'); } })
      .catch(function () { alert('Could not send. Please try again.'); }).then(function () { btn.disabled = false; ta.focus(); });
  });
  ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); f.requestSubmit(); } });
})();
</script>
@endpush
