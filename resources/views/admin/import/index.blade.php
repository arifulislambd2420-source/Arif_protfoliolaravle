@extends('admin.layout')
@section('title', 'Import')
@section('content')
@php $res = session('result'); $links = ['posts' => '/admin/posts', 'courses' => '/admin/courses', 'videos' => '/admin/videos', 'leads' => '/admin/leads']; @endphp
<div class="pagehead"><div><h1>Import</h1><p class="sub">Bring posts, courses, videos and leads from your old website. Export them from the old site as a CSV or JSON file, then upload that file here.</p></div></div>

@if($res)
<div class="box" style="border-color:var(--ok)">
  <h2>Import finished — {{ $res['label'] }}</h2>
  <p style="margin-top:0"><b>{{ $res['created'] }}</b> added · <b>{{ $res['skipped'] }}</b> skipped (already here) · <b>{{ $res['failed'] }}</b> could not be imported <span class="muted">— from {{ $res['file'] }}, {{ $res['total'] }} rows</span></p>
  @if($res['errors'])<ul class="muted" style="margin:0 0 10px 18px">@foreach($res['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
  @if($res['draft'] && $res['created'])<p class="muted">They were added as <b>drafts</b>, so nothing is public yet. Open the list, check them, then publish.</p>@endif
  <a class="btn" href="{{ $links[$res['type']] }}">Open {{ $res['label'] }}</a>
</div>
@endif

<div class="grid g2" style="align-items:start">
  <div class="box">
    <h2>1. Choose a file</h2>
    <form method="post" action="/admin/import/check" enctype="multipart/form-data">@csrf
      <label class="f">What are you importing?
        <select name="type">@foreach($types as $k => $t)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $t['label'] }}</option>@endforeach</select>
      </label>
      <label class="f">File (.csv or .json, up to 10 MB)
        <input type="file" name="file" accept=".csv,.json,.tsv,.txt" required>
      </label>
      <p class="muted">You will see the first rows and choose which column goes where before anything is saved.</p>
      <button class="btn">Check file</button>
    </form>
  </div>
  <div class="box">
    <h2>Need an example?</h2>
    <p style="margin-top:0" class="muted">Download a sample to see the column names. Your own file can use other names too — you match them on the next screen.</p>
    <p style="margin-bottom:0">
      @foreach($types as $k => $t)<a class="btn g s" href="/admin/import/sample/{{ $k }}">{{ $t['label'] }}.csv</a> @endforeach
    </p>
  </div>
</div>

<div class="box">
  <h2>How it works</h2>
  <ul style="margin:0 0 0 18px">
    <li>Posts, courses and videos are added as <b>drafts</b> by default, so nothing goes live by accident.</li>
    <li>Items that already exist (same address or title) are skipped, so you can safely run it twice.</li>
    <li>Page content is cleaned: scripts and unsafe code are removed; normal text, images, links and YouTube/Vimeo videos stay.</li>
    <li>Pictures stay as links to the old site. Use <i>Media → Library</i> afterwards if you want local copies.</li>
    <li>Imported leads keep every column from your file, are marked as read, and never trigger email/WhatsApp alerts.</li>
    <li>Made a mistake? <a href="/admin/backup">Create a backup</a> first, and restore it to undo.</li>
  </ul>
</div>
@endsection
