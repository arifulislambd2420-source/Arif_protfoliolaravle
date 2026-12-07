<form method="post" action="{{ route('form.submit', $form->slug) }}" class="cms-form" data-event="{{ $form->track_event }}">
  @csrf
  <input type="hidden" name="_event_id" value="">
  <input type="hidden" name="_ts" value="{{ \App\Services\SpamFilter::stamp() }}">
  <input type="text" name="website_hp" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
  @foreach($form->fields ?? [] as $f)
    @php($n = $f['name'])
    @php($req = !empty($f['required']))
    @php($opts = array_filter(array_map('trim', explode(',', $f['options'] ?? ''))))
    <label class="cms-field">
      <span>{{ $f['label'] }}@if($req) *@endif</span>
      @switch($f['type'] ?? 'text')
        @case('textarea')<textarea name="{{ $n }}" rows="4" placeholder="{{ $f['placeholder'] ?? '' }}" @required($req)>{{ old($n) }}</textarea>@break
        @case('select')<select name="{{ $n }}" @required($req)><option value="">—</option>@foreach($opts as $o)<option @selected(old($n)==$o)>{{ $o }}</option>@endforeach</select>@break
        @case('radio')<span class="cms-opts">@foreach($opts as $o)<label><input type="radio" name="{{ $n }}" value="{{ $o }}" @checked(old($n)==$o) @required($req)> {{ $o }}</label>@endforeach</span>@break
        @case('checkbox')<span class="cms-opts">@foreach($opts as $o)<label><input type="checkbox" name="{{ $n }}[]" value="{{ $o }}"> {{ $o }}</label>@endforeach</span>@break
        @default<input type="{{ in_array($f['type'] ?? 'text', ['email','tel','number','date','url']) ? $f['type'] : 'text' }}" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $f['placeholder'] ?? '' }}" @required($req)>
      @endswitch
      @error($n)<small class="cms-err">{{ $message }}</small>@enderror
    </label>
  @endforeach
  <button class="btn btn-p" type="submit">{{ $form->button_text ?: 'Submit' }}</button>
</form>
