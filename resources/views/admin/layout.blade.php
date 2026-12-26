<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') — Admin</title>
@include('partials.favicon')
<script>try{document.documentElement.dataset.theme=localStorage.adminTheme||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}catch(e){}</script>
<link rel="stylesheet" href="/css/admin.css?v={{ filemtime(public_path('css/admin.css')) }}">
<link rel="stylesheet" href="/css/media-picker.css?v={{ filemtime(public_path('css/media-picker.css')) }}">
@stack('head')
</head>
@php
    $user = auth()->user();
    $can = fn ($href) => \App\Http\Middleware\AdminAccess::permits($user, $href);
    // hide what this admin's role can't open, and groups that end up empty
    $menu = collect(config('admin_menu'))->map(function ($g) use ($can) {
        $g['items'] = array_values(array_filter($g['items'], fn ($i) => $can($i[1])));
        return $g;
    })->filter(fn ($g) => $g['items'])->values()->all();
    $newLeads = $can('/admin/leads') ? \App\Models\FormSubmission::where('status', 'new')->whereNull('seen_at')->count() : 0;
    $openReq = $can('/admin/requests') ? \App\Models\FormSubmission::whereIn('fulfil_status', ['pending'])->where('status', '!=', 'spam')->count() : 0;
    $unreadChats = $can('/admin/chats') ? \Illuminate\Support\Facades\DB::table('chat_messages')->where('role', 'user')->whereNull('seen_at')->distinct()->count('session_id') : 0;
    $commands = $can('/admin') ? [['Dashboard', '/admin', 'home', 'Go to']] : [];
    foreach ($menu as $g) { foreach ($g['items'] as $i) { $commands[] = [$i[0], $i[1], $i[2], $g['label']]; } }
    $commands[] = ['My account', '/admin/account', 'user', 'Go to'];
    foreach ([['New blog post', '/admin/posts/create', 'pen'], ['New course', '/admin/courses/create', 'book'], ['New video', '/admin/videos/create', 'video'], ['New form', '/admin/forms/create', 'form'], ['Upload media', '/admin/media', 'upload'], ['View website', '/', 'globe']] as $a) { if ($a[1] === '/' || $can($a[1])) { $commands[] = [$a[0], $a[1], $a[2], 'Action']; } }
@endphp
<body>
<div id="adm">
  <aside id="side">
    <a class="brand" href="/admin"><i>{!! admin_icon('layers', 18) !!}</i> {{ setting('site_name', 'Ariful CMS') }}</a>
    <nav>
      @if($can('/admin'))<a class="nav-a {{ request()->is('admin') ? 'on' : '' }}" href="/admin">{!! admin_icon('home') !!} Dashboard</a>@endif
      @foreach($menu as $gi => $g)
        @php($open = collect($g['items'])->contains(fn ($i) => request()->is(...$i[3])))
        <div class="grp" data-g="{{ $g['label'] }}" data-open="{{ $open ? 1 : 0 }}">
          <button type="button">{!! admin_icon($g['icon'], 15) !!}<span>{{ $g['label'] }}</span><span class="chev">{!! admin_icon('chevron', 14) !!}</span></button>
          <div class="items">
            @foreach($g['items'] as $i)
              <a class="nav-a {{ request()->is(...$i[3]) ? 'on' : '' }}" href="{{ $i[1] }}">{!! admin_icon($i[2]) !!} {{ $i[0] }}@if($i[1] === '/admin/leads' && $newLeads)<span class="badge" title="New, not opened yet">{{ $newLeads }}</span>@endif @if($i[1] === '/admin/requests' && $openReq)<span class="badge" title="Pending requests">{{ $openReq }}</span>@endif @if($i[1] === '/admin/chats' && $unreadChats)<span class="badge" title="Chats with unread messages">{{ $unreadChats }}</span>@endif</a>
            @endforeach
          </div>
        </div>
      @endforeach
    </nav>
    <div class="foot">
      <a class="who" href="/admin/account" style="text-decoration:none" title="My account & security"><i>{{ $user->initials() }}</i><span>{{ $user->name }}<small>{{ $user->roleLabel() }} @unless($user->hasTwoFactor()) · 2-step off @endunless</small></span></a>
      <form method="post" action="/admin/logout" style="margin-top:12px">@csrf<button class="btn g s" style="width:100%;justify-content:center">{!! admin_icon('logout', 15) !!} Log out</button></form>
    </div>
  </aside>
  <div id="scrim"></div>
  <div id="mainwrap">
    <header id="topbar">
      <button class="ib" id="burger" type="button" aria-label="Menu">{!! admin_icon('menu') !!}</button>
      <div class="ttl">@yield('title')</div>
      <button class="searchbtn" id="palbtn" type="button">{!! admin_icon('search', 16) !!}<span>Search or jump to…</span><kbd>Ctrl K</kbd></button>
      @if($user->allows('leads'))
      <div class="bellwrap" id="bellwrap">
        <button class="ib" id="bellbtn" type="button" title="New leads & follow-ups" aria-label="Notifications">{!! admin_icon('bell') !!}<span id="bdot" style="display:none"></span></button>
        <div class="bellmenu" id="bellmenu"><div class="bh">Notifications</div><div id="bellitems"><div class="bnone">Loading…</div></div><a class="bf" href="/admin/leads">Open leads →</a></div>
      </div>
      @endif
      <button class="ib" id="themebtn" type="button" title="Dark / light" aria-label="Toggle theme">{!! admin_icon('moon') !!}</button>
      <a class="ib" href="/" target="_blank" title="View website">{!! admin_icon('external') !!}</a>
    </header>
    <main id="main">@yield('content')</main>
  </div>
</div>

<div id="pal" aria-hidden="true"><div class="pbox">
  <input id="pin" type="text" placeholder="Search pages, posts, courses, media… or type a command" autocomplete="off">
  <div id="pres"></div>
  <div class="phint"><span>↑↓ navigate</span><span>↵ open</span><span>Esc close</span></div>
</div></div>
<div id="toasts"></div>

<script>
window.ADMIN = {
  commands: @json($commands),
  icons: {@foreach(['home','pen','book','video','form','upload','globe','inbox','mail','brush','file','image','megaphone','sliders','search','user','users','shield','activity','chat','check'] as $n)"{{ $n }}": {!! json_encode(admin_icon($n, 16)) !!},@endforeach},
  flash: @json(['ok' => session('ok'), 'err' => session('err') ?: ($errors->any() ? $errors->first() : null)])
};
</script>
<script src="/js/admin.js?v={{ filemtime(public_path('js/admin.js')) }}"></script>
<script src="/js/media-picker.js?v={{ filemtime(public_path('js/media-picker.js')) }}"></script>
@stack('scripts')
</body>
</html>
