@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
@php
    $h = (int) now()->format('G');
    $hello = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
    $delta = $prev > 0 ? round(($total - $prev) / $prev * 100) : null;
    $max = max(3, (int) $series->max('count'));
    $W = 720; $H = 196; $padL = 30; $padB = 24; $padT = 10; $bw = ($W - $padL) / 30; $ch = $H - $padB - $padT;
    $fmt = fn ($b) => $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(0, round($b / 1024)).' KB';
    $formMax = max(1, (int) $byForm->max('submissions_count'));
@endphp

<div class="pagehead">
  <div><h1>{{ $hello }}, {{ explode(' ', auth()->user()->name)[0] }} 👋</h1><p class="sub">{{ now()->format('l, d F Y') }} — here is how your site is doing.</p></div>
</div>

@php $u = auth()->user(); @endphp
<div class="qa">
  @if($u->allows('leads'))<a href="/admin/leads">{!! admin_icon('mail', 16) !!} Leads @if($leads && $leads['unseen'])<span class="badge">{{ $leads['unseen'] }}</span>@endif</a>@endif
  @if($u->allows('editor'))<a href="/admin/editor">{!! admin_icon('brush', 16) !!} Edit site visually</a>@endif
  @if($u->allows('content'))<a href="/admin/posts/create">{!! admin_icon('pen', 16) !!} New post</a>@endif
  @if($u->allows('media'))<a href="/admin/media">{!! admin_icon('upload', 16) !!} Upload media</a>@endif
  <a href="/" target="_blank">{!! admin_icon('external', 16) !!} View site</a>
</div>

<div class="grid g4" style="margin-bottom:16px">
  @if($leads)
  <a class="stat" href="/admin/leads"><div class="l">{!! admin_icon('mail', 16) !!} Leads · 30 days</div><b>{{ $total }}</b>
    <small>@if($delta === null){{ $total ? 'No data for the previous 30 days' : 'No leads yet' }}@else<span class="{{ $delta >= 0 ? 'up' : 'down' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}%</span> vs previous 30 days @endif</small></a>
  <a class="stat" href="/admin/leads?status=new"><div class="l">{!! admin_icon('clock', 16) !!} Waiting for you</div><b>{{ $leads['unseen'] }}</b><small>{{ $today }} new today · {{ $leads['converted'] }} converted</small></a>
  @endif
  <div class="stat"><div class="l">{!! admin_icon('book', 16) !!} Published content</div><b>{{ $content->sum('published') }}</b><small>{{ $content->sum('drafts') }} draft(s) waiting</small></div>
  @if($u->allows('media'))<a class="stat" href="/admin/media"><div class="l">{!! admin_icon('image', 16) !!} Media files</div><b>{{ $media['count'] }}</b><small>{{ $fmt($media['size']) }} · {{ $media['unused'] }} unused</small></a>@endif
</div>

@if($leads)
<div class="grid g2" style="margin-bottom:16px">
  <div class="box" style="margin:0">
    <h2>Pipeline <span class="muted" style="font-weight:400">· leads from the last 30 days</span></h2>
    @php($fmax = max(1, (int) $leads['funnel']->max('count')))
    @foreach($leads['funnel'] as $st)
      <div class="hbar"><a href="/admin/leads?status={{ strtolower($st['label']) }}" style="color:inherit;text-decoration:none">{{ $st['label'] }}</a><b>{{ $st['count'] }}</b><div class="t"><i style="width:{{ round($st['count'] / $fmax * 100) }}%"></i></div></div>
    @endforeach
    <p class="muted" style="margin:10px 0 0">
      @if($leads['response'] !== null)Average first reply: <b>{{ $leads['response'] < 60 ? $leads['response'].' min' : round($leads['response'] / 60, 1).' h' }}</b> ·@endif
      <a href="/admin/leads?status=spam">{{ $leads['spam'] }} spam blocked</a>
    </p>
  </div>
  <div class="box" style="margin:0">
    <h2>Follow-ups due</h2>
    @forelse($leads['due'] as $d)
      <div class="hbar" style="display:flex;justify-content:space-between;gap:10px"><a href="/admin/leads/{{ $d->id }}" style="color:inherit;text-decoration:none"><b>{{ $d->displayName() }}</b></a><span class="muted" style="white-space:nowrap">{{ $d->follow_up_at->diffForHumans() }}</span></div>
    @empty
      <p class="muted">Nothing is waiting — set a reminder on a lead to see it here.</p>
    @endforelse
    @if($leads['sources']->isNotEmpty())
      <h2 style="margin-top:16px">Where leads come from</h2>
      @foreach($leads['sources'] as $src => $cnt)<div class="hbar" style="display:flex;justify-content:space-between"><span>{{ $src }}</span><b>{{ $cnt }}</b></div>@endforeach
    @endif
  </div>
</div>

