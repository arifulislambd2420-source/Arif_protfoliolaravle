@extends('admin.layout')
@section('title', 'Backup')
@section('content')
@php $fmt = fn ($b) => $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB'; @endphp
<div class="pagehead"><div><h1>Backup &amp; restore</h1><p class="sub">Keep a safe copy of your pages, posts, courses, forms, settings and pictures — and put it back if something goes wrong.</p></div></div>

<div class="grid g2" style="align-items:start">
  <div class="box">
    <h2>Make a backup</h2>
    <form method="post" action="/admin/backup">@csrf
      <label class="ck" style="margin:6px 0"><input type="checkbox" name="media" value="1" checked style="width:auto;margin:0"> <span>Uploaded pictures and videos <span class="muted">({{ $media }} in the library)</span></span></label>
      <label class="ck" style="margin:6px 0"><input type="checkbox" name="leads" value="1" checked style="width:auto;margin:0"> <span>Leads and notes <span class="muted">({{ $leads }} leads — they contain personal data)</span></span></label>
      <label class="ck" style="margin:6px 0"><input type="checkbox" name="secrets" value="1" style="width:auto;margin:0"> <span>API tokens and passwords from Settings <span class="muted">(Meta token, GA4 secret, webhook secret — keep the file private if you tick this)</span></span></label>
      <p class="muted">Always included: page texts, design edits, posts, courses, videos, forms, redirects, blocklist and settings. Admin accounts are never included.</p>
      <button class="btn">{!! admin_icon('download', 15) !!} Create backup</button>
    </form>
  </div>
  <div class="box">
    <h2>Restore from a file</h2>
    <p class="muted" style="margin-top:0">Upload a backup made by this CMS (on this site or another one). You will see what is inside and confirm before anything changes.</p>
    <form method="post" action="/admin/backup/upload" enctype="multipart/form-data">@csrf
      <input type="file" name="backup" accept=".zip" required>
      <p class="muted">Up to {{ $uploadMax }} (your server's limit).</p>
      <button class="btn g">Upload and check</button>
    </form>
  </div>
</div>

<div class="box">
  <h2>Saved on this server</h2>
  <div class="tscroll"><table>
    <tr><th>File</th><th>Kind</th><th>Size</th><th>Made</th><th></th></tr>
    @forelse($backups as $b)
      <tr>
        <td><code>{{ $b['name'] }}</code></td>
        <td>@if($b['kind'] === 'safety copy')<span class="pill warn" title="Made automatically just before a restore">safety copy</span>@elseif($b['kind'] === 'uploaded')<span class="pill info">uploaded</span>@else<span class="pill ok">backup</span>@endif</td>
        <td class="muted">{{ $fmt($b['size']) }}</td>
        <td class="muted" style="white-space:nowrap" title="{{ $b['at']->format('d M Y, H:i') }}">{{ $b['at']->diffForHumans() }}</td>
        <td style="text-align:right;white-space:nowrap">
          <a class="btn g s" href="/admin/backup/download/{{ $b['name'] }}">Download</a>
          <a class="btn g s" href="/admin/backup/restore/{{ $b['name'] }}">Restore…</a>
          <form method="post" action="/admin/backup/{{ $b['name'] }}" style="display:inline" data-confirm="Delete {{ $b['name'] }}?">@csrf @method('DELETE')<button class="btn g s" title="Delete">{!! admin_icon('trash', 14) !!}</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">No backups yet. Create your first one above.</td></tr>
    @endforelse
  </table></div>
  <p class="muted" style="margin-bottom:0">The newest 15 backups are kept; older ones are removed automatically. Download a copy and store it away from this computer — a backup on the same disk does not protect you from a broken disk.</p>
</div>

<div class="box">
  <h2>Automatic backups</h2>
  <p style="margin-top:0">To back up by itself, schedule this command (Windows Task Scheduler or a server cron) to run daily or weekly:</p>
  <p><code>php artisan cms:backup</code></p>
  <p class="muted" style="margin-bottom:0">Options: <code>--keep=10</code> how many to keep · <code>--no-leads</code> · <code>--no-media</code> · <code>--secrets</code>. It is also registered to run weekly when your server's scheduler (<code>php artisan schedule:run</code> every minute) is on.</p>
</div>
<div class="box">
  <h2>After a deploy</h2>
  <p class="muted" style="margin-top:-6px">Run this once after new code has been put on the server. It adds any new database tables or columns (nothing is deleted or changed), links the uploads folder if needed and clears the caches. Take a backup first if you like.</p>
  <form method="post" action="/admin/backup/finish-deploy">@csrf<button class="btn" type="submit">Run after-deploy steps</button></form>
</div>
@endsection
