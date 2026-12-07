@extends('admin.layout')
@section('title', 'Import')
@section('content')
@php $sample = array_slice($rows, 0, 5); @endphp
<div class="pagehead"><div><h1>Import {{ strtolower($def['label']) }}</h1><p class="sub"><code>{{ $name }}</code> · {{ number_format(count($rows)) }} rows · {{ count($headers) }} columns</p></div><a class="btn g" href="/admin/import">← Start over</a></div>

<form method="post" action="/admin/import/run">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <div class="grid g2" style="align-items:start">
    <div class="box">
      <h2>2. Match the columns</h2>
      <p class="muted" style="margin-top:0">For each item on the left, pick the column of your file that holds it. Leave it empty to skip.</p>
      <table>
        @foreach($def['fields'] as $field => [$label, $required])
          <tr>
            <td style="width:42%"><b>{{ $label }}</b>@if($required) <span class="muted" title="Required">*</span>@endif</td>
            <td>
              <select class="in" name="map[{{ $field }}]" style="margin-top:0">
                <option value="">— skip —</option>
                @foreach($headers as $h)<option value="{{ $h }}" @selected(old("map.$field", $map[$field] ?? '') === $h)>{{ $h }}</option>@endforeach
              </select>
            </td>
          </tr>
        @endforeach
      </table>
      @if($type === 'leads')<p class="muted" style="margin-bottom:0">Columns you do not match are still kept inside each lead's details.</p>@endif
    </div>

    <div class="box">
      <h2>3. Options</h2>
      @if($type !== 'leads')
        <label class="f">Add them as
          <select name="status">
            <option value="draft" @selected(old('status', 'draft') === 'draft')>Drafts — I will review and publish (safest)</option>
            <option value="published" @selected(old('status') === 'published')>Published right away</option>
            @if(isset($def['fields']['status']))<option value="file" @selected(old('status') === 'file')>Use the Status column of my file</option>@endif
          </select>
        </label>
      @else
        <label class="f">Put leads in this form
          <select name="form_id">@foreach($forms as $f)<option value="{{ $f->id }}" @selected((int) old('form_id') === $f->id)>{{ $f->name }}</option>@endforeach</select>
        </label>
      @endif
      <label class="ck" style="margin:8px 0"><input type="checkbox" name="skip_existing" value="1" checked style="width:auto;margin:0"> <span>Skip what is already here <span class="muted">({{ $type === 'leads' ? 'same email/phone and date' : ($type === 'videos' ? 'same YouTube link' : 'same address or title') }})</span></span></label>
      <p class="muted">Up to 5,000 rows are imported in one go. If anything goes wrong in the middle, nothing is half-saved for the rows that failed — they are listed afterwards.</p>
      <button class="btn">Import {{ number_format(count($rows)) }} rows</button>
    </div>
  </div>
</form>

<div class="box">
  <h2>First rows of your file</h2>
  <div class="tscroll"><table>
    <tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
    @foreach($sample as $r)<tr>@foreach($headers as $h)<td class="muted" style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $r[$h] ?? '' }}">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($r[$h] ?? '')), 70) }}</td>@endforeach</tr>@endforeach
  </table></div>
</div>
@endsection
