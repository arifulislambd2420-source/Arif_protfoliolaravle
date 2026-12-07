@extends('admin.layout')
@section('title', 'Media Library')
@section('content')
@php
    $fmtSize = fn ($b) => $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(0, round($b / 1024)).' KB';
    $tabs = ['all' => ['All', $stats['total']], 'photo' => ['Photos', $stats['photo']], 'video' => ['Videos', $stats['video']], 'logo' => ['Logos', $stats['logo']], 'unused' => ['Unused', $stats['unused']]];
@endphp
<div class="pagehead">
  <div><h1>Media Library</h1><p class="sub">Every image, logo and video used on the site. Uploads from any form or the Visual Editor land here automatically.</p></div>
  <div class="mstats">
    <span class="pill info">{{ $stats['total'] }} files</span><span class="pill">{{ $fmtSize($stats['size']) }}</span>
    <span class="pill ok">{{ $stats['used'] }} in use</span><span class="pill {{ $stats['unused'] ? 'warn' : '' }}">{{ $stats['unused'] }} unused</span>
  </div>
</div>

<div class="box" style="padding:14px">
  <div class="drop" id="drop" tabindex="0">
    {!! admin_icon('upload') !!}
    <b>Drop files here or click to upload</b>
    <span class="muted">Images: JPG, PNG, WebP, GIF, SVG up to 5 MB (big JPG/PNG are auto-converted to WebP) · Videos: MP4, WebM up to 100 MB · 20 files at once</span>
    <input type="file" id="file" multiple accept="image/*,video/mp4,video/webm" hidden>
  </div>
  <div class="prog" id="prog"><i></i></div>
  <div class="row" style="margin-top:12px;justify-content:space-between">
    <form class="row" id="linkform" style="flex:1;min-width:260px">
      <input class="in" name="url" placeholder="Add by link — image, .mp4, YouTube or Vimeo (https only)" style="flex:1;min-width:200px" required>
      <button class="btn g">{!! admin_icon('link', 15) !!} Add link</button>
    </form>
    <div class="row">
      <label class="row muted" style="gap:6px"><input type="checkbox" id="aslogo"> Save uploads as logos</label>
      <form method="post" action="/admin/media/scan">@csrf<button class="btn g s" title="Add files already in storage/app/public/uploads">Scan uploads folder</button></form>
    </div>
  </div>
</div>

<div class="mtool">
  <div class="tabs">
    @foreach($tabs as $k => $t)<a href="/admin/media?type={{ $k }}{{ $q ? '&q='.urlencode($q) : '' }}" class="{{ $type === $k ? 'on' : '' }}">{{ $t[0] }}<small>{{ $t[1] }}</small></a>@endforeach
  </div>
  <form method="get" class="row"><input type="hidden" name="type" value="{{ $type }}"><input class="in" name="q" value="{{ $q }}" placeholder="Search name or alt text…"><button class="btn g">Search</button></form>
</div>

<form id="bulk" method="post" action="/admin/media/bulk-delete" class="row" style="margin-bottom:12px" data-confirm="Delete the selected files permanently?">
  @csrf
  <label class="row muted" style="gap:6px"><input type="checkbox" id="selall"> Select all on this page</label>
  <span id="selcount" class="muted"></span>
  <button class="btn r s" id="delsel" disabled>{!! admin_icon('trash', 14) !!} Delete selected</button>
  <span id="idbox"></span>
</form>

@if($items->count())
<div class="mgrid" id="mgrid">
  @foreach($items as $m)
    @php($use = $usage[$m->id] ?? [])
    <div class="mcard" data-id="{{ $m->id }}" data-json="{{ json_encode(array_merge($m->toCard(), ['used' => $use])) }}">
      <label class="chk" title="Select"><input type="checkbox" class="sel" value="{{ $m->id }}"></label>
      <div class="thumb" data-open>
        @if($m->type === 'video')
          @if($m->external || str_contains($m->url, 'embed') ) <div class="vid">{!! admin_icon('video') !!}<small>Video link</small></div>
          @else <video src="{{ $m->url }}#t=0.5" preload="metadata" muted></video> @endif
        @else
          <img src="{{ $m->url }}" alt="{{ $m->alt ?: $m->name }}" loading="lazy">
        @endif
        <span class="tag">{{ $m->type }}</span>
      </div>
      <div class="meta"><b title="{{ $m->name }}">{{ $m->name }}</b><small>{{ $m->width ? $m->width.'×'.$m->height.' · ' : '' }}{{ $m->human_size }}</small></div>
      <div class="foot">
        <span class="pill {{ $use ? 'ok' : '' }}" title="{{ implode("\n", $use) }}">{{ $use ? 'Used in '.count($use) : 'Unused' }}</span>
        <button type="button" class="sbtn" data-copy title="Copy link">{!! admin_icon('copy', 14) !!}</button>
        <button type="button" class="sbtn" data-open title="Edit">{!! admin_icon('edit', 14) !!}</button>
      </div>
    </div>
  @endforeach
