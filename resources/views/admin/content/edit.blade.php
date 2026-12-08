@extends('admin.layout')
@section('title', $item->exists ? 'Edit' : 'Add')
@php
    $key = $r['key'];
    $titleCol = $r['title'];
    $side = $r['side'] ?? [];
    $hasSlug = array_key_exists('slug', $r['fields']);
    $isForm = $key === 'forms';
    $default = $isForm ? 'published' : 'draft';
    $status = old('status', $item->exists ? ($isForm ? ($item->is_published ? 'published' : 'draft') : $item->statusKey()) : $default);
    $publishAt = old('publish_at', $r['schedule'] ? $item->publish_at?->format('Y-m-d\TH:i') : null);
    $url = $hasSlug && $item->slug ? str_replace('{slug}', $item->slug, $r['url']) : null;
    $prefix = $hasSlug ? rtrim(str_replace('{slug}', '', $r['url']), '/').'/' : '';
    $labels = $r['labels'] ?? [];
    $label = fn ($n) => $labels[$n] ?? ucfirst(str_replace('_', ' ', $n));
    $pseudo = ['organise' => ['category', 'tags'], 'pricing' => ['price', 'sale_price'], 'button' => ['link_url', 'link_label'], 'about' => ['client', 'role', 'rating'], 'home' => ['show_home']];
    $boxed = collect($side)->filter(fn ($s) => isset($pseudo[$s]))->flatMap(fn ($s) => $pseudo[$s])->all();
    $seoNames = ['meta_title', 'meta_description', 'noindex', 'canonical_url'];
    $main = collect($r['fields'])->except(array_merge($side, $boxed, $r['seo'] ? $seoNames : [], ['slug', 'sort']));
    $live = $item->exists && $status === 'published' && (! method_exists($item, 'isLive') || $item->isLive());
@endphp
@push('head')
<link rel="stylesheet" href="/css/content-editor.css?v={{ filemtime(public_path('css/content-editor.css')) }}">
@endpush
@section('content')
<div class="pagehead">
  <div><a class="muted" href="/admin/{{ $key }}">← {{ $r['label'] }}</a><h1 style="margin-top:4px">{{ $item->exists ? ($item->$titleCol ?: 'Edit') : 'New — '.Str::singular($r['label']) }}</h1></div>
  @if($url && $key !== 'videos')<a class="btn g" href="{{ $url }}" target="_blank">{!! admin_icon('external', 15) !!} {{ $live ? 'View on site' : 'Preview' }}</a>@endif
</div>

@if($errors->any())<div class="box" style="background:var(--err-soft);border-color:transparent"><b>Could not save:</b> {{ $errors->first() }}</div>@endif

