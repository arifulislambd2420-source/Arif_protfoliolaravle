@extends('admin.layout')
@section('title', 'Restore')
@section('content')
@php
    $labels = ['settings' => 'Settings', 'contents' => 'Edited page texts', 'posts' => 'Blog posts', 'courses' => 'Courses', 'videos' => 'Videos', 'forms' => 'Forms', 'redirects' => 'Redirects', 'blocklist' => 'Blocklist entries', 'media' => 'Media library records', 'form_submissions' => 'Leads', 'lead_notes' => 'Lead notes'];
    $inc = $m['includes'] ?? [];
@endphp
<div class="pagehead"><div><h1>Restore from a backup</h1><p class="sub"><code>{{ $name }}</code> · {{ round($size / 1024) }} KB</p></div><a class="btn g" href="/admin/backup">← Back</a></div>

<div class="grid g2" style="align-items:start">
  <div class="box">
    <h2>What is inside</h2>
    <p class="muted" style="margin-top:0">Made {{ \Illuminate\Support\Carbon::parse($m['created_at'] ?? now())->format('d M Y, H:i') }}@if(! empty($m['site'])) on <b>{{ $m['site'] }}</b>@endif</p>
    <table>
      @foreach($m['tables'] as $t => $n)<tr><td>{{ $labels[$t] ?? $t }}</td><td style="text-align:right"><b>{{ number_format($n) }}</b></td></tr>@endforeach
      <tr><td>Uploaded files</td><td style="text-align:right"><b>{{ number_format($m['files'] ?? 0) }}</b></td></tr>
    </table>
    <p class="muted" style="margin-bottom:0">API tokens and passwords: {{ ! empty($inc['secrets']) ? 'included' : 'not included — the ones saved on this site stay as they are' }}.</p>
  </div>
  <div class="box" style="border-color:var(--warn)">
    <h2>Replace this site's content</h2>
    <p style="margin-top:0">This <b>replaces</b> the current pages' texts, design edits, posts, courses, videos, forms, redirects, blocklist and settings with the ones in the backup. Admin accounts are not touched.</p>
    <p class="muted">Before anything changes, a safety copy of the site as it is now is saved automatically — you can restore that copy to undo this. If anything goes wrong while restoring, the database stays exactly as it was.</p>
    <form method="post" action="/admin/backup/restore/{{ $name }}">@csrf
      @if(! empty($inc['leads']))<label class="ck" style="margin:6px 0"><input type="checkbox" name="leads" value="1" style="width:auto;margin:0"> <span>Also replace leads and notes <span class="muted">(your current leads are deleted)</span></span></label>@endif
      @if(! empty($inc['media']))<label class="ck" style="margin:6px 0"><input type="checkbox" name="files" value="1" checked style="width:auto;margin:0"> <span>Also put back the uploaded pictures and videos</span></label>@endif
      <label class="f" style="margin-top:12px">Type <b>RESTORE</b> to confirm<input name="confirm" autocomplete="off" required placeholder="RESTORE"></label>
      <button class="btn r">Restore now</button>
    </form>
  </div>
</div>
@endsection
