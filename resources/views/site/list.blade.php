@extends('layouts.site')
@section('title', $type === 'courses' ? 'Courses' : 'Free YouTube Videos')
@section('content')
<section class="wrap sec" style="padding-bottom:80px">
  <span class="eyebrow" data-edit="list.{{ $type }}.eyebrow">{!! cms("list.$type.eyebrow", $type === 'courses' ? 'Courses' : 'Free Tutorials') !!}</span>
  <h1 class="h2" data-edit="list.{{ $type }}.title">{!! cms("list.$type.title", $type === 'courses' ? 'Learn digital marketing step by step' : 'Free YouTube videos') !!}</h1>
  <p class="lead" data-edit="list.{{ $type }}.lead">{!! cms("list.$type.lead", $type === 'courses' ? 'Practical courses on Facebook Ads, tracking, websites and automation.' : 'Watch free lessons — no signup needed.') !!}</p>
  @if(($cats ?? collect())->count() > 1)
    <div class="chips"><button type="button" class="chip on" data-cat="">All</button>@foreach($cats as $c)<button type="button" class="chip" data-cat="{{ $c }}">{{ $c }}</button>@endforeach</div>
  @endif
  <div class="grid3">
    @forelse($items as $it)
      @if($type === 'videos')
        <article class="card vcard" data-cat-item="{{ $it->category }}">
          <button class="yt" type="button" data-yt="{{ $it->youtube_id }}" data-title="{{ $it->title }}" aria-label="Play {{ $it->title }}">
            <img src="https://i.ytimg.com/vi/{{ $it->youtube_id }}/hqdefault.jpg" alt="{{ $it->title }}" loading="lazy"><span class="play">▶</span>
          </button>
          <div class="cbody"><h3>{{ $it->title }}</h3>@if($it->description)<p>{{ $it->description }}</p>@endif</div>
        </article>
      @else
        <a class="card ccard" href="/courses/{{ $it->slug }}">
          @if($it->image)<img src="{{ $it->image }}" alt="{{ $it->title }}" loading="lazy">@endif
          <div class="cbody"><h3>{{ $it->title }}</h3><p>{{ $it->excerpt }}</p>
            <div class="price">@if($it->sale_price)<b>{{ $it->sale_price }}</b> <s>{{ $it->price }}</s>@else<b>{{ $it->price ?: 'Free' }}</b>@endif</div></div>
        </a>
      @endif
    @empty
      <p class="lead">Nothing here yet.</p>
    @endforelse
  </div>
</section>
@endsection
