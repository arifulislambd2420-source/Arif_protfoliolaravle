@extends('layouts.site')
@section('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/css/account.css?v={{ filemtime(public_path('css/account.css')) }}">
@endsection
@section('content')
@php
    // Both pictures are optional and set in Admin → Settings → General → "Login page".
    $acPhoto = setting('login_photo') ?: cms_img('home.i21');
    $acBg = setting('login_bg');
    $acName = setting('site_name', 'Ariful Islam — Digital Marketer');
    // the platform logos already used on the home page (editable there)
    $acFly = [['home.i1', '#0866ff', 6, 44, 24, 0], ['home.i2', 'linear-gradient(45deg,#f09433,#dc2743,#bc1888)', 22, 36, 29, -5], ['home.i3', '#f00', 38, 50, 34, -9], ['home.i4', '#111', 54, 34, 39, -14], ['home.i5', '#25d366', 70, 42, 44, -18], ['home.i6', '#4285f4', 84, 38, 24, -22]];
@endphp
<div class="ac-bg">
  @if($acBg)<img class="ac-bgimg" src="{{ $acBg }}" alt=""><span class="ac-ov"></span>@else<span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span><span class="blob b4"></span><span class="dots"></span>@endif
  <div class="ac-flies" aria-hidden="true">
    @foreach($acFly as [$k, $bgc, $top, $size, $dur, $delay])<span class="tile" style="top:{{ $top }}%;width:{{ $size }}px;height:{{ $size }}px;background:{{ $bgc }};opacity:{{ $acBg ? .55 : .42 }};animation-duration:{{ $dur }}s;animation-delay:{{ $delay }}s"><img alt="" loading="lazy" src="{{ cms_img($k) }}"></span>@endforeach
  </div>
<section class="ac-auth wrap">
  <div class="ac-card">
    <aside class="ac-side">
      <span class="ac-eyebrow"><i></i> Client portal · Digital marketing</span>
      <h2>@yield('side_title', 'Grow your business with data-driven marketing')</h2>
      <p>@yield('side_text', 'One account for all your courses, digital products and services with '.setting('site_name', 'us').'.')</p>

      <div class="ac-photo">
        <div class="ac-photo-in">
          <img src="{{ $acPhoto }}" alt="{{ $acName }}">
          @if(setting('login_photo'))<div class="ac-cap"><b>{{ $acName }}</b><small>Meta Ads · Google Ads · Tracking</small></div>@endif
        </div>
        <span class="ac-fl f4" aria-hidden="true"><img alt="" src="{{ cms_img('home.i16') }}"></span>
        <span class="ac-fl f5" aria-hidden="true"><img alt="" src="{{ cms_img('home.i19') }}"></span>
        <span class="ac-fl f1" aria-hidden="true"><img alt="" src="{{ cms_img('home.i15') }}"></span>
        <span class="ac-fl f2" aria-hidden="true"><img alt="" src="{{ cms_img('home.i17') }}"></span>
        <span class="ac-fl f3" aria-hidden="true"><img alt="" src="{{ cms_img('home.i18') }}"></span>
        <div class="ac-toasts" aria-hidden="true">
          <div><span style="background:#16a34a">✓</span>New lead received</div>
          <div><span style="background:#2563eb">▲</span>Purchase tracked · GA4</div>
          <div><span style="background:#ea580c">★</span>+1.2k post reach</div>
        </div>
        <div class="ac-dash" aria-hidden="true">
          <div class="ac-dash-h"><span>Campaign performance</span><span>Live</span></div>
          <div class="ac-kpis">
            <div><small>ROAS</small><b>4.8x</b><em>▲ 24%</em></div>
            <div><small>Leads</small><b>312</b><em>▲ 18%</em></div>
            <div><small>Cost / lead</small><b>-38%</b><em>▼ lower</em></div>
          </div>
          <svg class="ac-chart" viewBox="0 0 300 46" preserveAspectRatio="none">
            <defs>
              <linearGradient id="acg" x1="0" x2="1"><stop offset="0" stop-color="#60a5fa"/><stop offset=".6" stop-color="#a78bfa"/><stop offset="1" stop-color="#f472b6"/></linearGradient>
              <linearGradient id="acf" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a78bfa" stop-opacity=".45"/><stop offset="1" stop-color="#a78bfa" stop-opacity="0"/></linearGradient>
            </defs>
            <path class="ar" d="M0 40 C25 36 40 38 60 30 S100 24 125 26 S170 14 195 16 S250 6 300 4 L300 46 L0 46Z"/>
            <path class="ln" d="M0 40 C25 36 40 38 60 30 S100 24 125 26 S170 14 195 16 S250 6 300 4"/>
          </svg>
          <p class="ac-sample">Sample preview</p>
        </div>
      </div>

      <ul class="ac-perks">
        <li><span class="ic">🎓</span><span>Open your video courses any time, on any device</span></li>
        <li><span class="ic">📦</span><span>Find your digital products and downloads in one place</span></li>
        <li><span class="ic">🧾</span><span>Follow every order: pending, in progress, completed</span></li>
        <li><span class="ic">⚡</span><span>Order faster. Your details are filled in for you</span></li>
      </ul>
      <div class="ac-plat" aria-hidden="true"><span>Meta Ads</span><span>Google Ads</span><span>TikTok</span><span>GA4 Tracking</span><span>Websites</span><span>Automation</span></div>
    </aside>
    <div class="ac-main">
      <div class="ac-brand"><span class="ac-mark">{{ mb_strtoupper(mb_substr($acName, 0, 1)) }}</span><div><b>{{ $acName }}</b><small>Client portal</small></div></div>
      @include('account.partials.flash')
      @yield('form')
      <div class="ac-trust">
        <span><svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Secure login</span>
        <span><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg>Your data stays private</span>
      </div>
    </div>
  </div>
</section>
</div>
<script>
document.querySelectorAll('[data-showpw]').forEach(function (b) {
  var box = b.closest('.ac-pw'), i = box && box.querySelector('input');
  if (!i) { return; }
  // the pupil looks along the field while you type
  function look() { var n = Math.min(i.value.length, 14); b.style.setProperty('--lx', (((n / 14) * 2 - 1) * 2.6).toFixed(2) + 'px'); }
  b.addEventListener('click', function () {
    var show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.classList.toggle('on', show); i.classList.toggle('seen', show);
    b.setAttribute('aria-pressed', show ? 'true' : 'false');
    b.setAttribute('aria-label', show ? 'Hide password' : 'Show password'); b.title = show ? 'Hide password' : 'Show password';
    b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
    i.focus({ preventScroll: true });
  });
  i.addEventListener('input', look); look();
});
</script>
@endsection
