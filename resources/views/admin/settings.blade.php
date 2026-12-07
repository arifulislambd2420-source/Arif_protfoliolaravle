@extends('admin.layout')
@section('title', 'Settings')
@php
    $v = fn ($k, $d = '') => old($k, setting($k, $d));
    $colorNames = ['color_p' => 'Main color', 'color_pd' => 'Main color (darker)', 'color_soft' => 'Soft tint', 'color_amber' => 'Accent', 'color_ink' => 'Text', 'color_muted' => 'Muted text', 'color_bg' => 'Page background', 'color_dark' => 'Dark sections'];
    $lvl = ['ok' => ['ok', 'check'], 'warn' => ['warn', 'alert'], 'info' => ['info', 'search']];
@endphp
@push('head')
<style>
.stabs{margin-bottom:18px}
.chk li{display:flex;gap:9px;align-items:flex-start;padding:7px 0;border-bottom:1px solid var(--line);list-style:none}.chk li:last-child{border:0}
.chk{margin:0;padding:0}.chk .pill{margin-top:1px}
.pg{display:grid;grid-template-columns:110px 1fr 1.4fr;gap:10px;align-items:start;padding:10px 0;border-bottom:1px solid var(--line)}.pg:last-child{border:0}
.pg b{padding-top:9px}.pg label.f{margin:0}
@media(max-width:760px){.pg{grid-template-columns:1fr}.pg b{padding:0}}
.sw{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0 14px}.sw span{width:34px;height:34px;border-radius:9px;border:1px solid var(--line)}
.ck{display:flex;gap:8px;align-items:center}.ck input{width:auto;margin:0}
.dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px;background:var(--line)}.dot.on{background:var(--ok)}
</style>
@endpush
@section('content')
<div class="pagehead"><div><h1>Settings</h1><p class="sub">Your site's name, look, search-engine details, tracking and extra code.</p></div></div>

<div class="tabs stabs">@foreach($tabs as $k => $l)<a href="/admin/settings?tab={{ $k }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach</div>

@if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

<form method="post" action="/admin/settings" enctype="multipart/form-data">@csrf
<input type="hidden" name="tab" value="{{ $tab }}">

@if($tab === 'general')
  <div class="box" style="max-width:760px">
    <h2>Your site</h2>
    <label class="f">Site name<input name="site_name" value="{{ $v('site_name') }}" maxlength="120"></label>
    <label class="f">Short description <span class="muted">(shown by Google under your site name — about 150 characters)</span><textarea name="site_description" rows="3" maxlength="320">{{ $v('site_description') }}</textarea></label>
    <label class="f">WhatsApp number <span class="muted">(with country code, digits only)</span><input name="whatsapp" value="{{ $v('whatsapp') }}" maxlength="40"></label>
    <label class="f">Favicon <span class="muted">(the small icon in the browser tab)</span>
      @if(setting('favicon'))<span class="row" style="margin:6px 0"><img src="{{ setting('favicon') }}" style="height:32px;border-radius:6px"><label class="ck muted"><input type="checkbox" name="favicon_remove" value="1"> Remove</label></span>@endif
      <input type="file" name="favicon" accept="image/*"></label>
  </div>

@elseif($tab === 'theme')
  <div class="box" style="max-width:760px">
    <h2>Color template</h2>
    <label class="f">Template<select name="theme">@foreach(config('themes.presets') as $t => $c)<option value="{{ $t }}" @selected(setting('theme', 'blue') === $t)>{{ ucfirst($t) }}</option>@endforeach</select></label>
    <div class="sw">@foreach(config('themes.presets') as $t => $c)<span title="{{ $t }}" style="background:linear-gradient(135deg,{{ $c['p'] }} 50%,{{ $c['bg'] }} 50%)"></span>@endforeach</div>
    <h2>Fine-tune colors</h2>
    <p class="muted" style="margin-top:0">Tick a color only if you want to replace that one color of the template.</p>
    @foreach($colorNames as $k => $name)
      @php
        $cur = setting($k);
        $def = config('themes.presets.'.setting('theme', 'blue').'.'.substr($k, 6));
      @endphp
      <label class="f row" style="font-weight:500"><input type="checkbox" name="{{ $k }}_on" value="1" @checked($cur) style="width:auto"> <input type="color" name="{{ $k }}" value="{{ $cur ?: $def }}" style="width:44px;padding:2px"> {{ $name }}</label>
    @endforeach
  </div>
  <div class="box" style="max-width:760px">
    <h2>Custom CSS</h2>
    <p class="muted" style="margin-top:0">For designers: extra styles added to every page.</p>
    <textarea name="custom_css" rows="8" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('custom_css') }}</textarea>
  </div>

