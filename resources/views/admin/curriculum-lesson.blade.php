<div class="cur-les">
  <div class="row">
    <select class="cur-t" name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][type]">@foreach($types as $k => $lab)<option value="{{ $k }}" @selected(($l['type'] ?? 'video') === $k)>{{ $lab }}</option>@endforeach</select>
    <input name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][title]" value="{{ $l['title'] ?? '' }}" placeholder="Lesson title" style="flex:1;min-width:180px">
    <input name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][duration]" value="{{ $l['duration'] ?? '' }}" placeholder="10:24" style="width:80px" title="Length (optional)">
    <label class="ck" style="white-space:nowrap"><input type="checkbox" name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][free]" value="1" @checked(! empty($l['free'])) style="width:auto"> free preview</label>
    <button type="button" class="btn r s" onclick="this.closest('.cur-les').remove()" title="Remove lesson">✕</button>
  </div>
  <div class="row cur-url"><input name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][url]" value="{{ $l['url'] ?? '' }}" placeholder="Address — YouTube link, file link, or any https:// link" style="flex:1"></div>
  <div class="row cur-file muted">…or upload a file: <input type="file" name="lesson_file[{{ $mi }}][{{ $li }}]"> <span>(PDF, Word, Excel, PowerPoint, ZIP, image, MP3/MP4 · up to 25 MB)</span></div>
  <div class="cur-body"><textarea name="{{ $name }}[{{ $mi }}][lessons][{{ $li }}][body]" rows="4" placeholder="Lesson text (line breaks are kept)">{{ $l['body'] ?? '' }}</textarea></div>
</div>
