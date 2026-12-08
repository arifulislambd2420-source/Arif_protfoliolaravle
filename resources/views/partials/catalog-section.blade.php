{{-- The items added in Admin > Content for this page ($type). Shows nothing until there is one. --}}
@php($items = \App\Services\Catalog::live($type))
@if($items->isNotEmpty())
@php($meta = \App\Services\Catalog::TYPES[$type])
<section class="wrap sec" id="catalog" style="padding-top:clamp(40px,5vw,64px)">
  <span class="eyebrow" data-edit="catalog.{{ $type }}.eyebrow">{!! cms("catalog.$type.eyebrow", $meta['eyebrow']) !!}</span>
  <h2 class="h2" data-edit="catalog.{{ $type }}.title">{!! cms("catalog.$type.title", $meta['title']) !!}</h2>
  <p class="lead" data-edit="catalog.{{ $type }}.lead">{!! cms("catalog.$type.lead", $meta['lead']) !!}</p>
  @include('partials.catalog-cards', ['type' => $type, 'items' => $items, 'chips' => true])
</section>
@endif