@elseif($tab === 'seo')
  <div class="grid g2" style="align-items:start">
    <div>
      <div class="box">
        <h2>Search engines</h2>
        <label class="f">Add to every page title <span class="muted">(for example “| Ariful Islam” — leave empty for none)</span><input name="seo_title_suffix" value="{{ $v('seo_title_suffix') }}" maxlength="60" placeholder="| {{ setting('site_name', 'Your name') }}"></label>
        <label class="f">Default share picture <span class="muted">(shown when a page is shared on Facebook, WhatsApp or X and has no picture of its own — 1200×630 works best)</span>
          @if(setting('seo_og_image'))<span class="row" style="margin:6px 0"><img src="{{ setting('seo_og_image') }}" style="height:60px;border-radius:8px"><label class="ck muted"><input type="checkbox" name="seo_og_image_remove" value="1"> Remove</label></span>@endif
          <input type="file" name="seo_og_image" accept="image/*"></label>
        <label class="ck" style="margin:8px 0"><input type="checkbox" name="seo_noindex" value="1" @checked($v('seo_noindex')) style="width:auto;margin:0"> <span><b>Hide the whole site from search engines</b> <span class="muted">— use while the site is being built; turn off before launch</span></span></label>
        <label class="f">Extra robots.txt rules <span class="muted">(one per line, e.g. <code>Disallow: /private</code>. The sitemap line and /admin are added for you.)</span><textarea name="robots_extra" rows="3" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('robots_extra') }}</textarea></label>
      </div>
      <div class="box">
        <h2>Title &amp; description for each page</h2>
        <p class="muted" style="margin-top:0">What Google shows for your main pages. Empty = the site name and short description from the General tab. Posts and courses have their own SEO box in their editor.</p>
        @foreach($pages as $k => $label)
          <div class="pg"><b>{{ $label }}</b>
            <label class="f">Title<input name="seo_{{ $k }}_title" value="{{ $v("seo_{$k}_title") }}" maxlength="120" placeholder="{{ setting('site_name', 'Site name') }}"></label>
            <label class="f">Description<textarea name="seo_{{ $k }}_desc" rows="2" maxlength="320" placeholder="{{ \Illuminate\Support\Str::limit((string) setting('site_description', ''), 70) }}">{{ $v("seo_{$k}_desc") }}</textarea></label>
          </div>
        @endforeach
      </div>
    </div>
    <div style="position:sticky;top:14px">
      <div class="box">
        <h2>Sitemap &amp; robots</h2>
        <p style="margin-top:0">{{ $seo['urls'] }} address(es) in your sitemap — it updates by itself when you publish or schedule content.</p>
        <p class="row"><a class="btn g s" href="/sitemap.xml" target="_blank">{!! admin_icon('external', 13) !!} sitemap.xml</a><a class="btn g s" href="/robots.txt" target="_blank">{!! admin_icon('external', 13) !!} robots.txt</a></p>
        <p class="muted" style="margin-bottom:0">Submit <code>{{ url('/sitemap.xml') }}</code> in Google Search Console once.</p>
      </div>
      <div class="box">
        <h2>SEO check</h2>
        <ul class="chk">
          <li>@if(setting('seo_noindex'))<span class="pill warn">{!! admin_icon('alert', 12) !!}</span> The site is hidden from search engines.@else<span class="pill ok">{!! admin_icon('check', 12) !!}</span> Search engines may index the site.@endif</li>
          <li>@if(setting('site_description'))<span class="pill ok">{!! admin_icon('check', 12) !!}</span> Short description is set.@else<span class="pill warn">{!! admin_icon('alert', 12) !!}</span> <a href="/admin/settings?tab=general">Add a short description</a>.@endif</li>
          <li>@if(setting('seo_og_image'))<span class="pill ok">{!! admin_icon('check', 12) !!}</span> Default share picture is set.@else<span class="pill info">{!! admin_icon('search', 12) !!}</span> No default share picture.@endif</li>
          <li>@if($seo['no_desc']->isEmpty())<span class="pill ok">{!! admin_icon('check', 12) !!}</span> Every live post and course has a description.@else<span class="pill warn">{!! admin_icon('alert', 12) !!}</span><span>{{ $seo['no_desc']->count() }} live item(s) have no description: @foreach($seo['no_desc']->take(4) as $i)<a href="/admin/{{ $i['res'] }}/{{ $i['it']->id }}/edit">{{ \Illuminate\Support\Str::limit($i['it']->title, 28) }}</a>{{ ! $loop->last ? ', ' : '' }}@endforeach</span>@endif</li>
          <li>@if(! $seo['no_image'])<span class="pill ok">{!! admin_icon('check', 12) !!}</span> Every live post and course has a picture.@else<span class="pill info">{!! admin_icon('search', 12) !!}</span> {{ $seo['no_image'] }} live item(s) have no picture, so shares use the default one.@endif</li>
        </ul>
      </div>
    </div>
  </div>