<form id="cform" class="ce" method="post" enctype="multipart/form-data" action="/admin/{{ $key }}{{ $item->exists ? '/'.$item->id : '' }}">
  @csrf @if($item->exists) @method('PUT') @endif
  <div class="ce-main">
    <div class="box">
      @foreach($main as $name => $type)
        @php($val = old($name, $item->$name))
        @if($name === $titleCol)
          <label class="f">{{ $isForm ? 'Name' : ($labels['title'] ?? 'Title') }}<input class="ce-title" id="f_title" name="{{ $name }}" value="{{ $val }}" required autofocus placeholder="{{ $isForm ? 'Form name' : (isset($labels['title']) ? $labels['title'].'…' : 'Write a title…') }}"></label>
          @if($hasSlug)
            <div class="f ce-slug"><span class="muted">Web address</span>
              <div class="row" style="flex-wrap:nowrap"><code>{{ $prefix }}</code><input class="in" id="f_slug" name="slug" value="{{ old('slug', $item->slug) }}" placeholder="auto from the title" data-touched="{{ $item->exists ? 1 : 0 }}" style="flex:1;min-width:0"></div>
            </div>
          @endif
        @elseif($type === 'html')
          <div class="f"><b>{{ $label($name) }}</b>
            <div class="ce-tb" data-for="f_{{ $name }}">
              <button type="button" data-t="strong" title="Bold"><b>B</b></button><button type="button" data-t="em" title="Italic"><i>I</i></button>
              <button type="button" data-t="h2" title="Heading">H2</button><button type="button" data-t="h3" title="Sub-heading">H3</button>
              <button type="button" data-t="ul" title="Bullet list">• List</button><button type="button" data-t="quote" title="Quote">❝</button>
              <button type="button" data-t="link" title="Link">{!! admin_icon('link', 14) !!}</button><button type="button" data-t="img" title="Image from library">{!! admin_icon('image', 14) !!}</button>
              <button type="button" data-t="form" title="Insert a form">{!! admin_icon('form', 14) !!}</button>
              <span class="sp"></span><button type="button" data-t="preview" class="pv">Preview</button>
            </div>
            <textarea id="f_{{ $name }}" name="{{ $name }}" rows="16" class="ce-body">{{ $val }}</textarea>
            <iframe class="ce-prev" id="f_{{ $name }}_prev" sandbox="" style="display:none"></iframe>
            <div class="muted" id="f_{{ $name }}_count">HTML is allowed. Use <code>[form slug]</code> to embed a form.</div>
          </div>
        @elseif($type === 'textarea')
          <label class="f">{{ $label($name) }}<textarea name="{{ $name }}" rows="3" id="f_{{ $name }}">{{ $val }}</textarea></label>
        @elseif($type === 'curriculum')
          @include('admin.curriculum', ['name' => $name, 'item' => $item])
        @elseif($type === 'fields')
          <div class="f"><b>Form fields</b> <span class="muted">(options: comma separated, for select / radio / checkbox)</span>
            <div id="fb">@foreach(array_values(old($name, $item->fields ?? [])) as $i => $f)@include('admin.field-row', ['i' => $i, 'f' => $f])@endforeach</div>
            <button type="button" class="btn g s" onclick="addRow()">+ Add field</button>
            <template id="fbt">@include('admin.field-row', ['i' => '__I__', 'f' => []])</template>
            <script>var n=1000;function addRow(){document.getElementById('fb').insertAdjacentHTML('beforeend',document.getElementById('fbt').innerHTML.replaceAll('__I__',n++))}</script>
          </div>
        @else
          <label class="f">{{ $label($name) }}<input type="{{ $type === 'number' ? 'number' : 'text' }}" name="{{ $name }}" value="{{ $val }}"></label>
        @endif
      @endforeach
    </div>

    @if($r['seo'])
    <div class="box">
      <h2>Search appearance <span class="muted" style="font-weight:400">· how it looks on Google</span></h2>
      <div class="gprev"><div class="gu" id="g_url">{{ parse_url(config('app.url'), PHP_URL_HOST) }}{{ $prefix }}{{ $item->slug }}</div><div class="gt" id="g_title"></div><div class="gd" id="g_desc"></div></div>
      <label class="f">SEO title <span class="muted" id="c_mt"></span><input name="meta_title" id="f_meta_title" value="{{ old('meta_title', $item->meta_title) }}" placeholder="Leave empty to use the title"></label>
      <label class="f">Meta description <span class="muted" id="c_md"></span><textarea name="meta_description" id="f_meta_description" rows="2" placeholder="Leave empty to use the excerpt">{{ old('meta_description', $item->meta_description) }}</textarea></label>
      <label class="f">Canonical address <span class="muted">(only if the main copy of this page lives somewhere else — usually leave empty)</span><input type="url" name="canonical_url" value="{{ old('canonical_url', $item->canonical_url) }}" maxlength="255" placeholder="https://…"></label>
      <label class="ck" style="margin:8px 0"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $item->noindex)) style="width:auto;margin:0"> <span><b>Hide from search engines</b> <span class="muted">— the page still opens for people who have the link</span></span></label>
    </div>
    @endif
  </div>

  <aside class="ce-side">
    <div class="box">
      <h2>Publish</h2>
      <div class="stat-opts">
        <label><input type="radio" name="status" value="draft" @checked($status === 'draft')> <span>Draft</span><small>Only you can see it</small></label>
        <label><input type="radio" name="status" value="published" @checked($status === 'published')> <span>{{ $r['schedule'] ? 'Published' : 'Live' }}</span><small>Visible to everyone</small></label>
        @if($r['schedule'])<label><input type="radio" name="status" value="scheduled" @checked($status === 'scheduled')> <span>Scheduled</span><small>Goes live by itself</small></label>@endif
      </div>
      @if($r['schedule'])
        <label class="f" id="sched" style="display:{{ $status === 'scheduled' ? 'block' : 'none' }};margin-top:10px">Publish on<input type="datetime-local" name="publish_at" value="{{ $publishAt }}" min="{{ now()->format('Y-m-d\TH:i') }}"><small class="muted" style="font-weight:400">Time zone: {{ config('app.timezone') }}</small></label>
      @endif
      <div class="row" style="margin-top:14px">
        <button class="btn" id="savebtn">Save</button>
        <button class="btn g" name="_stay" value="1">Save & keep editing</button>
      </div>
      @if($item->exists)<p class="muted" style="margin:10px 0 0">Last saved {{ $item->updated_at->diffForHumans() }} · created {{ $item->created_at->format('d M Y') }}</p>@endif
    </div>

    @foreach($side as $name)
      @if(isset($pseudo[$name]))
        @php($cols = array_values(array_filter($pseudo[$name], fn ($c) => isset($r['fields'][$c]))))
        @continue(! $cols)
        <div class="box">
          @if($name === 'organise')
            <h2>Organise</h2>
            <label class="f">Category <span class="muted" style="font-weight:400">· visitors can filter by it</span><input name="category" list="cats_{{ $key }}" value="{{ old('category', $item->category) }}" maxlength="120" placeholder="e.g. Facebook Ads" autocomplete="off"></label>
            <datalist id="cats_{{ $key }}">@foreach($r['model']::query()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category') as $cat)<option value="{{ $cat }}">@endforeach</datalist>
            <label class="f" style="margin:0">Tags <span class="muted" style="font-weight:400">· separate with commas</span><input name="tags" value="{{ old('tags', $item->tags) }}" maxlength="300" placeholder="meta, tracking, ecommerce"></label>
          @elseif($name === 'pricing')
            <h2>Price</h2>
            <label class="f">Price <span class="muted" style="font-weight:400">· e.g. ৳5,000 or $49 (leave empty for "ask for a quote")</span><input name="price" value="{{ old('price', $item->price) }}" maxlength="60"></label>
            <label class="f" style="margin:0">Sale price <span class="muted" style="font-weight:400">· optional, shown instead of the price</span><input name="sale_price" value="{{ old('sale_price', $item->sale_price) }}" maxlength="60"></label>
          @elseif($name === 'button')
            <h2>Button</h2>
            <label class="f">{{ $label('link_url') }}<input type="url" name="link_url" value="{{ old('link_url', $item->link_url) }}" maxlength="500" placeholder="https://…"></label>
            <label class="f" style="margin:0">{{ $label('link_label') }}<input name="link_label" value="{{ old('link_label', $item->link_label) }}" maxlength="80" placeholder="Leave empty for the default"></label>
          @elseif($name === 'about')
            <h2>{{ $key === 'reviews' ? 'About the reviewer' : 'Details' }}</h2>
            @if(isset($r['fields']['client']))<label class="f">{{ $label('client') }}<input name="client" value="{{ old('client', $item->client) }}" maxlength="160"></label>@endif
            @if(isset($r['fields']['role']))<label class="f">{{ $label('role') }}<input name="role" value="{{ old('role', $item->role) }}" maxlength="160" placeholder="e.g. Owner, Example Ltd"></label>@endif
            @if(isset($r['fields']['rating']))<label class="f" style="margin:0">Stars (1–5)<input type="number" min="1" max="5" name="rating" value="{{ old('rating', $item->rating ?: 5) }}"></label>@endif
          @elseif($name === 'home')
            <h2>Home page</h2>
            <label class="ck" style="margin:0;align-items:flex-start"><input type="checkbox" name="show_home" value="1" @checked(old('show_home', $item->show_home)) style="width:auto;margin:3px 0 0"> <span><b>Show on the home page</b> <span class="muted">— it appears in the home page block for this section (Menu &amp; pages → Home page sections: switch the block on and choose how many)</span></span></label>
          @endif
        </div>
        @continue
      @endif
      @php($type = $r['fields'][$name] ?? 'text')
      @php($val = old($name, $item->$name))
      <div class="box">
        @if($type === 'image')
          <h2>{{ $label($name) }}</h2>
          <div class="imgfield">
            <img id="{{ $name }}_url_prev" src="{{ $val }}" alt="" @if(!$val) style="display:none" @endif>
            <div class="row"><button type="button" class="btn g s" data-pick="{{ $name }}_url">{!! admin_icon('image', 15) !!} Choose from library</button></div>
            <div class="row" style="margin-top:6px"><span class="muted">or upload:</span><input type="file" name="{{ $name }}" accept="image/*" style="max-width:100%"></div>
            <input class="in" id="{{ $name }}_url" name="{{ $name }}_url" value="{{ $val }}" placeholder="…or paste an image URL" style="width:100%;margin-top:8px;box-sizing:border-box">
          </div>
        @else
          <label class="f" style="margin:0">{{ $label($name) }}<input name="{{ $name }}" value="{{ $val }}"></label>
        @endif
      </div>
    @endforeach

    @if(isset($r['fields']['sort']))
    <div class="box"><label class="f" style="margin:0">Order number <span class="muted" style="font-weight:400">(lower shows first — or drag in the list)</span><input type="number" name="sort" value="{{ old('sort', $item->sort ?? 0) }}"></label></div>
    @endif

    @if($revisions->isNotEmpty())
    <div class="box">
      <h2>Earlier versions</h2>
      @foreach($revisions as $rev)
        <div class="rev"><span>{{ $rev->created_at->format('d M, H:i') }}<small class="muted"> · {{ $rev->user_name ?: 'someone' }}</small></span>
          <button class="btn g s" form="rev{{ $rev->id }}" data-confirm-btn="Go back to this version? Your current version is kept in the list too.">Restore</button></div>
      @endforeach
    </div>
    @endif
  </aside>
</form>

@foreach($revisions as $rev)
  <form id="rev{{ $rev->id }}" method="post" action="/admin/{{ $key }}/{{ $item->id }}/restore/{{ $rev->id }}">@csrf</form>
@endforeach
@endsection

@push('scripts')
<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-confirm-btn]');if(b&&!confirm(b.getAttribute('data-confirm-btn')))e.preventDefault();});</script>
<script src="/js/content-editor.js?v={{ filemtime(public_path('js/content-editor.js')) }}"></script>
@endpush
