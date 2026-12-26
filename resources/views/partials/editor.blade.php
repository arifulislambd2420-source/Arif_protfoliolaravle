<div id="cms-bar">
  <button type="button" id="cms-toggle">✎ Edit page</button>
  <a href="/admin/editor?path={{ '/'.ltrim(request()->path(), '/') }}">🎨 Visual editor</a>
  <a href="/admin">Admin</a><a href="/admin/settings">Settings</a>
  <span class="msg" id="cms-msg"></span>
</div>
<link rel="stylesheet" href="/css/media-picker.css?v={{ filemtime(public_path('css/media-picker.css')) }}">
<script src="/js/media-picker.js?v={{ filemtime(public_path('js/media-picker.js')) }}" defer></script>
<script src="/js/editor.js?v={{ filemtime(public_path('js/editor.js')) }}" defer></script>