</div>
{{ $items->links() }}
@else
  <div class="box empty">{!! admin_icon('image', 34) !!}<p>{{ ($q || $type !== 'all') ? 'No files match this filter.' : 'No files yet — drop some above to get started.' }}</p></div>
@endif

@if($stats['unused'] > 0)
  <form method="post" action="/admin/media/bulk-delete" style="margin-top:14px" data-confirm="Delete all {{ $stats['unused'] }} unused file(s) permanently? Files that are in use will not be touched.">
    @csrf<input type="hidden" name="unused" value="1"><button class="btn g s">{!! admin_icon('trash', 14) !!} Delete all {{ $stats['unused'] }} unused file(s)</button>
  </form>
@endif

<div class="modal" id="mm"><div class="mbox">
  <div class="mhead"><span id="mm-title">Edit file</span><button class="ib" type="button" id="mm-x" aria-label="Close">{!! admin_icon('x', 16) !!}</button></div>
  <div class="mbody">
    <div><div class="mprev" id="mm-prev"></div>
      <div class="row" style="margin-top:10px"><button class="btn g s" type="button" id="mm-copy">{!! admin_icon('copy', 14) !!} Copy link</button><a class="btn g s" id="mm-open" target="_blank" href="#">{!! admin_icon('external', 14) !!} Open</a></div>
      <p class="muted" id="mm-info" style="margin:10px 0 0"></p></div>
    <div>
      <label class="f">Name<input id="mm-name" maxlength="120"></label>
      <label class="f">Alt text <span class="muted">(for accessibility & SEO)</span><input id="mm-alt" maxlength="255"></label>
      <label class="f">Type<select id="mm-type"><option value="photo">Photo</option><option value="logo">Logo</option><option value="video">Video</option></select></label>
      <div><b>Used in</b><div id="mm-use" class="muted"></div></div>
      <div class="row" style="margin-top:18px;justify-content:space-between"><button class="btn r s" type="button" id="mm-del">{!! admin_icon('trash', 14) !!} Delete</button><button class="btn" type="button" id="mm-save">Save</button></div>
    </div>
  </div>
</div></div>
@endsection

