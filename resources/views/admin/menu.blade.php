@extends('admin.layout')
@section('title', 'Menu & pages')
@push('head')
<style>
.mnu li{display:grid;grid-template-columns:34px 1fr auto auto auto;gap:12px;align-items:center;padding:11px 4px;border-bottom:1px solid var(--line);list-style:none}
.mnu li:last-child{border:0}.mnu{margin:0;padding:0}
.mnu .no{width:28px;height:28px;border-radius:8px;background:var(--soft);display:grid;place-items:center;font-weight:700;font-size:13px;color:var(--muted)}
.mnu .nm{font-weight:700}.mnu .nm small{display:block;color:var(--muted);font-weight:500}
.mnu li.dim .nm{opacity:.5}
.ck{display:flex;gap:7px;align-items:center;font-weight:600;font-size:13.5px;white-space:nowrap}.ck input{width:auto;margin:0}
.mv{display:flex;gap:4px}
.mnu .hset{grid-column:2/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px 14px;background:var(--soft);border-radius:12px;padding:12px 14px}
.mnu .hset .f{margin:0}.mnu .hset .wide{grid-column:1/-1}.mnu li.dim .hset{opacity:.55}
@media(max-width:700px){.mnu li{grid-template-columns:30px 1fr;row-gap:8px}.mnu li>*:nth-child(n+3){grid-column:2}}
</style>
@endpush
@section('content')
<div class="pagehead"><div><h1>Menu &amp; pages</h1><p class="sub">Order and hide the pages in your top menu, switch a page off, and choose what appears on the home page.</p></div></div>
<form method="post" action="/admin/menu">@csrf
<div class="box" style="max-width:900px">
  <h2>Top menu</h2>
  <p class="muted" style="margin-top:-6px"><b>Show in menu</b>: the link appears in the menu. <b>Page on</b>: turn it off and visitors get "page not found" (you can still open it while logged in). The menu names and links are still edited in the Visual Editor.</p>
  <ul class="mnu" id="mp">
    @foreach($ids as $id)
      @php($label = $items[$id][0])
      @php($tk = $items[$id][1])
      @php($canOff = (bool) $items[$id][3])
      @php($shown = ! in_array($id, $cfg['hide'], true))
      <li data-id="{{ $id }}" class="{{ ($shown && ! in_array($id, $cfg['off'], true)) ? '' : 'dim' }}">
        <span class="no"></span>
        <div class="nm">{{ $tk ? strip_tags(cms($tk, $label)) : cms('layout.nav.'.$id, $label) }}<small>{{ $label }}@if($id === 'h4') · the home page can not be switched off @endif</small></div>
        <input type="hidden" name="order[]" value="{{ $id }}">
        <label class="ck"><input type="checkbox" name="show[]" value="{{ $id }}" @checked($shown)> Show in menu</label>
        @if($canOff)<label class="ck"><input type="checkbox" name="off[]" value="{{ $id }}" @checked(in_array($id, $cfg['off'], true))> Switch page off</label>@else<span></span>@endif
        <span class="mv"><button type="button" class="btn g s" data-mv="-1" title="Move up">↑</button><button type="button" class="btn g s" data-mv="1" title="Move down">↓</button></span>
      </li>
    @endforeach
  </ul>
</div>


<div class="box" style="max-width:900px">
  <h2>Home page sections</h2>
  <p class="muted" style="margin-top:-6px">The home page is a stack of blocks. Move them up or down, switch any block off, and add blocks that list what you add under <b>Content</b> (services, projects, case studies, reviews, products, blog, courses, videos). A list block shows the items where you ticked <b>“Show on the home page”</b>, or simply your newest ones. Blocks marked <span class="pill info">your items</span> start switched off, so the home page looks exactly as before until you turn one on.</p>
  <ul class="mnu" id="hp">
    @foreach($homeIds as $id)
      @php($isBlock = \App\Services\Home::isBlock($id))
      @php($t = $isBlock ? substr($id, 2) : null)
      @php($on = \App\Services\Home::enabled($id))
      @php($meta = $t ? \App\Services\Catalog::TYPES[$t] : null)
      @php($b = $t ? \App\Services\Home::block($t) : null)
      @php($raw = $t ? ($homeCfg['blocks'][$t] ?? []) : [])
      <li data-id="{{ $id }}" class="{{ $on ? '' : 'dim' }}">
        <span class="no"></span>
        <div class="nm">
          @if($isBlock){{ $meta['label'] }} <span class="pill info">your items</span><small>Lists what you add under Content → {{ $meta['label'] }} · {{ $homeCounts[$t]['picked'] }} ticked for home · {{ $homeCounts[$t]['live'] }} live</small>
          @else{{ \App\Services\Home::STATIC[$id] }}<small>Designed section · its texts are edited in the Visual Editor</small>@endif
        </div>
        <input type="hidden" name="home_order[]" value="{{ $id }}">
        <label class="ck"><input type="checkbox" name="home_show[]" value="{{ $id }}" @checked($on)> Show on home</label>
        <span></span>
        <span class="mv"><button type="button" class="btn g s" data-mv="-1" title="Move up">↑</button><button type="button" class="btn g s" data-mv="1" title="Move down">↓</button></span>
        @if($isBlock)
        <div class="hset">
          <label class="f">Which items
            <select name="home_blocks[{{ $t }}][mode]"><option value="picked" @selected($b['mode'] === 'picked')>Only items I ticked for home</option><option value="latest" @selected($b['mode'] === 'latest')>My newest items</option></select></label>
          <label class="f">How many<input type="number" min="1" max="24" name="home_blocks[{{ $t }}][count]" value="{{ $b['count'] }}"></label>
          <label class="f">Small heading<input name="home_blocks[{{ $t }}][eyebrow]" value="{{ $raw['eyebrow'] ?? '' }}" placeholder="{{ $meta['eyebrow'] }}" maxlength="80"></label>
          <label class="f">Heading<input name="home_blocks[{{ $t }}][title]" value="{{ $raw['title'] ?? '' }}" placeholder="{{ $meta['title'] }}" maxlength="120"></label>
          <label class="f wide">Sentence under the heading<input name="home_blocks[{{ $t }}][lead]" value="{{ $raw['lead'] ?? '' }}" placeholder="{{ $meta['lead'] }}" maxlength="200"></label>
          <label class="ck"><input type="checkbox" name="home_blocks[{{ $t }}][all]" value="1" @checked($b['all'])> Show the “{{ $meta['more'] }}” button</label>
        </div>
        @endif
      </li>
    @endforeach
  </ul>