@elseif($tab === 'tracking')
  <div class="grid g2" style="align-items:start">
    <div>
      <div class="box">
        <h2>Meta (Facebook)</h2>
        <label class="f">Pixel ID<input name="meta_pixel_id" value="{{ $v('meta_pixel_id') }}" inputmode="numeric" placeholder="1234567890123456"></label>
        <label class="f">Conversions API token
          <input name="meta_capi_token" value="" autocomplete="off" placeholder="{{ $has['meta_token'] ? '•••••••• saved — leave empty to keep it' : 'Paste the access token from Events Manager' }}">
          @if($has['meta_token'])<span class="ck muted" style="margin-top:4px"><input type="checkbox" name="meta_capi_token_clear" value="1"> Remove the saved token</span>@endif</label>
        <label class="f">Test event code <span class="muted">(only while testing — clear it afterwards)</span><input name="meta_test_code" value="{{ $v('meta_test_code') }}" placeholder="TEST12345"></label>
        <label class="ck"><input type="checkbox" name="capi_pageview" value="1" @checked($v('capi_pageview')) style="width:auto;margin:0"> Send PageView from the server too (CAPI)</label>
        <p class="muted" style="margin-bottom:0">The browser Pixel and the Conversions API share one event ID, so Meta counts each event once. Form submits send their “Track event” (default Lead) both ways. Add <code>data-track="EventName"</code> to any button for custom events.</p>
      </div>
      <div class="box">
        <h2>Google</h2>
        <label class="f">Google Tag Manager ID<input name="gtm_id" value="{{ $v('gtm_id') }}" placeholder="GTM-XXXXXXX"></label>
        <label class="f">GA4 measurement ID<input name="ga4_id" value="{{ $v('ga4_id') }}" placeholder="G-XXXXXXXXXX"></label>
        <label class="f">GA4 API secret
          <input name="ga4_api_secret" value="" autocomplete="off" placeholder="{{ $has['ga4_secret'] ? '•••••••• saved — leave empty to keep it' : 'Optional — for lead events sent from the server' }}">
          @if($has['ga4_secret'])<span class="ck muted" style="margin-top:4px"><input type="checkbox" name="ga4_api_secret_clear" value="1"> Remove the saved secret</span>@endif</label>
        <p class="muted" style="margin-bottom:0">Use either GTM or GA4 for the same property, not both.</p>
      </div>
      <div class="box">
        <h2>TikTok</h2>
        <label class="f">TikTok Pixel ID<input name="tiktok_pixel_id" value="{{ $v('tiktok_pixel_id') }}" placeholder="C1A2B3C4D5E6F7G8H9"></label>
      </div>
    </div>
    <div style="position:sticky;top:14px">
      <div class="box">
        <h2>Setup check</h2>
        <ul class="chk">@foreach($checks as $c)<li><span class="pill {{ $lvl[$c['level']][0] }}">{!! admin_icon($lvl[$c['level']][1], 12) !!}</span><span>{{ $c['text'] }}</span></li>@endforeach</ul>
        <p class="muted" style="margin:10px 0 4px"><b>Tags your pages print right now</b></p>
        <p style="margin:0">@foreach($tags as $name => $on)<span class="muted" style="display:inline-block;margin-right:12px"><span class="dot {{ $on ? 'on' : '' }}"></span>{{ $name }}</span>@endforeach</p>
      </div>
    </div>
  </div>

@elseif($tab === 'code')
  <div class="box" style="max-width:860px">
    <h2>Custom code</h2>
    <p class="muted" style="margin-top:0">Paste scripts from other services (chat widgets, heatmaps, verification tags). It runs on every public page, so only paste code you trust.</p>
    <label class="f">In the &lt;head&gt;<textarea name="head_code" rows="7" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('head_code') }}</textarea></label>
    <label class="f">At the start of the &lt;body&gt;<textarea name="body_code" rows="7" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('body_code') }}</textarea></label>
  </div>
@endif

<button class="btn">Save {{ strtolower($tabs[$tab]) }} settings</button>
</form>

@if($tab === 'tracking')
<div class="box" style="margin-top:22px;max-width:860px">
  <h2>Test your connection</h2>
  <p class="muted" style="margin-top:0">These buttons use the values you have <b>saved</b>. Save first, then test.</p>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px">
    <div>
      <b>Meta Conversions API</b>
      <p class="muted" style="margin:4px 0 8px">Sends one test PageView with your test event code. It appears in Events Manager → Test events and is not counted as a real visit.</p>
      <form method="post" action="/admin/settings/test-meta" class="row">@csrf
        <input class="in" name="test_code" value="{{ setting('meta_test_code') }}" placeholder="Test event code" style="width:150px">
        <button class="btn s" @disabled(! $has['meta'])>Send test event</button>
      </form>
      @if(! $has['meta'])<p class="muted" style="margin:6px 0 0">Needs a Pixel ID and a Conversions API token.</p>@endif
    </div>
    <div>
      <b>Google Analytics 4 (server)</b>
      <p class="muted" style="margin:4px 0 8px">Asks Google to check a lead event in the correct format. Nothing is recorded in your reports.</p>
      <form method="post" action="/admin/settings/test-ga4">@csrf
        <button class="btn s" @disabled(! ($has['ga4'] && $has['ga4_secret']))>Validate event</button>
      </form>
      @if(! ($has['ga4'] && $has['ga4_secret']))<p class="muted" style="margin:6px 0 0">Needs the measurement ID and the API secret.</p>@endif
    </div>
  </div>
  <p class="muted" style="margin:14px 0 0">These tests cover the server side. To check the browser side, open your public site with the <b>Meta Pixel Helper</b> or <b>Google Tag Assistant</b> browser extension.</p>
</div>
@endif
@endsection
