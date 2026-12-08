@php
  $__more = [
    'social_facebook_profile' => ['Facebook profile', '#1877f2', 'M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z'],
    'social_linkedin' => ['LinkedIn', '#0a66c2', 'M20.4 20.5h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6c.5-.9 1.6-1.8 3.4-1.8 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.1 2.1 2.1 0 0 1 0 4.1zM7.1 20.5H3.6V9h3.5v11.5z'],
    'social_x' => ['X (Twitter)', '#111111', 'M18.2 2.3h3.3l-7.2 8.3 8.5 11.2h-6.7l-5.2-6.8-6 6.8H1.6l7.7-8.8L1.2 2.3H8l4.7 6.2 5.5-6.2zm-1.2 17.5h1.8L7 4.2H5.1L17 19.8z'],
  ];
@endphp
@foreach($__more as $__k => [$__label, $__bg, $__d])
  @if(setting($__k))<a aria-label="{{ $__label }}" href="{{ setting($__k) }}" target="_blank" rel="me noopener" style="width:40px;height:40px;border-radius:12px;background:{{ $__bg }};display:grid;place-items:center;transition:transform .2s"><svg viewBox="0 0 24 24" width="20" height="20" fill="#fff" aria-hidden="true"><path d="{{ $__d }}"/></svg></a>@endif
@endforeach