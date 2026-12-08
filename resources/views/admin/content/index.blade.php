@extends('admin.layout')
@section('title', $r['label'])
@php
    $key = $r['key'];
    $tabs = ['all' => 'All', 'published' => 'Published'] + ($r['schedule'] ? ['scheduled' => 'Scheduled'] : []) + ['draft' => 'Drafts'];
    $q = fn ($s) => '/admin/'.$key.($s === 'all' ? '' : '?status='.$s).($term && $s === 'all' ? '?q='.urlencode($term) : '');
    $hasHome = isset($r['fields']['show_home']);
    $hasCat = isset($r['fields']['category']);
    $thumb = function ($it) { return $it->image ?? ($it->youtube_id ?? null ? 'https://i.ytimg.com/vi/'.$it->youtube_id.'/default.jpg' : null); };
@endphp
@push('head')
<style>
.tabs2{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:14px}
.tabs2 a{padding:6px 12px;border-radius:99px;text-decoration:none;color:var(--muted);font-weight:600;font-size:13px}
.tabs2 a:hover{background:var(--soft)}.tabs2 a.on{background:var(--p-soft);color:var(--p)}.tabs2 small{opacity:.75;margin-left:4px}
.bulkbar{display:none;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 14px;margin-bottom:12px;background:var(--p-soft);border-radius:12px}.bulkbar.on{display:flex}
.grip{cursor:grab;color:var(--muted);user-select:none;width:22px;text-align:center;font-size:18px;line-height:1}
.grip.off{opacity:.25;cursor:not-allowed}
tr.dragging{opacity:.4}tr.over td{box-shadow:inset 0 2px var(--p)}
.th{width:52px;height:38px;border-radius:8px;background:var(--soft) center/cover no-repeat;display:block}
.ttl{font-weight:700;color:var(--ink);text-decoration:none}.ttl:hover{color:var(--p)}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>{{ $r['label'] }}</h1><p class="sub">{{ $counts['published'] }} live @if($counts['scheduled']) · {{ $counts['scheduled'] }} scheduled @endif · {{ $counts['draft'] }} draft(s)</p></div>
  <a class="btn" href="/admin/{{ $key }}/create">{!! admin_icon('plus', 15) !!} Add new</a>
</div>

<div class="row" style="justify-content:space-between;margin-bottom:6px">
  <div class="tabs2">@foreach($tabs as $s => $l)<a href="{{ $q($s) }}" class="{{ $status === $s ? 'on' : '' }}">{{ $l }}<small>{{ $counts[$s] }}</small></a>@endforeach</div>
  <form method="get" class="row"><input type="hidden" name="status" value="{{ $status === 'all' ? '' : $status }}"><input class="in" name="q" value="{{ $term }}" placeholder="Search…" style="min-width:200px"><button class="btn g">Search</button>@if($term)<a class="btn g" href="/admin/{{ $key }}">Clear</a>@endif</form>
</div>

<form method="post" action="/admin/{{ $key }}/bulk" id="bulkform">@csrf
  <div class="bulkbar" id="bulkbar"><b><span id="bulkn">0</span> selected</b>
    <select name="action" class="in" required><option value="">Choose action…</option><option value="publish">Publish now</option><option value="unpublish">Move to drafts</option>@if(isset($r['fields']['show_home']))<option value="home_on">Show on the home page</option><option value="home_off">Remove from the home page</option>@endif<option value="delete">Delete</option></select>
    <button class="btn s">Apply</button>
  </div>
  <div class="tscroll"><table id="ctable" data-sortable="{{ $sortable ? 1 : 0 }}" data-url="/admin/{{ $key }}/reorder">
    <tr><th style="width:26px"></th><th style="width:30px"><input type="checkbox" id="all"></th><th></th><th>{{ $r['title'] === 'name' ? 'Name' : 'Title' }}</th><th>Status</th>@if($hasHome)<th>Home page</th>@endif<th>Updated</th><th></th></tr>
    @forelse($items as $it)
      @php($st = method_exists($it, 'statusKey') ? $it->statusKey() : ($it->is_published ? 'published' : 'draft'))
      @php($url = str_replace('{slug}', (string) ($it->slug ?? ''), $r['url']))
      <tr data-id="{{ $it->id }}">
        <td><span class="grip {{ $sortable ? '' : 'off' }}" title="{{ $sortable ? 'Drag to reorder' : 'Clear filters to reorder' }}">⋮⋮</span></td>
        <td><input type="checkbox" name="ids[]" value="{{ $it->id }}" class="pick"></td>
        <td>@if($t = $thumb($it))<span class="th" style="background-image:url('{{ $t }}')"></span>@endif</td>
        <td><a class="ttl" href="/admin/{{ $key }}/{{ $it->id }}/edit">{{ $it->{$r['title']} ?: '(no title)' }}</a>@if($it->slug ?? null)<div class="muted">{{ $url }}</div>@endif @if($hasCat && $it->category)<span class="pill" style="margin-top:4px">{{ $it->category }}</span>@endif</td>
        <td>@if($st === 'published')<span class="pill ok">Published</span>@elseif($st === 'scheduled')<span class="pill info" title="{{ $it->publish_at }}">{!! admin_icon('clock', 12) !!} {{ $it->publish_at->format('d M, H:i') }}</span>@else<span class="pill warn">Draft</span>@endif</td>
        @if($hasHome)<td>@if($it->show_home)<span class="pill ok" title="Shown in the home page block">★ On home</span>@else<span class="muted">—</span>@endif</td>@endif
        <td class="muted" style="white-space:nowrap">{{ $it->updated_at?->diffForHumans() }}</td>
        <td style="white-space:nowrap;text-align:right">
          @if($key === 'forms')<a class="btn g s" href="/admin/forms/{{ $it->id }}/submissions">Submissions</a>@endif
          @if($key !== 'videos')<a class="btn g s" href="{{ $url }}" target="_blank" title="{{ $st === 'published' ? 'View on site' : 'Preview (only you can see it)' }}">{{ $st === 'published' ? 'View' : 'Preview' }}</a>@endif
          <a class="btn s" href="/admin/{{ $key }}/{{ $it->id }}/edit">Edit</a>
          <button class="btn g s" formaction="/admin/{{ $key }}/{{ $it->id }}/duplicate" formnovalidate title="Make a copy as a draft">Copy</button>
          <button class="btn r s" formaction="/admin/{{ $key }}/{{ $it->id }}" formmethod="post" name="_method" value="DELETE" formnovalidate data-confirm-btn="Delete “{{ $it->{$r['title']} }}”? This cannot be undone.">Delete</button>
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">{{ $term ? 'Nothing matches your search.' : 'Nothing here yet.' }}</td></tr>
    @endforelse
  </table></div>
