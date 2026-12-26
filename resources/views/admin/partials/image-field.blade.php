{{-- One picture setting: media library, upload from the computer, or an image address. $name = setting key. --}}
@php
    $current = (string) setting($name, '');
    $url = (string) old($name.'_url', $current);
@endphp
<div class="f imgfield">
  <div><b>{{ $label }}</b> @isset($hint)<span class="muted">{{ $hint }}</span>@endisset</div>
  <img id="{{ $name }}_url_prev" src="{{ $url }}" alt="" @if($url === '') style="display:none" @endif>
  <div class="row" style="gap:10px;flex-wrap:wrap;align-items:center">
    <button type="button" class="btn g s" data-pick="{{ $name }}_url">{!! admin_icon('image', 15) !!} Choose from library</button>
    <span class="muted">or upload:</span><input type="file" name="{{ $name }}" accept="image/*" style="max-width:100%">
  </div>
  <input class="in" id="{{ $name }}_url" name="{{ $name }}_url" value="{{ $url }}" maxlength="1000" data-image-url placeholder="…or paste an image address (https://…)">
  @if($current !== '')<label class="ck muted"><input type="checkbox" id="{{ $name }}_url_remove" name="{{ $name }}_remove" value="1"> Remove</label>@endif
</div>
