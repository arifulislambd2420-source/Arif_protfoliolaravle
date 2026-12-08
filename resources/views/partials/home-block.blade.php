{{-- One home page block listing what was added under Content ($type). Nothing shows if there is nothing to show. --}}
@php
    $b = \App\Services\Home::block($type);
    $items = \App\Services\Home::items($type);
    $meta = \App\Services\Catalog::TYPES[$type];
@endphp
@if($items->isNotEmpty())
<section class="wrap sec" id="home-{{ $type }}">
  <div style="text-align:center;max-width:720px;margin:0 auto">
    <span class="eyebrow">{{ $b['eyebrow'] }}</span>
    <h2 class="h2">{{ $b['title'] }}</h2>
    @if($b['lead'] !== '')<p class="lead">{{ $b['lead'] }}</p>@endif
  </div>
  @include('partials.catalog-cards', ['type' => $type, 'items' => $items])
  @if($b['all'])<p class="home-more"><a class="btn" href="{{ $meta['list'] }}">{{ $meta['more'] }}</a></p>@endif
</section>
@elseif(auth()->check())
<section class="wrap" style="padding:18px 0"><p style="background:#fef3c7;color:#92400e;border-radius:12px;padding:12px 16px;text-align:center;font:600 14px system-ui">Admin note: the “{{ $meta['label'] }}” block is switched on but nothing is chosen yet. Tick “Show on the home page” on an item (or choose “newest” in Menu &amp; pages). Visitors see nothing here.</p></section>
@endif