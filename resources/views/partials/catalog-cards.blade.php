{{-- Cards for one content type. $type, $items, optional $chips (category filter), $limit --}}
@php
    $meta = \App\Services\Catalog::TYPES[$type];
    $cats = ! empty($chips) ? \App\Services\Catalog::categories($items) : collect();
@endphp
@if($cats->count() > 1)
  <div class="chips"><button type="button" class="chip on" data-cat="">All</button>@foreach($cats as $c)<button type="button" class="chip" data-cat="{{ $c }}">{{ $c }}</button>@endforeach</div>
@endif
<div class="{{ $type === 'reviews' ? 'grid3 rvgrid' : 'grid3' }} cat-grid" data-type="{{ $type }}">
  @foreach($items as $it)
    @php($href = \App\Services\Catalog::itemUrl($type, $it))
    @if($type === 'reviews')
      <figure class="card rv" data-cat-item="{{ $it->category }}">
        <div class="rv-st" aria-label="{{ $it->rating }} out of 5 stars">{{ str_repeat('★', max(1, min(5, (int) $it->rating))) }}<span>{{ str_repeat('★', 5 - max(1, min(5, (int) $it->rating))) }}</span></div>
        <blockquote>{{ $it->body }}</blockquote>
        <figcaption>
          @if($it->image)<img src="{{ $it->image }}" alt="" loading="lazy">@else<i class="rv-ini">{{ mb_strtoupper(mb_substr($it->title, 0, 1)) }}</i>@endif
          <span><b>{{ $it->title }}</b>@if($it->role)<small>{{ $it->role }}</small>@endif</span>
          @if($it->link_url)<a class="rv-link" href="{{ $it->link_url }}" target="_blank" rel="noopener">{{ $it->link_label ?: 'See it' }} ↗</a>@endif
        </figcaption>
      </figure>
    @elseif($type === 'videos')
      <article class="card vcard" data-cat-item="{{ $it->category }}">
        <button class="yt" type="button" data-yt="{{ $it->youtube_id }}" data-title="{{ $it->title }}" aria-label="Play {{ $it->title }}">
          <img src="https://i.ytimg.com/vi/{{ $it->youtube_id }}/hqdefault.jpg" alt="{{ $it->title }}" loading="lazy"><span class="play">▶</span>
        </button>
        <div class="cbody"><h3>{{ $it->title }}</h3>@if($it->description)<p>{{ \Illuminate\Support\Str::limit($it->description, 120) }}</p>@endif</div>
      </article>
    @else
      <a class="card ccard cat-card" href="{{ $href }}" data-cat-item="{{ $it->category }}">
        @if($it->image)<img src="{{ $it->image }}" alt="{{ $it->title }}" loading="lazy">@else<span class="cph">{{ mb_strtoupper(mb_substr($it->title, 0, 1)) }}</span>@endif
        <div class="cbody">
          @if($it->category)<span class="cat-pill">{{ $it->category }}</span>@endif
          <h3>{{ $it->title }}</h3>
          @if($it->excerpt)<p>{{ \Illuminate\Support\Str::limit($it->excerpt, 140) }}</p>@endif
          @if(($it->client ?? null))<small class="cat-client">{{ $it->client }}</small>@endif
          @php($ph = \App\Services\Catalog::priceHtml($it))
          @if($ph !== '')<div class="price">{!! $ph !!}</div>@elseif($type === 'courses')<div class="price"><b>Free</b></div>@endif
        </div>
      </a>
    @endif
  @endforeach
</div>
