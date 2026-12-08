@php
    $mods = old($name, is_array($item->curriculum ?? null) ? $item->curriculum : []);
    $mods = is_array($mods) ? array_values($mods) : [];
    $types = ['video' => 'Video (YouTube / link)', 'document' => 'Document / file', 'text' => 'Text', 'link' => 'Link'];
@endphp
<div class="f cur" id="cur">
  <b>Course content <span class="muted" style="font-weight:400">· modules and lessons</span></b>
  <p class="muted" style="margin:4px 0 8px">Make as many modules as you like. Each lesson can be a video, a document, some text, or a link. Tick “free preview” on lessons everyone may open; if you set an Access code below, the other lessons stay locked until the student enters it.</p>
  <div id="cur-mods">
    @foreach($mods as $mi => $m)
      @include('admin.curriculum-module', ['name' => $name, 'mi' => $mi, 'm' => $m, 'types' => $types])
    @endforeach
  </div>
  <button type="button" class="btn g s" onclick="curAddMod()">+ Add module</button>
  <template id="cur-mod-t">@include('admin.curriculum-module', ['name' => $name, 'mi' => '__M__', 'm' => ['title' => '', 'description' => '', 'lessons' => []], 'types' => $types])</template>
  <template id="cur-les-t">@include('admin.curriculum-lesson', ['name' => $name, 'mi' => '__M__', 'li' => '__L__', 'l' => [], 'types' => $types])</template>
</div>
<style>
.cur-mod{border:1px solid var(--line,#e2e8f0);border-radius:12px;padding:12px;margin:10px 0;background:#f8fafc}
.cur-mod>.row{align-items:center;gap:8px}
.cur-les{border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin:8px 0;background:#fff}
.cur-les .row{gap:8px;margin-bottom:6px;flex-wrap:wrap}
.cur-les textarea{width:100%}
</style>
<script>
(function () {
  var n = 5000;
  window.curAddMod = function () {
    document.getElementById('cur-mods').insertAdjacentHTML('beforeend', document.getElementById('cur-mod-t').innerHTML.replaceAll('__M__', n++));
  };
  window.curAddLesson = function (btn) {
    var mod = btn.closest('.cur-mod'), mi = mod.getAttribute('data-mi');
    mod.querySelector('.cur-lessons').insertAdjacentHTML('beforeend', document.getElementById('cur-les-t').innerHTML.replaceAll('__M__', mi).replaceAll('__L__', n++));
  };
  window.curType = function (sel) {
    var box = sel.closest('.cur-les'), t = sel.value;
    box.querySelector('.cur-url').style.display = t === 'text' ? 'none' : '';
    box.querySelector('.cur-file').style.display = t === 'document' || t === 'video' ? '' : 'none';
    box.querySelector('.cur-body').style.display = t === 'text' ? '' : 'none';
  };
  document.querySelectorAll('#cur .cur-les select.cur-t').forEach(curType);
  document.getElementById('cur-mods').addEventListener('change', function (e) { if (e.target.classList.contains('cur-t')) curType(e.target); });
})();
</script>