</div>

<div class="box" style="max-width:900px">
  <h2>Designed sample content on each page</h2>
  <p class="muted" style="margin-top:-6px">Your own items (added under Content) show first on these pages. The designed sample list that came with the site stays below them until you hide it here. Hiding it does not delete it; tick the box again to bring it back.</p>
  @foreach(\App\Services\Catalog::PAGES as $t)
    <label class="ck" style="margin:8px 0;white-space:normal"><input type="checkbox" name="orig_off[]" value="{{ $t }}" @checked(\App\Services\Catalog::originalOff($t))>
      <span>Hide the designed sample list on the <b>{{ \App\Services\Catalog::TYPES[$t]['label'] }}</b> page <span class="muted" style="font-weight:500">· {{ $homeCounts[$t]['live'] }} of your own live item(s) there</span></span></label>
  @endforeach
</div>
<div class="box" style="max-width:900px">
  <h2>Contact banner headline (“Have a Project in Mind?”)</h2>
  <p class="muted" style="margin-top:-6px">The colourful banner near the bottom of the home page changes colour all the time. Add more headlines here and the headline changes with the colour: it fades out, the next one fades in. The headline you edit in the Visual Editor stays the first one. Leave the box empty to keep a single headline.</p>
  <label class="f">More headlines <span class="muted" style="font-weight:400">· one per line, up to 9</span>
    <textarea name="cta_texts" rows="5" placeholder="Ready to grow your business?&#10;Let's fix your tracking&#10;Let's talk about your next campaign">{{ setting('cta_texts') }}</textarea></label>
  <label class="f" style="max-width:260px">Seconds each headline stays <span class="muted" style="font-weight:400">· 3 to 30</span><input type="number" min="3" max="30" name="cta_interval" value="{{ \App\Services\Home::ctaSeconds() }}"></label>
</div>
<div class="box" style="max-width:900px">
  <h2>Social launcher</h2>
  <p class="muted" style="margin-top:-6px">A small spinning round button on your website. When a visitor hovers (or taps) it, your social media icons fan out. The links come from your footer icons and Settings → SEO → social profiles. An icon with no link is not shown.</p>
  <label class="ck" style="margin-bottom:12px"><input type="checkbox" name="social_launcher" value="1" @checked((int) setting('social_launcher', 1) === 1)> Show the social launcher</label>
  <label class="f" style="max-width:260px">Side of the screen
    <select name="social_launcher_side"><option value="left" @selected(setting('social_launcher_side') !== 'right')>Left (above the back-to-top button)</option><option value="right" @selected(setting('social_launcher_side') === 'right')>Right (above the chat bubble)</option></select></label>
</div>
<div class="row"><button class="btn" type="submit">Save</button><a class="btn g" href="/" target="_blank">View website</a></div>
</form>
@endsection
@push('scripts')
<script>
(function () {
  document.querySelectorAll('ul.mnu').forEach(function (ul) {
    function number() { ul.querySelectorAll(':scope > li').forEach(function (li, i) { li.querySelector('.no').textContent = i + 1; }); }
    ul.addEventListener('click', function (e) {
      var b = e.target.closest('[data-mv]'); if (!b) return;
      var li = b.closest('li'), d = +b.getAttribute('data-mv');
      if (d < 0 && li.previousElementSibling) ul.insertBefore(li, li.previousElementSibling);
      if (d > 0 && li.nextElementSibling) ul.insertBefore(li.nextElementSibling, li);
      number();
    });
    ul.addEventListener('change', function (e) {
      var li = e.target.closest('li'); if (!li || !e.target.matches('input[type=checkbox]')) return;
      var show = li.querySelector('[name="show[]"],[name="home_show[]"]');
      var off = li.querySelector('[name="off[]"]');
      if (show) li.classList.toggle('dim', !show.checked || (off && off.checked));
    });
    number();
  });
})();</script>
@endpush