@push('scripts')
<script>
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var drop = $('#drop'), file = $('#file'), prog = $('#prog'), cur = null;

  // ----- upload -----
  function upload(files) {
    if (!files.length) return;
    var fd = new FormData(); [].forEach.call(files, function (f) { fd.append('files[]', f); });
    if ($('#aslogo').checked) fd.append('as_logo', '1');
    var x = new XMLHttpRequest(); x.open('POST', '/admin/media');
    x.setRequestHeader('X-CSRF-TOKEN', csrf()); x.setRequestHeader('Accept', 'application/json');
    prog.style.display = 'block';
    x.upload.onprogress = function (e) { if (e.lengthComputable) $('i', prog).style.width = (e.loaded / e.total * 100) + '%'; };
    x.onload = function () {
      prog.style.display = 'none'; var j = {}; try { j = JSON.parse(x.responseText); } catch (e) {}
      (j.errors || []).forEach(function (m) { toast(m, 'err'); });
      if (j.uploaded && j.uploaded.length) { toast(j.uploaded.length + ' file(s) uploaded'); setTimeout(function () { location.href = '/admin/media'; }, 700); }
      else if (!j.errors) toast('Upload failed', 'err');
    };
    x.onerror = function () { prog.style.display = 'none'; toast('Upload failed', 'err'); };
    x.send(fd);
  }
  drop.onclick = function () { file.click(); };
  drop.onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } };
  file.onchange = function () { upload(file.files); file.value = ''; };
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { upload(e.dataTransfer.files); });
  window.addEventListener('paste', function (e) { if (e.clipboardData && e.clipboardData.files.length && !/INPUT|TEXTAREA/.test(e.target.tagName)) upload(e.clipboardData.files); });

  $('#linkform').onsubmit = function (e) {
    e.preventDefault();
    fetch('/admin/media/link', {method: 'POST', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({url: this.url.value})})
      .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
      .then(function (r) { if (!r.ok) return toast(r.j.error || (r.j.errors && Object.values(r.j.errors)[0][0]) || 'Could not add link', 'err'); toast('Link added'); setTimeout(function () { location.href = '/admin/media'; }, 600); });
  };

  // ----- selection -----
  var sels = function () { return $$('.sel').filter(function (c) { return c.checked; }); };
  function updSel() {
    var n = sels().length; $('#selcount').textContent = n ? n + ' selected' : ''; $('#delsel').disabled = !n;
    $$('.mcard').forEach(function (c) { c.classList.toggle('picked', $('.sel', c).checked); });
    $('#idbox').innerHTML = sels().map(function (c) { return '<input type="hidden" name="ids[]" value="' + c.value + '">'; }).join('');
  }
  document.addEventListener('change', function (e) { if (e.target.classList.contains('sel')) updSel(); });
  $('#selall') && ($('#selall').onchange = function () { var v = this.checked; $$('.sel').forEach(function (c) { c.checked = v; }); updSel(); });

  // ----- copy + modal -----
  function abs(u) { return /^https?:/.test(u) ? u : location.origin + u; }
  function copy(text) { (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { toast('Link copied'); }).catch(function () { prompt('Copy this link:', text); }); }
  var mm = $('#mm');
  function open(card) {
    var d = JSON.parse(card.dataset.json); cur = {card: card, d: d};
    $('#mm-name').value = d.name; $('#mm-alt').value = d.alt || ''; $('#mm-type').value = d.type;
    $('#mm-open').href = d.url; $('#mm-info').textContent = (d.w ? d.w + '×' + d.h + ' · ' : '') + d.size + (d.external ? ' · external link' : '');
    var p = $('#mm-prev');
    p.innerHTML = d.type === 'video'
      ? (d.external && /embed|player/.test(d.url) ? '<iframe src="' + d.url + '" width="340" height="220" allowfullscreen></iframe>' : '<video src="' + d.url + '" controls style="max-width:100%"></video>')
      : '<img src="' + d.url + '" alt="">';
    var u = $('#mm-use'); u.innerHTML = '';
    if (!d.used.length) u.textContent = 'Not used anywhere — safe to delete.';
    else { var ul = document.createElement('ul'); ul.className = 'uselist'; d.used.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); }); u.appendChild(ul); }
    mm.classList.add('open');
  }
  function close() { mm.classList.remove('open'); cur = null; $('#mm-prev').innerHTML = ''; }
  $('#mm-x').onclick = close; mm.addEventListener('mousedown', function (e) { if (e.target === mm) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mm.classList.contains('open')) close(); });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('.mcard'); if (!c) return;
    if (e.target.closest('[data-copy]')) return copy(abs(JSON.parse(c.dataset.json).url));
    if (e.target.closest('[data-open]')) open(c);
  });
  $('#mm-copy').onclick = function () { if (cur) copy(abs(cur.d.url)); };
  $('#mm-save').onclick = function () {
    if (!cur) return;
    fetch('/admin/media/' + cur.d.id, {method: 'PUT', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({name: $('#mm-name').value, alt: $('#mm-alt').value, type: $('#mm-type').value})})
      .then(function (r) { if (!r.ok) throw r; return r.json(); }).then(function () { toast('Saved'); setTimeout(function () { location.reload(); }, 500); })
      .catch(function () { toast('Could not save', 'err'); });
  };
  $('#mm-del').onclick = function () {
    if (!cur) return; var n = cur.d.used.length;
    if (!confirm(n ? 'This file is used in ' + n + ' place(s). Deleting it will leave broken images. Delete anyway?' : 'Delete this file permanently?')) return;
    fetch('/admin/media/' + cur.d.id, {method: 'DELETE', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json'}})
      .then(function (r) { if (!r.ok) throw r; toast('Deleted'); setTimeout(function () { location.reload(); }, 500); })
      .catch(function () { toast('Could not delete', 'err'); });
  };
})();
</script>
@endpush