</form>
@if($sortable && $items->count() > 1)<p class="muted" style="margin-top:8px">Drag the ⋮⋮ handle to change the order shown on your site.</p>@endif
@endsection

@push('scripts')
<script>
(function(){
  var csrf = document.querySelector('meta[name=csrf-token]').content;
  // confirm on per-row delete buttons
  document.addEventListener('click', function(e){ var b = e.target.closest('[data-confirm-btn]'); if (b && !confirm(b.getAttribute('data-confirm-btn'))) e.preventDefault(); });
  // bulk selection
  var all = document.getElementById('all'), bar = document.getElementById('bulkbar');
  var picks = function(){ return [].slice.call(document.querySelectorAll('.pick')); };
  var upd = function(){ var n = picks().filter(function(c){return c.checked}).length; document.getElementById('bulkn').textContent = n; bar.classList.toggle('on', n > 0); };
  all.addEventListener('change', function(){ picks().forEach(function(c){ c.checked = all.checked }); upd(); });
  document.addEventListener('change', function(e){ if (e.target.classList.contains('pick')) upd(); });
  document.getElementById('bulkform').addEventListener('submit', function(e){
    var a = this.querySelector('[name=action]').value;
    if (e.submitter && e.submitter.hasAttribute('formaction')) return;           // a per-row button
    if (!a) { e.preventDefault(); return; }
    if (a === 'delete' && !confirm('Delete the selected items?')) e.preventDefault();
  });
  // drag to reorder
  var t = document.getElementById('ctable');
  if (t.dataset.sortable === '1') {
    var dragRow = null;
    t.addEventListener('mousedown', function(e){ var g = e.target.closest('.grip'); if (g) g.closest('tr').draggable = true; });
    t.addEventListener('dragstart', function(e){ dragRow = e.target.closest('tr'); if (!dragRow || !dragRow.draggable) return; dragRow.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', dragRow.dataset.id); });
    t.addEventListener('dragover', function(e){ var tr = e.target.closest('tr[data-id]'); if (!dragRow || !tr || tr === dragRow) return; e.preventDefault(); [].forEach.call(t.querySelectorAll('tr.over'), function(r){ r.classList.remove('over') }); tr.classList.add('over'); });
    t.addEventListener('drop', function(e){
      var tr = e.target.closest('tr[data-id]'); if (!dragRow || !tr || tr === dragRow) return; e.preventDefault();
      var rows = [].slice.call(t.querySelectorAll('tr[data-id]')); var from = rows.indexOf(dragRow), to = rows.indexOf(tr);
      tr.parentNode.insertBefore(dragRow, from < to ? tr.nextSibling : tr);
      var ids = [].map.call(t.querySelectorAll('tr[data-id]'), function(r){ return +r.dataset.id; });
      fetch(t.dataset.url, {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({ids: ids})})
        .then(function(r){ if (!r.ok) throw 0; window.toast && toast('Order saved'); }).catch(function(){ window.toast && toast('Could not save the order', 'err'); });
    });
    t.addEventListener('dragend', function(){ if (dragRow) { dragRow.classList.remove('dragging'); dragRow.draggable = false; } dragRow = null; [].forEach.call(t.querySelectorAll('tr.over'), function(r){ r.classList.remove('over') }); });
  }
})();
</script>
@endpush
