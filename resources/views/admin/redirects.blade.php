@extends('admin.layout')
@section('title', 'Redirects')
@section('content')
<div class="pagehead">
  <div><h1>Redirects</h1><p class="sub">Send visitors from an old address to the right page, so no link ever breaks.</p></div>
  <div class="row"><span class="pill info">{{ $total }} rule(s)</span><span class="pill">{{ number_format($hits) }} visit(s) redirected</span></div>
</div>

<div class="box" id="addbox">
  <h2>Add a redirect</h2>
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <form method="post" action="/admin/redirects" class="row" style="align-items:flex-end">@csrf
    <label class="f" style="flex:1 1 220px;margin:0">From <span class="muted">(old address)</span><input name="from_path" id="from" value="{{ old('from_path') }}" placeholder="/old-page" required></label>
    <label class="f" style="flex:1 1 260px;margin:0">To <span class="muted">(new page or full URL)</span><input name="to_url" id="to" value="{{ old('to_url') }}" placeholder="/blog/new-page" required></label>
    <label class="f" style="margin:0">Type<select name="code"><option value="301" @selected(old('code') != 302)>301 · moved for good</option><option value="302" @selected(old('code') == 302)>302 · temporary</option></select></label>
    <label class="f" style="flex:1 1 160px;margin:0">Note <span class="muted">(optional)</span><input name="note" value="{{ old('note') }}"></label>
    <button class="btn">{!! admin_icon('plus', 15) !!} Add</button>
  </form>
  <p class="muted" style="margin:10px 0 0">Use <b>301</b> when a page moved for good (Google passes its ranking to the new address). Use <b>302</b> for a short-term detour. Tracking tags such as <code>?utm_source=…</code> and <code>?fbclid=…</code> are carried over automatically. Changing a post or course address creates a redirect for you.</p>
</div>

@if($missing->isNotEmpty())
<div class="box">
  <div class="row" style="justify-content:space-between"><h2 style="margin:0">Pages visitors could not find</h2>
    <form method="post" action="/admin/redirects/missing/clear" data-confirm="Clear this whole list?">@csrf @method('DELETE')<button class="btn g s">Clear list</button></form></div>
  <p class="muted">These addresses returned “page not found”. Redirect the ones that matter; ignore bot noise.</p>
  <div class="tscroll"><table>
    <tr><th>Address</th><th>Times</th><th>Last seen</th><th>Came from</th><th></th></tr>
    @foreach($missing as $m)
      <tr>
        <td><code>{{ $m->path }}</code>@if($m->suggest)<div class="muted">Looks like <a href="{{ $m->suggest }}" target="_blank">{{ $m->suggest }}</a></div>@endif</td>
        <td>{{ $m->hits }}</td>
        <td class="muted" style="white-space:nowrap">{{ $m->last_seen_at?->diffForHumans() }}</td>
        <td class="muted" style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $m->referrer }}">{{ $m->referrer ? parse_url($m->referrer, PHP_URL_HOST) : '—' }}</td>
        <td style="text-align:right;white-space:nowrap">
          <button type="button" class="btn s" data-fill-from="{{ $m->path }}" data-fill-to="{{ $m->suggest }}">Redirect…</button>
          <form method="post" action="/admin/redirects/missing/{{ $m->id }}" style="display:inline">@csrf @method('DELETE')<button class="btn g s">Ignore</button></form>
        </td>
      </tr>
    @endforeach
  </table></div>
</div>
@endif

<div class="box">
  <div class="row" style="justify-content:space-between;margin-bottom:10px"><h2 style="margin:0">Your redirects</h2>
    <form method="get" class="row"><input class="in" name="q" value="{{ $q }}" placeholder="Search…" style="min-width:200px"><button class="btn g">Search</button>@if($q)<a class="btn g" href="/admin/redirects">Clear</a>@endif</form></div>
  <div class="tscroll"><table>
    <tr><th>From</th><th>To</th><th>Type</th><th>On</th><th>Visits</th><th></th></tr>
    @forelse($rules as $r)
      <tr>
        <td style="min-width:170px"><input class="in" form="rf{{ $r->id }}" name="from_path" value="{{ $r->from_path }}" style="width:100%">@if($r->auto)<div class="muted">made automatically</div>@endif</td>
        <td style="min-width:200px"><input class="in" form="rf{{ $r->id }}" name="to_url" value="{{ $r->to_url }}" style="width:100%"><input class="in" form="rf{{ $r->id }}" name="note" value="{{ $r->note }}" placeholder="Note" style="width:100%;margin-top:4px;font-size:12px"></td>
        <td><select class="in" form="rf{{ $r->id }}" name="code"><option value="301" @selected($r->code == 301)>301</option><option value="302" @selected($r->code == 302)>302</option></select></td>
        <td><input type="checkbox" form="rf{{ $r->id }}" name="is_active" value="1" @checked($r->is_active) title="Active"></td>
        <td class="muted" style="white-space:nowrap">{{ number_format($r->hits) }}@if($r->last_hit_at)<div>{{ $r->last_hit_at->diffForHumans(null, true, true) }} ago</div>@endif</td>
        <td style="text-align:right;white-space:nowrap">
          <form method="post" action="/admin/redirects/{{ $r->id }}" id="rf{{ $r->id }}" style="display:inline">@csrf @method('PUT')<button class="btn s">Save</button></form>
          <form method="post" action="/admin/redirects/{{ $r->id }}" style="display:inline" data-confirm="Delete the redirect from {{ $r->from_path }}?">@csrf @method('DELETE')<button class="btn g s" title="Delete">{!! admin_icon('trash', 14) !!}</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">{{ $q ? 'Nothing matches.' : 'No redirects yet.' }}</td></tr>
    @endforelse
  </table></div>
</div>

<script>
document.querySelectorAll('[data-fill-from]').forEach(function (b) {
  b.addEventListener('click', function () {
    document.getElementById('from').value = b.dataset.fillFrom;
    document.getElementById('to').value = b.dataset.fillTo || '';
    document.getElementById('addbox').scrollIntoView({behavior: 'smooth', block: 'start'});
    document.getElementById('to').focus();
  });
});
</script>
@endsection
