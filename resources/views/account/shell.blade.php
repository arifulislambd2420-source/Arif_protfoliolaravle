@extends('layouts.site')
@section('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/css/account.css?v={{ filemtime(public_path('css/account.css')) }}">
@endsection
@section('content')
<section class="ac-auth wrap">
  <div class="ac-card">
    <aside class="ac-side">
      <h2>@yield('side_title', 'Your own space to learn and grow')</h2>
      <p>@yield('side_text', 'One account for all your courses, digital products and services with '.setting('site_name', 'us').'.')</p>
      <ul class="ac-perks">
        <li><span class="ic">🎓</span><span>Open your video courses any time, on any device</span></li>
        <li><span class="ic">📦</span><span>Find your digital products and downloads in one place</span></li>
        <li><span class="ic">🧾</span><span>Follow every order: pending, in progress, completed</span></li>
        <li><span class="ic">⚡</span><span>Order faster. Your details are filled in for you</span></li>
      </ul>
    </aside>
    <div class="ac-main">
      @include('account.partials.flash')
      @yield('form')
    </div>
  </div>
</section>
<script>
document.querySelectorAll('[data-showpw]').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = b.parentNode.querySelector('input'); var s = i.type === 'password';
    i.type = s ? 'text' : 'password'; b.textContent = s ? 'Hide' : 'Show';
  });
});
</script>
@endsection
