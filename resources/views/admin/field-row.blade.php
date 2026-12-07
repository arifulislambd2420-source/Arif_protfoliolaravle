<div class="row fr">
  <input name="fields[{{ $i }}][label]" value="{{ $f['label'] ?? '' }}" placeholder="Label" style="flex:2">
  <input name="fields[{{ $i }}][name]" value="{{ $f['name'] ?? '' }}" placeholder="name (auto)" style="flex:1">
  <select name="fields[{{ $i }}][type]">@foreach(['text','email','tel','number','date','url','textarea','select','radio','checkbox'] as $t)<option @selected(($f['type'] ?? 'text')===$t)>{{ $t }}</option>@endforeach</select>
  <input name="fields[{{ $i }}][options]" value="{{ $f['options'] ?? '' }}" placeholder="options" style="flex:1">
  <label><input type="checkbox" name="fields[{{ $i }}][required]" value="1" @checked(!empty($f['required']))> req</label>
  <button type="button" class="btn r s" onclick="this.parentNode.remove()">✕</button>
</div>
