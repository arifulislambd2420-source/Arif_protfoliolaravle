<div class="cur-mod" data-mi="{{ $mi }}">
  <div class="row">
    <input name="{{ $name }}[{{ $mi }}][title]" value="{{ $m['title'] ?? '' }}" placeholder="Module title (e.g. Module 1 — Getting started)" style="flex:1;font-weight:700">
    <button type="button" class="btn r s" onclick="if(confirm('Remove this module and its lessons?'))this.closest('.cur-mod').remove()" title="Remove module">✕</button>
  </div>
  <input name="{{ $name }}[{{ $mi }}][description]" value="{{ $m['description'] ?? '' }}" placeholder="Short description (optional)" style="width:100%;margin:6px 0">
  <div class="cur-lessons">
    @foreach(array_values($m['lessons'] ?? []) as $li => $l)
      @include('admin.curriculum-lesson', ['name' => $name, 'mi' => $mi, 'li' => $li, 'l' => $l, 'types' => $types])
    @endforeach
  </div>
  <button type="button" class="btn g s" onclick="curAddLesson(this)">+ Add lesson</button>
</div>