<div class="grid g2" style="margin-bottom:16px">
  <div class="box" style="margin:0">
    <h2>Leads per day <span class="muted" style="font-weight:400">· last 30 days</span></h2>
    <svg class="chart" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Form submissions per day for the last 30 days">
      @foreach([0, .5, 1] as $t)
        @php($y = $padT + $ch * (1 - $t))
        <line class="gl" x1="{{ $padL }}" x2="{{ $W }}" y1="{{ $y }}" y2="{{ $y }}"/>
        <text x="0" y="{{ $y + 4 }}">{{ round($max * $t) }}</text>
      @endforeach
      @foreach($series as $i => $d)
        @php($bh = $d['count'] ? max(3, $d['count'] / $max * $ch) : 2)
        <rect class="bar {{ $d['count'] ? '' : 'z' }}" x="{{ round($padL + $i * $bw + ($bw - 16) / 2, 1) }}" y="{{ round($padT + $ch - $bh, 1) }}" width="16" height="{{ round($bh, 1) }}" rx="3"><title>{{ $d['date']->format('D, d M') }}: {{ $d['count'] }}</title></rect>
        @if($i % 5 === 0 || $i === 29)<text x="{{ round($padL + $i * $bw + $bw / 2, 1) }}" y="{{ $H - 6 }}" text-anchor="{{ $i === 29 ? 'end' : 'middle' }}">{{ $d['date']->format('d M') }}</text>@endif
      @endforeach
    </svg>
  </div>
  <div class="box" style="margin:0">
    <h2>By form <span class="muted" style="font-weight:400">· 30 days</span></h2>
    @forelse($byForm as $f)
      <div class="hbar"><a href="/admin/leads?form={{ $f->id }}" style="color:inherit;text-decoration:none">{{ $f->name }}</a><b>{{ $f->submissions_count }}</b><div class="t"><i style="width:{{ round($f->submissions_count / $formMax * 100) }}%"></i></div></div>
    @empty
      <p class="muted">No forms yet.</p>
    @endforelse
  </div>
</div>
@endif

<div class="grid g2" style="margin-bottom:16px">
  @if($leads)
  <div>
    <h2>Latest leads</h2>
    <div class="tscroll"><table><tr><th>Lead</th><th>Form</th><th>When</th></tr>
    @forelse($latest as $s)<tr><td><a href="/admin/leads/{{ $s->id }}"><b>{{ $s->displayName() }}</b></a><div class="muted">{{ \Illuminate\Support\Str::limit($s->service ?: ($s->email ?: $s->phone), 40) }}</div></td><td class="muted">{{ $s->form?->name }}</td><td class="muted" style="white-space:nowrap">{{ $s->created_at->diffForHumans() }}</td></tr>
    @empty<tr><td colspan="3" class="muted">No leads yet — they will appear here as soon as someone fills a form.</td></tr>@endforelse
    </table></div>
  </div>
  @endif
  <div class="box" style="margin:0;align-self:start">
    <h2>Site health</h2>
    <ul class="health">
      @foreach($health as $it)
        <li class="{{ $it['level'] }}">{!! admin_icon($it['level'] === 'ok' ? 'check' : ($it['level'] === 'warn' ? 'alert' : 'search'), 14) !!}
          <span>@if($it['href'])<a href="{{ $it['href'] }}">{{ $it['text'] }}</a>@else{{ $it['text'] }}@endif</span></li>
      @endforeach
    </ul>
  </div>
</div>

<div class="grid g3">
  <div class="box" style="margin:0"><h2>Content</h2>
    <ul class="clist">@foreach($content as $c)<li><a href="{{ $c['href'] }}">{{ $c['label'] }}</a><span><span class="pill ok">{{ $c['published'] }} live</span> @if($c['scheduled'])<span class="pill info">{{ $c['scheduled'] }} scheduled</span>@endif @if($c['drafts'])<span class="pill warn">{{ $c['drafts'] }} draft</span>@endif</span></li>@endforeach</ul></div>
  <div class="box" style="margin:0"><h2>Recent page edits</h2>
    <ul class="clist">@forelse($edits as $e)<li><span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $e->key }}">{{ \Illuminate\Support\Str::limit(strip_tags((string) $e->value) ?: $e->key, 34) }}</span><span class="muted" style="white-space:nowrap">{{ $e->updated_at->diffForHumans(null, true, true) }}</span></li>@empty<li class="muted">Nothing edited yet.</li>@endforelse</ul></div>
  <div class="box" style="margin:0"><h2>Tips</h2>
    <p class="muted" style="margin:0 0 8px">Press <code>Ctrl K</code> to search anywhere in the admin.</p>
    <p class="muted" style="margin:0 0 8px">Open <a href="/admin/editor">Visual Editor</a> to change colors, text and images by clicking on the page.</p>
    <p class="muted" style="margin:0">Put a form anywhere with <code>[form contact]</code>.</p></div>
</div>
@endsection
