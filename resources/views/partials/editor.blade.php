<div id="cms-bar">
  <button type="button" id="cms-toggle">✎ Edit page</button>
  <a href="/admin/editor?path={{ '/'.ltrim(request()->path(), '/') }}">🎨 Visual editor</a>
  <a href="/admin">Admin</a><a href="/admin/settings">Settings</a>
  <span class="msg" id="cms-msg"></span>
</div>
<input type="file" id="cms-file" accept="image/*" hidden>
<script src="/js/editor.js?v=1" defer></script>
