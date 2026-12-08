@extends('admin.layout')
@section('title', 'Legal & cookies')
@php $v = fn ($k, $d = '') => old($k, setting($k, $d)); @endphp
@push('head')
<style>
.lg-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px;align-items:start}
@media(max-width:1000px){.lg-grid{grid-template-columns:1fr}}
.ck{display:flex;gap:8px;align-items:center;margin-bottom:12px;font-weight:600}.ck input{width:auto;margin:0}
.lgdoc textarea{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;min-height:220px}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>Legal &amp; cookies</h1><p class="sub">The pop-up new visitors must accept, and your Privacy, Terms and Cookie pages.</p></div>
  <div class="row"><a class="btn g" href="/?cookie_preview=1" target="_blank">Preview the pop-up</a></div>
</div>

<form method="post" action="/admin/legal">@csrf
<div class="lg-grid">
  <div class="box">
    <h2>Cookie pop-up</h2>
    <label class="ck"><input type="checkbox" name="cookie_on" value="1" @checked((int) setting('cookie_on', 1) === 1)> Show the cookie pop-up to new visitors</label>
    <label class="ck"><input type="checkbox" name="cookie_block" value="1" @checked((int) setting('cookie_block', 1) === 1)> Big pop-up in the middle. The site is locked until the visitor clicks the button <span class="muted">(off = small banner at the bottom)</span></label>
    <label class="f">Title<input name="cookie_title" value="{{ $v('cookie_title') }}" maxlength="120" placeholder="We use cookies 🍪"></label>
    <label class="f">Text<textarea name="cookie_text" rows="5" maxlength="1500" placeholder="This website uses cookies to make it work, to understand how it is used and to measure our ads. By clicking &quot;I agree&quot; you accept our cookies, the Privacy Policy and the Terms &amp; Conditions.">{{ $v('cookie_text') }}</textarea></label>
    <label class="f">Button text<input name="cookie_accept" value="{{ $v('cookie_accept') }}" maxlength="40" placeholder="I agree"></label>
    <label class="f">Version <span class="muted">(visitors who accepted an older version see the pop-up again)</span><input name="cookie_version" value="{{ $v('cookie_version', 1) }}" style="max-width:120px"></label>
    <label class="ck"><input type="checkbox" name="cookie_reask" value="1"> Ask everyone again after saving <span class="muted">(use this when you change a policy)</span></label>
    <p class="muted" style="margin:0">The pop-up always links to the three pages on the right. It is not shown to search engine robots, and a visitor is asked once a year.</p>
  </div>

  <div class="box lgdoc">
    <h2>Legal pages</h2>
    <p class="muted" style="margin-top:-6px">Written here, shown at <a href="/privacy-policy" target="_blank">/privacy-policy</a>, <a href="/terms-and-conditions" target="_blank">/terms-and-conditions</a> and <a href="/cookie-policy" target="_blank">/cookie-policy</a> (linked in the footer and in the pop-up). Leave a box empty to keep the starter text. Allowed: headings (h2, h3), paragraphs, lists, links, bold, tables.</p>
    @foreach($docs as $k => $label)
      <label class="f">{{ $label }}
        <textarea name="legal_{{ $k }}_html" id="doc_{{ $k }}" rows="9" placeholder="Empty = the starter text is shown">{{ $v("legal_{$k}_html") }}</textarea></label>
      <div class="row" style="margin:-6px 0 16px"><button type="button" class="btn g s" data-load="{{ $k }}" data-url="{{ ['privacy' => '/privacy-policy', 'terms' => '/terms-and-conditions', 'cookies' => '/cookie-policy'][$k] }}">Load the current text into the box</button><a class="muted" href="{{ ['privacy' => '/privacy-policy', 'terms' => '/terms-and-conditions', 'cookies' => '/cookie-policy'][$k] }}" target="_blank">View page</a></div>
    @endforeach
  </div>
</div>
<div class="row" style="margin-top:4px"><button class="btn" type="submit">Save</button></div>
</form>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-load]').forEach(function (b) {
  b.addEventListener('click', function () {
    var t = document.getElementById('doc_' + b.getAttribute('data-load'));
    if (t.value.trim() && !confirm('Replace what is in the box with the current page text?')) return;
    b.disabled = true;
    fetch(b.getAttribute('data-url'), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) {
      var d = new DOMParser().parseFromString(h, 'text/html'), p = d.querySelector('.prose');
      if (p) t.value = p.innerHTML.trim().replace(/\n{3,}/g, '\n\n');
    }).finally(function () { b.disabled = false; });
  });
});
</script>
@endpush
