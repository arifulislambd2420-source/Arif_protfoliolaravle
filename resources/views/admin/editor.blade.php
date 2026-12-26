<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Visual Editor — {{ $pages[$path] ?? $path }}</title>
@include('partials.favicon')
<link rel="stylesheet" href="/css/visual-editor.css?v={{ filemtime(public_path('css/visual-editor.css')) }}">
<link rel="stylesheet" href="/css/media-picker.css?v={{ filemtime(public_path('css/media-picker.css')) }}">
</head>
<body>
<div id="ve">
  <header id="ve-top">
    <div class="ve-left">
      <a class="ve-ico" href="/admin" title="Back to admin">←</a>
      <strong>Visual Editor</strong>
      <select id="ve-page" title="Page">
        @php($known = collect($groups)->flatMap(fn ($g) => array_keys($g))->all())
        @foreach($groups as $gl => $items)
          <optgroup label="{{ $gl }}">@foreach($items as $p => $label)<option value="{{ $p }}" @selected($p === $path)>{{ \Illuminate\Support\Str::limit($label, 40) }}</option>@endforeach</optgroup>
        @endforeach
        @unless(in_array($path, $known, true))<option value="{{ $path }}" selected>{{ $path }}</option>@endunless
      </select>
    </div>
    <div class="ve-mid" id="ve-views">
      <button data-w="100%" data-dev="desktop" class="on" title="Desktop">🖥 Desktop</button>
      <button data-w="820px" data-dev="tablet" title="Tablet — styles you change here apply to screens up to {{ $data['breakpoints']['tablet'] }}px">▭ Tablet</button>
      <button data-w="390px" data-dev="mobile" title="Mobile — styles you change here apply to screens up to {{ $data['breakpoints']['mobile'] }}px">▯ Mobile</button>
    </div>
    <div class="ve-right">
      <span id="ve-status">Saved</span>
      <button id="ve-undo" title="Undo (Ctrl+Z)" disabled>↶</button>
      <button id="ve-redo" title="Redo (Ctrl+Y)" disabled>↷</button>
      <a class="ve-link" id="ve-live" href="{{ $path }}" target="_blank">↗ Live</a>
      <button id="ve-save" class="primary" title="Save (Ctrl+S)">Save</button>
    </div>
  </header>

  <div id="ve-body">
    <main id="ve-stage"><iframe id="ve-frame" title="Preview"></iframe></main>

    <aside id="ve-panel">
      <nav id="ve-tabs">
        <button data-tab="props" class="on">Properties</button>
        <button data-tab="code">Code</button>
        <button data-tab="tweaks">Tweaks</button>
        <button data-tab="history">History</button>
      </nav>
      <section class="ve-tab on" id="tab-props"><div id="ve-dev" class="ve-dev" hidden></div><div id="ve-props"></div></section>
      <section class="ve-tab" id="tab-code">
        <div class="ve-sec"><h4>Custom CSS for this page</h4>
          <textarea id="ve-css" spellcheck="false" placeholder=".my-class { color: red; }"></textarea>
        </div>
        <div class="ve-sec"><h4>Changed elements <span id="ve-count"></span></h4><div id="ve-changes"></div></div>
        <div class="ve-sec"><button type="button" class="ve-btn" id="ve-reset-page" style="color:#b91c1c;width:100%">Remove all style changes on this page</button></div>
      </section>
      <section class="ve-tab" id="tab-history">
        <div class="ve-sec"><h4>Earlier saves of this page</h4><div id="ve-versions"></div></div>
      </section>
      <section class="ve-tab" id="tab-tweaks">
        <div class="ve-sec"><h4>Theme colors <small>(whole site)</small></h4><div id="ve-theme"></div></div>
      </section>
    </aside>
  </div>
</div>
<input type="file" id="ve-file" accept="image/*" hidden>
<script>window.VE = @json($data);</script>
<script src="/js/media-picker.js?v={{ filemtime(public_path('js/media-picker.js')) }}"></script>
<script src="/js/visual-editor.js?v={{ filemtime(public_path('js/visual-editor.js')) }}"></script>
</body>
</html>
