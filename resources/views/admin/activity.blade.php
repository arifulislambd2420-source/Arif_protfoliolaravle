@extends('admin.layout')
@section('title', 'Activity log')
@php
    use App\Http\Controllers\Admin\ActivityController as AC;
    $fmt = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'yes' : 'no') : ($v === null || $v === '' ? '∅' : (string) $v));
@endphp
@section('content')
<div class="pagehead"><div><h1>Activity log</h1><p class="sub">Who did what, and what changed. Entries are kept for 180 days.</p></div></div>

<form method="get" class="row" style="margin-bottom:16px">
  <select name="user" class="in" onchange="this.form.submit()"><option value="">Everyone</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(($f['user'] ?? '') == $u->id)>{{ $u->name }}</option>@endforeach</select>
  <select name="group" class="in" onchange="this.form.submit()"><option value="">All areas</option>@foreach($groups as $k => $l)<option value="{{ $k }}" @selected(($f['group'] ?? '') === $k)>{{ $l }}</option>@endforeach</select>
  <input class="in" type="date" name="from" value="{{ $f['from'] ?? '' }}" title="From">
  <input class="in" type="date" name="to" value="{{ $f['to'] ?? '' }}" title="To">
  <input class="in" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Search subject, IP…" style="min-width:200px">
  <button class="btn">Filter</button>
  @if(array_filter($f))<a class="btn g" href="/admin/activity">Clear</a>@endif
</form>

<div class="tscroll"><table>
  <tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr>
  @forelse($items as $a)
    <tr>
      <td class="muted" style="white-space:nowrap" title="{{ $a->created_at }}">{{ $a->created_at->diffForHumans() }}<div>{{ $a->created_at->format('d M, H:i') }}</div></td>
      <td>{{ $a->user_name ?: '—' }}<div class="muted">{{ $a->ip }}</div></td>
      <td><b>{{ AC::label($a->action) }}</b>@if($a->subject)<div class="muted" style="word-break:break-word">{{ $a->subject }}</div>@endif</td>
      <td>
        @if($a->details)
          @foreach($a->details as $k => $d)
            @if(is_array($d) && array_key_exists('old', $d) && array_key_exists('new', $d))
              <div style="font-size:13px"><span class="muted">{{ str_replace('_', ' ', $k) }}:</span>
                <del style="color:var(--err);background:var(--err-soft);padding:0 4px;border-radius:4px">{{ \Illuminate\Support\Str::limit($fmt($d['old']), 90) }}</del>
                → <ins style="color:var(--ok);background:var(--ok-soft);padding:0 4px;border-radius:4px;text-decoration:none">{{ \Illuminate\Support\Str::limit($fmt($d['new']), 90) }}</ins></div>
            @else
              <div style="font-size:13px"><span class="muted">{{ str_replace('_', ' ', $k) }}:</span> {{ \Illuminate\Support\Str::limit($fmt($d), 140) }}</div>
            @endif
          @endforeach
        @else<span class="muted">—</span>@endif
      </td>
    </tr>
  @empty
    <tr><td colspan="4" class="empty">Nothing logged for these filters.</td></tr>
  @endforelse
</table></div>
{{ $items->links() }}
@endsection
