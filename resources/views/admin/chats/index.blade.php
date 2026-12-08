@extends('admin.layout')
@section('title', 'Chat log')
@php
    $keep = request()->except('s', 'page');
    $tabUrl = fn ($s) => '/admin/chats?'.http_build_query(array_merge($keep, ['s' => $s]));
@endphp
@push('head')
<style>
.ltabs{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:14px}
.ltabs a{padding:6px 12px;border-radius:99px;text-decoration:none;color:var(--muted);font-weight:600;font-size:13px;border:1px solid transparent}
.ltabs a:hover{background:var(--soft)}
.ltabs a.on{background:var(--p-soft);color:var(--p);border-color:color-mix(in srgb,var(--p) 25%,transparent)}
.ltabs a small{opacity:.75;margin-left:4px}
tr.unr td:first-child{box-shadow:inset 3px 0 var(--p)}
.who{font-weight:700;color:var(--ink);text-decoration:none}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>Chat log</h1><p class="sub">Everything visitors wrote in the website chat. Open a chat to read it and answer yourself &mdash; the visitor sees your reply in the chat bubble. Chats are deleted automatically <b>{{ $days }} days</b> after the last message.</p></div>
  <div class="row">
    @if(auth()->user()->allows('marketing'))<a class="btn g" href="/admin/settings?tab=chatbot">{!! admin_icon('sliders', 15) !!} Chatbot settings</a>@endif
    @if(auth()->user()->isSuper() && $counts['all'])
      <form method="post" action="/admin/chats/clear" onsubmit="return confirm('Delete ALL chat history permanently?')">@csrf<button class="btn g">{!! admin_icon('trash', 15) !!} Delete all</button></form>
    @endif
  </div>
</div>

<div class="ltabs">
  <a href="{{ $tabUrl('all') }}" class="{{ $tab === 'all' ? 'on' : '' }}">All chats<small>{{ $counts['all'] }}</small></a>
  <a href="{{ $tabUrl('unread') }}" class="{{ $tab === 'unread' ? 'on' : '' }}">Unread<small>{{ $counts['unread'] }}</small></a>
  <a href="{{ $tabUrl('needs') }}" class="{{ $tab === 'needs' ? 'on' : '' }}" title="The bot could not answer and you have not replied yet">Bot could not answer<small>{{ $counts['needs'] }}</small></a>
</div>

<form method="get" class="row" style="margin-bottom:14px">
  <input type="hidden" name="s" value="{{ $tab }}">
  <input class="in" name="q" value="{{ $q }}" placeholder="Search what visitors wrote&hellip;" style="min-width:260px">
  <button class="btn">Search</button>
  @if($q)<a class="btn g" href="/admin/chats?s={{ $tab }}">Clear</a>@endif
</form>

<div class="box"><div class="tscroll"><table>
  <tr><th>Visitor</th><th>Conversation</th><th>Messages</th><th>Last message</th><th></th></tr>
  @forelse($rows as $r)
    @php($fu = $firstUser[$r->session_id] ?? null)
    @php($lm = $last[$r->last_id] ?? null)
    @php($needs = $r->nh && (! $r->ad || $r->nh > $r->ad))
    <tr class="{{ $r->unread ? 'unr' : '' }}">
      <td>
        <a class="who" href="/admin/chats/{{ $r->session_id }}">Visitor {{ strtoupper(substr($r->session_id, 0, 5)) }}</a>
        <div class="muted">{{ $fu->ip ?? '' }}</div>
        @if($r->unread)<span class="pill info">{{ $r->unread }} new</span>@endif
        @if($needs)<span class="pill warn" title="The bot could not answer">needs you</span>@endif
        @if($r->ad)<span class="pill ok" title="You replied">replied</span>@endif
      </td>
      <td>
        <div>{{ \Illuminate\Support\Str::limit($fu->content ?? '(no question)', 90) }}</div>
        @if($lm)<div class="muted">{{ $lm->role === 'admin' ? 'You' : ($lm->role === 'user' ? 'Visitor' : 'Bot') }}: {{ \Illuminate\Support\Str::limit($lm->content, 90) }}</div>@endif
        @if($fu && $fu->page_url)<div class="muted" style="font-size:12px">{{ \Illuminate\Support\Str::limit(preg_replace('~^https?://[^/]+~', '', $fu->page_url) ?: '/', 60) }}</div>@endif
      </td>
      <td class="muted">{{ $r->n }}</td>
      <td class="muted" style="white-space:nowrap" title="{{ $r->last_at }}">{{ \Illuminate\Support\Carbon::parse($r->last_at)->diffForHumans() }}</td>
      <td style="white-space:nowrap">
        <a class="btn s" href="/admin/chats/{{ $r->session_id }}">Open &amp; reply</a>
        <form method="post" action="/admin/chats/{{ $r->session_id }}" style="display:inline" onsubmit="return confirm('Delete this whole conversation?')">@csrf @method('DELETE')<button class="btn g s" title="Delete">{!! admin_icon('trash', 14) !!}</button></form>
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="empty">No chats yet. When a visitor writes in the chat bubble, it shows up here.</td></tr>
  @endforelse
</table></div></div>
{{ $rows->links() }}
@endsection
