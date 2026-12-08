@extends('admin.layout')
@section('title', 'Leads')
@php
    use App\Models\FormSubmission as L;
    $keep = request()->except('status', 'page', 'due');
    $tab = fn ($s, $extra = []) => '/admin/leads?'.http_build_query(array_filter(array_merge($keep, ['status' => $s], $extra), fn ($v) => $v !== '' && $v !== null));
    $viewUrl = fn ($v) => '/admin/leads?'.http_build_query(array_filter(array_merge(request()->except('page'), ['view' => $v])));
    $me = auth()->user();
@endphp
@push('head')
<style>
.quick{display:inline-flex;gap:4px}
.qb{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:8px;border:1px solid var(--line);background:var(--card);color:var(--muted);text-decoration:none}
.qb:hover{color:var(--ink);background:var(--soft)}.qb.wa{color:#16a34a}
.ltabs{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:14px}
.ltabs a{padding:6px 12px;border-radius:99px;text-decoration:none;color:var(--muted);font-weight:600;font-size:13px;border:1px solid transparent}
.ltabs a:hover{background:var(--soft)}
.ltabs a.on{background:var(--p-soft);color:var(--p);border-color:color-mix(in srgb,var(--p) 25%,transparent)}
.ltabs a small{opacity:.75;margin-left:4px}
.ltabs a.due{color:var(--warn)}
.bulkbar{display:none;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 14px;margin-bottom:12px;background:var(--p-soft);border-radius:12px}
.bulkbar.on{display:flex}
.lname{font-weight:700;color:var(--ink);text-decoration:none}
.lname:hover{color:var(--p)}
tr.unseen td:first-child{box-shadow:inset 3px 0 var(--p)}
.board{display:grid;grid-template-columns:repeat(6,minmax(200px,1fr));gap:12px;overflow-x:auto;padding-bottom:8px;align-items:start}
.col{background:var(--soft);border-radius:14px;padding:10px;min-height:160px}
.col.over{outline:2px dashed var(--p);outline-offset:-4px}
.col h3{margin:2px 4px 10px;font-size:13px;display:flex;justify-content:space-between;align-items:center}
.card-l{background:var(--card);border:1px solid var(--line);border-radius:11px;padding:10px 11px;margin-bottom:8px;cursor:grab;box-shadow:var(--shadow)}
.card-l.drag{opacity:.4}
.card-l .t{display:flex;justify-content:space-between;gap:8px}
.card-l small{color:var(--muted)}
.empty-col{color:var(--muted);font-size:12.5px;text-align:center;padding:18px 6px}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>Leads</h1><p class="sub">Everyone who contacted you, from first message to customer.</p></div>
  <div class="row">
    <div class="tabs"><a href="{{ $viewUrl('list') }}" class="{{ $view === 'list' ? 'on' : '' }}">{!! admin_icon('list', 14) !!} List</a><a href="{{ $viewUrl('board') }}" class="{{ $view === 'board' ? 'on' : '' }}">{!! admin_icon('columns', 14) !!} Board</a></div>
    <a class="btn g" href="/admin/leads/export?{{ http_build_query(request()->except('page', 'view')) }}">{!! admin_icon('download', 15) !!} Export CSV</a>
    @if($me->allows('inbox_settings'))<a class="btn g" href="/admin/inbox-settings">{!! admin_icon('sliders', 15) !!} Spam & alerts</a>@endif
  </div>
</div>

<div class="ltabs">
  <a href="{{ $tab('') }}" class="{{ $status === '' && ! request('due') ? 'on' : '' }}">All<small>{{ $active }}</small></a>
  @foreach(L::STAGES as $k => $m)<a href="{{ $tab($k) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $m['label'] }}<small>{{ $counts[$k] ?? 0 }}</small></a>@endforeach
  <a href="{{ $tab('spam') }}" class="{{ $status === 'spam' ? 'on' : '' }}">Spam<small>{{ $counts['spam'] ?? 0 }}</small></a>
  @if($due)<a href="{{ $tab('', ['due' => 1]) }}" class="due {{ request('due') ? 'on' : '' }}">{!! admin_icon('clock', 13) !!} Follow-ups due<small>{{ $due }}</small></a>@endif
</div>

<form method="get" class="row" style="margin-bottom:14px">
  <input type="hidden" name="status" value="{{ $status }}"><input type="hidden" name="view" value="{{ $view }}">
  <input class="in" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Search name, email, phone, message…" style="min-width:230px">
  <select name="form" class="in" onchange="this.form.submit()"><option value="">All forms</option>@foreach($forms as $fm)<option value="{{ $fm->id }}" @selected(($f['form'] ?? '') == $fm->id)>{{ $fm->name }}</option>@endforeach</select>
  <select name="source" class="in" onchange="this.form.submit()"><option value="">Any source</option>@foreach($sources as $s)<option @selected(($f['source'] ?? '') === $s)>{{ $s }}</option>@endforeach</select>
  <select name="assigned" class="in" onchange="this.form.submit()"><option value="">Anyone</option><option value="me" @selected(($f['assigned'] ?? '') === 'me')>Assigned to me</option><option value="none" @selected(($f['assigned'] ?? '') === 'none')>Unassigned</option>@foreach($admins as $a)<option value="{{ $a->id }}" @selected(($f['assigned'] ?? '') == $a->id)>{{ $a->name }}</option>@endforeach</select>
  <input class="in" type="date" name="from" value="{{ $f['from'] ?? '' }}" title="From date"><input class="in" type="date" name="to" value="{{ $f['to'] ?? '' }}" title="To date">
  <button class="btn">Filter</button>
  @if(array_filter(\Illuminate\Support\Arr::except($f, ['status'])))<a class="btn g" href="/admin/leads?status={{ $status }}&view={{ $view }}">Clear</a>@endif
</form>

@if($view === 'list')
  <form method="post" action="/admin/leads/bulk" id="bulkform">@csrf
    <div class="bulkbar" id="bulkbar">
      <b><span id="bulkn">0</span> selected</b>
      <select name="action" class="in" id="bulkact" required>
        <option value="">Choose action…</option>
        <optgroup label="Set status">@foreach(L::STAGES as $k => $m)<option value="status:{{ $k }}">→ {{ $m['label'] }}</option>@endforeach<option value="status:spam">→ Spam</option></optgroup>
        <optgroup label="Assign to"><option value="assign:none">Nobody</option>@foreach($admins as $a)<option value="assign:{{ $a->id }}">{{ $a->name }}</option>@endforeach</optgroup>
        <option value="export">Export selected (CSV)</option>
        @if($me->isSuper())<option value="delete">Delete permanently</option>@endif
      </select>
      <button class="btn s" id="bulkgo">Apply</button>
    </div>
    <div class="tscroll"><table>
      <tr><th style="width:34px"><input type="checkbox" id="all"></th><th>Lead</th><th>Form</th><th>Source</th><th>Status</th><th>Assigned</th><th>Follow-up</th><th>Received</th><th></th></tr>
      @forelse($items as $l)
        <tr class="{{ $l->status === 'new' && ! $l->seen_at ? 'unseen' : '' }}">
          <td><input type="checkbox" name="ids[]" value="{{ $l->id }}" class="pick"></td>
          <td>
            <a class="lname" href="/admin/leads/{{ $l->id }}">{{ $l->displayName() }}</a>@if($l->duplicates)<span class="pill info" title="Sent the form again {{ $l->duplicates }}×" style="margin-left:6px">+{{ $l->duplicates }}</span>@endif
            <div class="muted">{{ collect([$l->email, $l->phone])->filter()->implode(' · ') ?: '—' }}</div>
            @if($l->service)<div class="muted">{{ \Illuminate\Support\Str::limit($l->service, 50) }}</div>@endif
            @if($l->status === 'spam' && $l->spam_reason)<div class="muted" style="color:var(--err)">{{ $l->spam_reason }}</div>@endif
          </td>
          <td class="muted">{{ $l->form?->name ?? '—' }}</td>
          <td class="muted">{{ $l->source ?: '—' }}@if($l->medium)<div>{{ $l->medium }}</div>@endif</td>
          <td><span class="pill {{ $l->statusColor() }}">{{ $l->statusLabel() }}</span>@if($l->payment_status)<br><span class="pill {{ $l->payment_status === 'paid' ? 'ok' : ($l->payment_status === 'pending' ? 'warn' : 'err') }}" style="margin-top:4px">{{ $l->payment_status === 'paid' ? 'Paid' : ucfirst($l->payment_status) }}</span>@endif</td>
          <td class="muted">{{ $l->assignee?->name ?? '—' }}</td>
          <td class="muted" style="white-space:nowrap">@if($l->follow_up_at)<span style="{{ $l->follow_up_at->isPast() && ! in_array($l->status, ['converted','closed','unqualified','spam']) ? 'color:var(--warn);font-weight:700' : '' }}">{{ $l->follow_up_at->format('d M, H:i') }}</span>@else — @endif</td>
          <td class="muted" style="white-space:nowrap" title="{{ $l->created_at }}">{{ $l->created_at->diffForHumans() }}</td>
          <td style="white-space:nowrap">@include('admin.leads._quick', ['l' => $l])</td>
        </tr>
      @empty
        <tr><td colspan="9" class="empty">No leads here yet.</td></tr>
      @endforelse
    </table></div>
  </form>
  {{ $items->links() }}
@else
  <div class="board" id="board">
    @foreach(L::STAGES as $k => $m)
      <div class="col" data-status="{{ $k }}">
        <h3><span>{{ $m['label'] }}</span><span class="pill {{ $m['color'] }}" data-count>{{ $cols[$k]->count() }}</span></h3>
        @foreach($cols[$k] as $l)
          <div class="card-l" draggable="true" data-id="{{ $l->id }}">
            <div class="t"><a class="lname" href="/admin/leads/{{ $l->id }}">{{ $l->displayName() }}</a>@if($l->status === 'new' && ! $l->seen_at)<span class="pill info">new</span>@endif</div>
            @if($l->service)<small>{{ \Illuminate\Support\Str::limit($l->service, 40) }}</small><br>@endif
            <small>{{ $l->form?->name }} · {{ $l->created_at->diffForHumans() }}</small>
            @if($l->follow_up_at && $l->follow_up_at->isPast() && ! in_array($l->status, ['converted','closed','unqualified']))<div style="color:var(--warn);font-size:12px;font-weight:700;margin-top:3px">Follow-up due</div>@endif
            <div style="margin-top:7px">@include('admin.leads._quick', ['l' => $l])</div>
          </div>
        @endforeach
        @if($cols[$k]->isEmpty())<div class="empty-col">Drop leads here</div>@endif
      </div>
    @endforeach
  </div>
  <p class="muted" style="margin-top:8px">Drag a card to another column to change its status.</p>
@endif
@endsection

@push('scripts')
<script>
(function(){
  var csrf = document.querySelector('meta[name=csrf-token]').content;
  // ---- bulk selection ----
  var all = document.getElementById('all'), bar = document.getElementById('bulkbar');
  if (all && bar) {
    var picks = function(){ return [].slice.call(document.querySelectorAll('.pick')); };
    var upd = function(){ var n = picks().filter(function(c){return c.checked}).length; document.getElementById('bulkn').textContent = n; bar.classList.toggle('on', n > 0); };
    all.addEventListener('change', function(){ picks().forEach(function(c){ c.checked = all.checked }); upd(); });
    document.addEventListener('change', function(e){ if (e.target.classList.contains('pick')) upd(); });
    document.getElementById('bulkform').addEventListener('submit', function(e){
      var v = document.getElementById('bulkact').value;
      if (!v) { e.preventDefault(); return; }
      if (v === 'delete' && !confirm('Delete the selected leads permanently?')) e.preventDefault();
    });
  }
  // ---- board drag & drop ----
  var board = document.getElementById('board');
  if (board) {
    var dragged = null;
    board.addEventListener('dragstart', function(e){ var c = e.target.closest('.card-l'); if (!c) return; dragged = c; c.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id); });
    board.addEventListener('dragend', function(){ if (dragged) dragged.classList.remove('drag'); dragged = null; board.querySelectorAll('.col').forEach(function(c){ c.classList.remove('over') }); });
    board.addEventListener('dragover', function(e){ var col = e.target.closest('.col'); if (col && dragged) { e.preventDefault(); board.querySelectorAll('.col').forEach(function(c){ c.classList.toggle('over', c === col) }); } });
    board.addEventListener('drop', function(e){
      var col = e.target.closest('.col'); if (!col || !dragged) return; e.preventDefault();
      var from = dragged.closest('.col'); if (from === col) return;
      var card = dragged, prevParent = from;
      var empty = col.querySelector('.empty-col'); if (empty) empty.remove();
      col.insertBefore(card, col.querySelector('.card-l'));
      var recount = function(){ board.querySelectorAll('.col').forEach(function(c){ var n = c.querySelectorAll('.card-l').length; c.querySelector('[data-count]').textContent = n; }); };
      recount();
      fetch('/admin/leads/' + card.dataset.id, { method: 'PUT', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ status: col.dataset.status }) })
        .then(function(r){ if (!r.ok) throw 0; window.toast && toast('Moved to ' + col.querySelector('h3 span').textContent); })
        .catch(function(){ prevParent.insertBefore(card, prevParent.querySelector('.card-l')); recount(); window.toast && toast('Could not move the lead', 'err'); });
    });
  }
})();
</script>
@endpush
