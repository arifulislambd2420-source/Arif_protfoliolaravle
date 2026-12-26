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
.pg details{grid-column:1/-1}.pg b{padding-top:9px}.pg label.f{margin:0}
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

  <div class="box" style="max-width:760px">
    <h2>Login page</h2>
    <p class="muted" style="margin-top:0">Pictures for the customer login, register and password pages. Leave them empty to use your portrait and the animated background.</p>
    <label class="f">Photo next to the login box <span class="muted">(a portrait or a nice marketing picture — about 800×600 or taller works best)</span>
      @if(setting('login_photo'))<span class="row" style="margin:6px 0"><img src="{{ setting('login_photo') }}" style="height:70px;border-radius:8px"><label class="ck muted"><input type="checkbox" name="login_photo_remove" value="1"> Remove</label></span>@endif
      <input type="file" name="login_photo" accept="image/*"></label>
    <label class="f">Full-page background picture <span class="muted">(optional — wide picture, 1920×1080. Without it the page uses the moving colour background.)</span>
      @if(setting('login_bg'))<span class="row" style="margin:6px 0"><img src="{{ setting('login_bg') }}" style="height:60px;border-radius:8px"><label class="ck muted"><input type="checkbox" name="login_bg_remove" value="1"> Remove</label></span>@endif
      <input type="file" name="login_bg" accept="image/*"></label>
  </div>

  <div class="box" style="max-width:760px">
    <h2>Admin sign-in address</h2>
    <p class="muted" style="margin-top:0">Hide your admin door. With a private address saved, <code>/admin/login</code> (and <code>/admin</code> for visitors) answers “page not found”, so strangers and bots cannot find the sign-in page. Customers still log in at <code>/account/login</code>.</p>
    @php $__lp = \App\Http\Controllers\Admin\AuthController::customPath(); @endphp
    <label class="f">Private address <span class="muted">(4–40 small letters, numbers, - or _ — leave empty for the normal <code>/admin/login</code>)</span>
      <span class="row" style="gap:6px;margin-top:6px;align-items:center"><span class="muted" style="white-space:nowrap">{{ rtrim(url('/'), '/') }}/</span><input name="admin_login_path" value="{{ $v('admin_login_path') }}" maxlength="40" placeholder="for example my-private-door" autocomplete="off" spellcheck="false"></span></label>
    @if($__lp !== '')<p style="margin:8px 0 0">Your sign-in page now: <a href="{{ url('/'.$__lp) }}" target="_blank" rel="noopener"><b>{{ url('/'.$__lp) }}</b></a> <span class="muted">— save this link somewhere safe.</span></p>@endif
    <p class="muted" style="margin:8px 0 0">Forgot it? Ask your developer to run <code>php artisan admin:login-reset</code> on the server.</p>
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
        <p class="muted" style="margin-top:0">What Google shows for your main pages. Empty = the site name and short description from the General tab. Posts and courses have their own SEO box in their editor. Under “More for this page” you can give a page its own share picture, hide just that page from search engines, or set its canonical address.</p>
        @foreach($pages as $k => $label)
          <div class="pg"><b>{{ $label }}</b>
            <label class="f">Title<input name="seo_{{ $k }}_title" value="{{ $v("seo_{$k}_title") }}" maxlength="120" placeholder="{{ setting('site_name', 'Site name') }}"></label>
            <label class="f">Description<textarea name="seo_{{ $k }}_desc" rows="2" maxlength="320" placeholder="{{ \Illuminate\Support\Str::limit((string) setting('site_description', ''), 70) }}">{{ $v("seo_{$k}_desc") }}</textarea></label>
            <details style="margin-top:6px"><summary class="muted" style="cursor:pointer">More for this page</summary>
              <label class="f">Share picture for this page <span class="muted">(empty = the default share picture)</span>
                @if(setting("seo_{$k}_og"))<span class="row" style="margin:6px 0"><img src="{{ setting("seo_{$k}_og") }}" style="height:50px;border-radius:8px"><label class="ck muted"><input type="checkbox" name="seo_{{ $k }}_og_remove" value="1"> Remove</label></span>@endif
                <input type="file" name="seo_{{ $k }}_og" accept="image/*"></label>
              <label class="f">Canonical address <span class="muted">(only if this page's main address is somewhere else — usually leave empty)</span><input type="url" name="seo_{{ $k }}_canonical" value="{{ $v("seo_{$k}_canonical") }}" maxlength="255" placeholder="https://…"></label>
              <label class="ck" style="margin:8px 0"><input type="checkbox" name="seo_{{ $k }}_noindex" value="1" @checked($v("seo_{$k}_noindex")) style="width:auto;margin:0"> <span>Hide this page from search engines</span></label>
            </details>
          </div>
        @endforeach
      </div>
      <div class="box">
        <h2>Prove the site is yours <span class="muted" style="font-weight:500">(Search Console &amp; others)</span></h2>
        <p class="muted" style="margin-top:0">Paste only the code. You can paste the whole line Google gives you — the code is picked out automatically.</p>
        <label class="f">Google Search Console<input name="google_verify" value="{{ $v('google_verify') }}" maxlength="120" placeholder="google-site-verification code"></label>
        <label class="f">Bing Webmaster Tools<input name="bing_verify" value="{{ $v('bing_verify') }}" maxlength="120" placeholder="msvalidate.01 code"></label>
        <label class="f">Facebook domain verification<input name="facebook_verify" value="{{ $v('facebook_verify') }}" maxlength="120" placeholder="facebook-domain-verification code"></label>
        <label class="f">Pinterest<input name="pinterest_verify" value="{{ $v('pinterest_verify') }}" maxlength="120" placeholder="p:domain_verify code"></label>
      </div>
      <div class="box">
        <h2>Sharing &amp; browser</h2>
        <label class="f">X (Twitter) username<input name="twitter_handle" value="{{ $v('twitter_handle') }}" maxlength="16" placeholder="@arifulislambd"></label>
        <label class="f">Site language for shares<select name="og_locale">@foreach(['' => 'English (US) — default', 'en_US' => 'English (US)', 'en_GB' => 'English (UK)', 'bn_BD' => 'বাংলা (Bangladesh)', 'hi_IN' => 'हिन्दी (India)'] as $c => $l)<option value="{{ $c }}" @selected($v('og_locale') === $c)>{{ $l }}</option>@endforeach</select></label>
        <label class="f row" style="font-weight:500"><input type="checkbox" name="theme_color_on" value="1" @checked($v('theme_color')) style="width:auto"> <input type="color" name="theme_color" value="{{ $v('theme_color') ?: '#2563eb' }}" style="width:44px;padding:2px"> Browser bar colour on phones</label>
        <label class="ck" style="margin:8px 0"><input type="checkbox" name="seo_max_preview" value="1" @checked($v('seo_max_preview')) style="width:auto;margin:0"> <span><b>Allow large picture previews in Google</b> <span class="muted">— lets Google show big images and long snippets for your pages</span></span></label>
      </div>
      <div class="box">
        <h2>Google “knowledge” details (structured data)</h2>
        <p class="muted" style="margin-top:0">Helps Google understand who you are and can show your name, picture and profiles in search. Also adds breadcrumbs, and article / course details for posts and courses, by itself.</p>
        <label class="ck" style="margin:8px 0"><input type="checkbox" name="schema_on" value="1" @checked($v('schema_on')) style="width:auto;margin:0"> <span><b>Turn on structured data</b></span></label>
        <label class="f">This site is about<select name="schema_type">@foreach(['Person' => 'A person (me)', 'Organization' => 'A company / agency', 'LocalBusiness' => 'A local business'] as $c => $l)<option value="{{ $c }}" @selected(($v('schema_type') ?: 'Person') === $c)>{{ $l }}</option>@endforeach</select></label>
        <label class="f">Name<input name="schema_name" value="{{ $v('schema_name') }}" maxlength="120" placeholder="{{ setting('site_name', 'Ariful Islam') }}"></label>
        <label class="f">What you do<input name="schema_job" value="{{ $v('schema_job') }}" maxlength="120" placeholder="Digital Marketer &amp; Website Specialist"></label>
        <label class="f">Phone<input name="schema_phone" value="{{ $v('schema_phone') }}" maxlength="40" placeholder="+8801…"></label>
        <label class="f">Email<input type="email" name="schema_email" value="{{ $v('schema_email') }}" maxlength="120"></label>
        <div class="grid g2"><label class="f">City<input name="schema_city" value="{{ $v('schema_city') }}" maxlength="80" placeholder="Dhaka"></label><label class="f">Country<input name="schema_country" value="{{ $v('schema_country') }}" maxlength="80" placeholder="Bangladesh"></label></div>
        <label class="f">Your picture <span class="muted">(empty = the default share picture)</span>
          @if(setting('schema_image'))<span class="row" style="margin:6px 0"><img src="{{ setting('schema_image') }}" style="height:50px;border-radius:8px"><label class="ck muted"><input type="checkbox" name="schema_image_remove" value="1"> Remove</label></span>@endif
          <input type="file" name="schema_image" accept="image/*"></label>
        <label class="f">Skills <span class="muted">(separate with commas)</span><textarea name="schema_knows" rows="2" placeholder="Facebook Ads, Google Ads, GA4, GTM, WordPress">{{ $v('schema_knows') }}</textarea></label>
      </div>
      <div class="box">
        <h2>Social profiles</h2>
        <p class="muted" style="margin-top:0">Full addresses. They fill the footer icons (an icon with no address is hidden from visitors) and are told to Google as your official profiles.</p>
        @foreach($socials as $k => $label)
          <label class="f">{{ $label }}<input type="url" name="{{ $k }}" value="{{ $v($k) }}" maxlength="255" placeholder="https://…"></label>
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
  <div class="box" style="margin-top:18px">
    <h2>What is sent, and when</h2>
    <p class="muted" style="margin-top:0">Every event your site sends to Meta (Pixel and Conversions API), GA4 and TikTok. Switch any off, change the name Meta receives, and (for page events) choose the pages it runs on. <b>Pages</b>: start of the address, comma separated, for example <code>/courses, /services</code>. Empty = every page. Events marked <b>server</b> run when you change something in the admin, so they have no page.</p>
    <input type="hidden" name="events_posted" value="1">
    @php($lastGroup = null)
    <div class="tscroll"><table class="evt">
      <tr><th style="width:44px">On</th><th>Event</th><th>When it is sent</th><th style="width:210px">Name sent to Meta</th><th style="width:170px">Pages</th></tr>
      @foreach(\App\Services\EventMap::rows() as $ek => $e)
        @if($lastGroup !== $e['group'])@php($lastGroup = $e['group'])<tr class="grp"><td colspan="5"><b>{{ $e['group'] }}</b></td></tr>@endif
        <tr>
          <td><input type="hidden" name="ev_on[{{ $ek }}]" value="0"><input type="checkbox" name="ev_on[{{ $ek }}]" value="1" @checked($e['on']) style="width:auto;margin:0"></td>
          <td><b>{{ $e['label'] }}</b><div class="muted" style="font-size:12px">{{ ['browser' => 'on the page', 'both' => 'page + server', 'server' => 'server'][$e['where']] }}</div></td>
          <td class="muted">{{ $e['when'] }}</td>
          <td><input name="ev_name[{{ $ek }}]" value="{{ $e['name'] !== $e['default'] ? $e['name'] : '' }}" placeholder="{{ $e['default'] }}" maxlength="40"></td>
          <td>@if($e['where'] === 'browser')<input name="ev_pages[{{ $ek }}]" value="{{ $e['pages'] }}" placeholder="every page" maxlength="200">@else<span class="muted">&mdash;</span>@endif</td>
        </tr>
      @endforeach
    </table></div>
    <p class="muted" style="margin:10px 0 0"><b>Meta lead funnel.</b> Intake, Qualified, Not qualified, Converted and Lost are sent as CRM events when a lead arrives or you move it to that stage, using the lead&rsquo;s email, phone and Facebook cookies to match the person. In Meta Events Manager, map each stage name to the same name here. Each stage is sent once per lead.</p>
  </div>

@elseif($tab === 'code')
  <div class="box" style="max-width:860px">
    <h2>Custom code</h2>
    <p class="muted" style="margin-top:0">Paste scripts from other services (chat widgets, heatmaps, verification tags). It runs on every public page, so only paste code you trust.</p>
    <label class="f">In the &lt;head&gt;<textarea name="head_code" rows="7" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('head_code') }}</textarea></label>
    <label class="f">At the start of the &lt;body&gt;<textarea name="body_code" rows="7" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ $v('body_code') }}</textarea></label>
  </div>
@elseif($tab === 'payments')
  <div class="grid g2" style="align-items:start">
    <div>
      <div class="box">
        <h2>Manual payment (customer sends money, you confirm)</h2>
        <p class="muted" style="margin-top:0">On the order page the customer picks a method, pays, then types the number they paid from and the transaction ID. The order shows <b>Pending</b> until you press “Confirm payment received” on the lead page — then it becomes <b>Paid</b>. There is no cash on delivery.</p>
        @foreach(['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'] as $pk => $pl)
          <div style="border-top:1px solid var(--line);padding:10px 0">
            <label class="ck"><input type="checkbox" name="pay_{{ $pk }}_on" value="1" @checked($v('pay_'.$pk.'_on')) style="width:auto;margin:0"> <b>{{ $pl }}</b></label>
            <div class="grid g2"><label class="f">Your {{ $pl }} number<input name="pay_{{ $pk }}_number" value="{{ $v('pay_'.$pk.'_number') }}" maxlength="20" placeholder="01XXXXXXXXX"></label>
            <label class="f">Account type<select name="pay_{{ $pk }}_type">@foreach(['Personal','Agent','Merchant'] as $ty)<option @selected($v('pay_'.$pk.'_type', 'Personal') === $ty)>{{ $ty }}</option>@endforeach</select></label></div>
          </div>
        @endforeach
        <div style="border-top:1px solid var(--line);padding:10px 0">
          <label class="ck"><input type="checkbox" name="pay_bank_on" value="1" @checked($v('pay_bank_on')) style="width:auto;margin:0"> <b>Bank transfer</b></label>
          <label class="f">Bank details shown to the customer<textarea name="pay_bank_details" rows="3" maxlength="800" placeholder="Bank name, account name, account number, branch">{{ $v('pay_bank_details') }}</textarea></label>
        </div>
        <div style="border-top:1px solid var(--line);padding:10px 0">
          <label class="ck"><input type="hidden" name="pay_wa_on" value="0"><input type="checkbox" name="pay_wa_on" value="1" @checked((int) setting('pay_wa_on', 1)) style="width:auto;margin:0"> <b>“Confirm on WhatsApp first”</b> <span class="muted">— the customer sends the order and you agree the payment on WhatsApp</span></label>
        </div>
        <p class="muted" style="margin:0">A method appears on the order page only when it is switched on and its number / details are filled in.</p>
      </div>
      <div class="box">
        <h2>Price list <span class="muted" style="font-weight:400">(used for online payment)</span></h2>
        <p class="muted" style="margin-top:0">One per line: <code>Package name | amount in BDT</code>. The name must be exactly the package name on the Buy now button. The <b>site</b> decides the amount from this list, so a customer cannot change the price in the browser. Online gateways work only for packages listed here.</p>
        <textarea name="pay_prices" rows="12" style="font-family:ui-monospace,Consolas,monospace">{{ $v('pay_prices') ?: \App\Services\Payments::DEFAULT_PRICES }}</textarea>
      </div>
      <div class="box">
        <h2>Requests &amp; Purchase event</h2>
        <label class="ck" style="margin:6px 0"><input type="hidden" name="enroll_via_form" value="0"><input type="checkbox" name="enroll_via_form" value="1" @checked((int) setting('enroll_via_form', 1)) style="width:auto;margin:0"> <span><b>&ldquo;Enroll now&rdquo; on courses uses my order form</b> <span class="muted">&mdash; the enrollment arrives in <a href="/admin/requests">Service requests</a> where you confirm it. Switch off to keep each course&rsquo;s own Buy link.</span></span></label>
        <label class="ck" style="margin:6px 0"><input type="hidden" name="purchase_on_paid" value="0"><input type="checkbox" name="purchase_on_paid" value="1" @checked((int) setting('purchase_on_paid', 0)) style="width:auto;margin:0"> <span><b>Send the Purchase event as soon as a payment is confirmed</b> <span class="muted">&mdash; by default Purchase is sent only when you mark the request <b>Completed</b> (once per order).</span></span></label>
      </div>
    </div>
    <div>
      <div class="box">
        <h2>Online payment gateways</h2>
        <p class="muted" style="margin-top:0">The customer is sent to the gateway’s secure page. An order becomes <b>Paid</b> only after the site asks the gateway “was this really paid?”. Keys are stored encrypted and never shown again (leave blank to keep the saved one).</p>
        <div style="border-top:1px solid var(--line);padding:10px 0">
          <label class="ck"><input type="checkbox" name="pay_ssl_on" value="1" @checked($v('pay_ssl_on')) style="width:auto;margin:0"> <b>SSLCommerz</b></label>
          <label class="ck" style="margin:6px 0"><input type="hidden" name="pay_ssl_sandbox" value="0"><input type="checkbox" name="pay_ssl_sandbox" value="1" @checked((int) setting('pay_ssl_sandbox', 1)) style="width:auto;margin:0"> Test mode (sandbox) — untick when you go live</label>
          <label class="f">Store ID<input name="pay_ssl_store" value="{{ $v('pay_ssl_store') }}" maxlength="80" autocomplete="off"></label>
          <label class="f">Store password<input name="pay_ssl_pass" value="" autocomplete="off" placeholder="{{ setting('pay_ssl_pass') ? '•••••••• saved' : 'Paste the store password' }}"></label>
          @if(setting('pay_ssl_pass'))<label class="ck muted"><input type="checkbox" name="pay_ssl_pass_clear" value="1"> Remove the saved password</label>@endif
          <p class="muted" style="margin:6px 0 0;font-size:12px">In the SSLCommerz panel set the IPN address to <code>{{ url('/pay/ipn/sslcommerz') }}</code>.</p>
        </div>
        <div style="border-top:1px solid var(--line);padding:10px 0">
          <label class="ck"><input type="checkbox" name="pay_aamar_on" value="1" @checked($v('pay_aamar_on')) style="width:auto;margin:0"> <b>aamarPay</b></label>
          <label class="ck" style="margin:6px 0"><input type="hidden" name="pay_aamar_sandbox" value="0"><input type="checkbox" name="pay_aamar_sandbox" value="1" @checked((int) setting('pay_aamar_sandbox', 1)) style="width:auto;margin:0"> Test mode (sandbox) — untick when you go live</label>
          <label class="f">Store ID<input name="pay_aamar_store" value="{{ $v('pay_aamar_store') }}" maxlength="80" autocomplete="off"></label>
          <label class="f">Signature key<input name="pay_aamar_key" value="" autocomplete="off" placeholder="{{ setting('pay_aamar_key') ? '•••••••• saved' : 'Paste the signature key' }}"></label>
          @if(setting('pay_aamar_key'))<label class="ck muted"><input type="checkbox" name="pay_aamar_key_clear" value="1"> Remove the saved key</label>@endif
        </div>
        <p class="muted" style="margin:0">Other gateways (Stripe, PayPal, Razorpay …) are not connected yet — tell me which one you need.</p>
      </div>
      <div class="box">
        <h2>What customers see now</h2>
        @forelse(\App\Services\Payments::methods() as $mk => $mm)
          <div style="padding:4px 0"><span class="pill ok">on</span> <b>{{ $mm['label'] }}</b></div>
        @empty
          <p class="muted">Nothing is switched on yet.</p>
        @endforelse
        <p class="muted" style="margin:8px 0 0">Pending orders: <b>{{ \App\Models\FormSubmission::where('payment_status', 'pending')->count() }}</b> · <a href="/admin/leads">open the inbox</a></p>
      </div>
    </div>
  </div>
@elseif($tab === 'automation')
  <div class="grid g2" style="align-items:start">
    <div>
      <div class="box">
        <h2>Connect n8n</h2>
        <p class="muted" style="margin-top:0">In n8n add a <b>Webhook</b> node (method POST), copy its <b>Production URL</b> and paste it here. Every new lead, order and status change is sent to it as JSON — together with a ready-made <code>auto_reply</code> text — so n8n can message the client on WhatsApp, email or Messenger straight away.</p>
        <label class="f">n8n webhook address (Production URL)<input type="url" name="n8n_url" value="{{ $v('n8n_url') }}" maxlength="500" placeholder="https://your-n8n.example.com/webhook/ariful-leads"></label>
        <label class="f">Secret <span class="muted">(optional — sent as the header <code>X-Webhook-Secret</code>; check it in n8n to be sure the call is from this site)</span><input name="n8n_secret" value="{{ $v('n8n_secret') }}" maxlength="120" autocomplete="off"></label>
        <b>Send n8n these events</b>
        @php($evOn = array_filter(explode(',', (string) setting('n8n_events', \App\Services\Automation::DEFAULT_EVENTS))))
        @foreach(\App\Services\Automation::EVENTS as $ek => $el)
          <label class="ck" style="margin:6px 0"><input type="checkbox" name="n8n_events[]" value="{{ $ek }}" @checked(in_array($ek, $evOn, true)) style="width:auto;margin:0"> <span><code>{{ $ek }}</code> — {{ $el }}</span></label>
        @endforeach
      </div>
      <div class="box">
        <h2>Automatic reply to a new client</h2>
        <label class="ck" style="margin:8px 0"><input type="hidden" name="auto_reply_on" value="0"><input type="checkbox" name="auto_reply_on" value="1" @checked((int) setting('auto_reply_on', 1)) style="width:auto;margin:0"> <span><b>Prepare an auto-reply text for every new lead</b> <span class="muted">— sent to n8n as <code>auto_reply</code>; n8n decides where to send it</span></span></label>
        <label class="f">Message <span class="muted">(you can use {name} {service} {phone} {email} {site})</span><textarea name="auto_reply_text" rows="5" maxlength="1000" placeholder="{{ \App\Services\Automation::DEFAULT_REPLY }}">{{ $v('auto_reply_text') }}</textarea></label>
        <p class="muted" style="margin:0">Preview: <i>{{ \App\Services\Automation::replyText(['name' => 'Rahim', 'service' => 'Facebook Ads']) ?: 'Auto-reply is off.' }}</i></p>
      </div>
    </div>
    <div>
      <div class="box">
        <h2>Let n8n write back to the site</h2>
        <p class="muted" style="margin-top:0">n8n can create leads from incoming messages (WhatsApp, Messenger, email), log “auto-reply sent” on the lead, and move it to “Contacted”. Every call needs this API key in the header <code>Authorization: Bearer …</code>.</p>
        @if(\App\Services\Automation::token())
          <label class="f">Your API key<input readonly value="{{ \App\Services\Automation::token() }}" onclick="this.select()" style="font-family:ui-monospace,Consolas,monospace"></label>
        @else
          <p class="pill warn" style="display:inline-block">No API key yet — press “Create API key” below.</p>
        @endif
        <div class="muted" style="font-size:13px;line-height:1.7">
          <code>POST {{ url('/api/n8n/leads') }}</code> — new lead <i>(name, phone, email, message, service, channel)</i><br>
          <code>POST {{ url('/api/n8n/leads/{id}/notes') }}</code> — add a note <i>(body)</i><br>
          <code>PATCH {{ url('/api/n8n/leads/{id}') }}</code> — <i>status</i> (new · contacted · qualified · unqualified · converted · closed), <i>follow_up_at</i><br>
          <code>GET {{ url('/api/n8n/leads/{id}') }}</code> · <code>GET {{ url('/api/n8n/ping') }}</code>
        </div>
      </div>
      <div class="box">
        <h2>What n8n receives</h2>
<pre style="margin:0;white-space:pre-wrap;font-size:12px;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:10px">{
  "event": "lead.created",
  "auto_reply": "Hi Rahim! Thanks for contacting …",
  "lead": { "id": 12, "name": "Rahim", "phone": "01712…",
            "whatsapp": "8801712…", "email": "…",
            "service": "Facebook Ads", "source": "facebook",
            "data": { … }, "admin_url": "…" },
  "callbacks": { "note": "…/notes", "update": "…" },
  "site": "{{ url('/') }}"
}</pre>
        <p class="muted" style="margin:8px 0 0">Tip: in n8n use the <b>WhatsApp</b> / <b>Gmail</b> node with <code>@{{ $json.body.lead.whatsapp }}</code> and <code>@{{ $json.body.auto_reply }}</code>.</p>
      </div>
    </div>
  </div>

@elseif($tab === 'chatbot')
  @php($prov = $v('chat_provider', 'none'))
  <div class="grid g2" style="align-items:start">
    <div>
      <div class="box">
        <h2>Website chatbot</h2>
        <label class="ck" style="margin:8px 0"><input type="hidden" name="chat_on" value="0"><input type="checkbox" name="chat_on" value="1" @checked((int) setting('chat_on', 1)) style="width:auto;margin:0"> <span><b>Show the chat bubble on my website</b></span></label>
        <label class="f">Chat title<input name="chat_name" value="{{ $v('chat_name') }}" maxlength="60" placeholder="Chat with Ariful"></label>
        <label class="f">First message<input name="chat_welcome" value="{{ $v('chat_welcome') }}" maxlength="300" placeholder="Hi! 👋 Ask me anything about my services, prices or courses."></label>
        <label class="ck" style="margin:8px 0"><input type="hidden" name="chat_capture" value="0"><input type="checkbox" name="chat_capture" value="1" @checked((int) setting('chat_capture', 1)) style="width:auto;margin:0"> <span>After 2 questions, ask the visitor to leave a phone / email <span class="muted">(becomes a lead in your inbox and goes to n8n)</span></span></label>
        <div class="grid g2"><label class="f">Open by itself after (seconds, 0 = never)<input type="number" min="0" max="120" name="chat_auto_open" value="{{ $v('chat_auto_open', 0) }}"></label>
        <label class="f">Max questions per day<input type="number" min="10" max="5000" name="chat_daily_limit" value="{{ $v('chat_daily_limit', 300) }}"></label></div>
        <div class="grid g2"><label class="f">Keep chat history for (days) <span class="muted">(then deleted automatically)</span><input type="number" min="1" max="365" name="chat_keep_days" value="{{ $v('chat_keep_days', 7) }}"></label>
        <label class="f">Bot stays quiet after your reply (minutes)<input type="number" min="1" max="240" name="chat_human_mins" value="{{ $v('chat_human_mins', 10) }}"></label></div>
        <label class="f">Note shown to the visitor while you are answering<input name="chat_wait_text" value="{{ $v('chat_wait_text') }}" maxlength="200" placeholder="Message sent. I will reply right here shortly."></label>
        <p class="muted" style="margin:4px 0 0">Read and answer chats in <a href="/admin/chats">Inbox &rarr; Chat log</a>.</p>
      </div>
      <div class="box">
        <h2>Which AI answers?</h2>
        <p class="muted" style="margin-top:0">Pick any model. Your key is stored on your server only and is never shown to visitors.</p>
        <label class="f">AI service<select name="chat_provider">@foreach(\App\Services\ChatBot::PROVIDERS as $pk => $pl)<option value="{{ $pk }}" @selected($prov === $pk)>{{ $pl }}</option>@endforeach</select></label>
        <label class="f">API key <span class="muted">(leave empty to keep the saved one)</span><input name="chat_api_key" value="" autocomplete="off" placeholder="{{ setting('chat_api_key') ? '•••••••• saved' : 'Paste the key from your AI account' }}"></label>
        @if(setting('chat_api_key'))<label class="ck muted"><input type="checkbox" name="chat_api_key_clear" value="1"> Remove the saved key</label>@endif
        <label class="f">Model name <span class="muted">(empty = a good default: Claude → {{ \App\Services\ChatBot::DEFAULT_MODELS['anthropic'] }}, OpenAI → {{ \App\Services\ChatBot::DEFAULT_MODELS['openai'] }}, Gemini → {{ \App\Services\ChatBot::DEFAULT_MODELS['gemini'] }})</span><input name="chat_model" value="{{ $v('chat_model') }}" maxlength="120"></label>
        <label class="f">Service address <span class="muted">(only for “OpenAI-compatible”: OpenRouter <code>https://openrouter.ai/api/v1</code> · Groq <code>https://api.groq.com/openai/v1</code> · DeepSeek <code>https://api.deepseek.com/v1</code> · Ollama <code>http://localhost:11434/v1</code>)</span><input type="url" name="chat_base_url" value="{{ $v('chat_base_url') }}" maxlength="300" placeholder="https://api.openai.com/v1"></label>
        <label class="f">n8n chat webhook <span class="muted">(only for “My n8n workflow” — we send the question, n8n answers <code>{"reply": "…"}</code>)</span><input type="url" name="chat_n8n_url" value="{{ $v('chat_n8n_url') }}" maxlength="500" placeholder="https://your-n8n.example.com/webhook/chat"></label>
      </div>
    </div>
    <div>
      <div class="box">
        <h2>Menu &amp; automatic replies <span class="muted" style="font-weight:400">(works without any AI)</span></h2>
        <p class="muted" style="margin-top:0">When a visitor says “salam” or “hi”, the bot greets back and shows this numbered menu with buttons. The visitor can type the number or tap a button, or just type a word (e.g. “facebook ad”) and the bot finds the best match from the <b>keywords</b>. Everything you write here is answered by the bot itself — no AI needed. If you connect an AI later, greetings and numbers still use this menu and the AI answers everything else.</p>
        <label class="f">Reply to “Assalamu alaikum”<input name="chat_greet_salam" value="{{ $v('chat_greet_salam') }}" maxlength="300" placeholder="{{ \App\Services\ChatBot::DEFAULT_SALAM }}"></label>
        <label class="f">Reply to “Hi / Hello”<input name="chat_greet_hello" value="{{ $v('chat_greet_hello') }}" maxlength="300" placeholder="{{ \App\Services\ChatBot::DEFAULT_HELLO }}"></label>
        <label class="f">Line above the menu<input name="chat_menu_intro" value="{{ $v('chat_menu_intro') }}" maxlength="300" placeholder="{{ \App\Services\ChatBot::DEFAULT_INTRO }}"></label>
        <label class="f">Line added under every answer <span class="muted">({wa} = your WhatsApp link)</span><input name="chat_footer" value="{{ $v('chat_footer') }}" maxlength="300" placeholder="{{ \App\Services\ChatBot::DEFAULT_FOOTER }}"></label>
        <label class="f">When the bot does not understand <span class="muted">(menu and WhatsApp link are added automatically)</span><textarea name="chat_fallback" rows="2" maxlength="600" placeholder="{{ \App\Services\ChatBot::DEFAULT_FALLBACK }}">{{ $v('chat_fallback') }}</textarea></label>
        <input type="hidden" name="menu_posted" value="1">
        <b>Menu items</b> <span class="muted">— number = position in this list</span>
        <div id="mnu">
          @foreach(\App\Services\ChatBot::menuItems() as $mi)
          <div class="mrow">
            <div class="mhead"><span class="mno"></span><input name="menu_title[]" value="{{ $mi['title'] }}" maxlength="80" placeholder="Title, e.g. ফেসবুক অ্যাড"><button type="button" class="btn g s" data-mv="-1" title="Move up">↑</button><button type="button" class="btn g s" data-mv="1" title="Move down">↓</button><button type="button" class="btn g s" data-rm title="Remove">✕</button></div>
            <input name="menu_kw[]" value="{{ $mi['keywords'] }}" maxlength="400" placeholder="Keywords (comma separated): facebook ad, ফেসবুক অ্যাড, fb">
            <textarea name="menu_reply[]" rows="3" maxlength="1500" placeholder="The answer the bot sends">{{ $mi['reply'] }}</textarea>
          </div>
          @endforeach
        </div>
        <button type="button" class="btn g s" id="mnuAdd">+ Add menu item</button>
        <style>.mrow{border:1px solid var(--line);border-radius:12px;padding:10px;margin:10px 0;display:grid;gap:8px;background:#f8fafc}.mhead{display:flex;gap:6px;align-items:center}.mhead input{flex:1}.mno{font-weight:700;min-width:26px}</style>
        <script>
        (function(){var box=document.getElementById('mnu');
          function num(){[].forEach.call(box.children,function(r,i){r.querySelector('.mno').textContent=(i+1)+'.';});}
          box.addEventListener('click',function(e){var r=e.target.closest('.mrow');if(!r)return;
            if(e.target.hasAttribute('data-rm')){r.remove();}
            var d=e.target.getAttribute('data-mv');if(d){var s=d>0?r.nextElementSibling:r.previousElementSibling;if(s){d>0?box.insertBefore(s,r):box.insertBefore(r,s);}}
            num();});
          document.getElementById('mnuAdd').addEventListener('click',function(){var t=box.firstElementChild;var n;
            if(t){n=t.cloneNode(true);[].forEach.call(n.querySelectorAll('input,textarea'),function(i){i.value='';});}
            else{n=document.createElement('div');n.className='mrow';n.innerHTML='<div class="mhead"><span class="mno"></span><input name="menu_title[]" maxlength="80" placeholder="Title"><button type="button" class="btn g s" data-mv="-1">↑</button><button type="button" class="btn g s" data-mv="1">↓</button><button type="button" class="btn g s" data-rm>✕</button></div><input name="menu_kw[]" maxlength="400" placeholder="Keywords (comma separated)"><textarea name="menu_reply[]" rows="3" maxlength="1500" placeholder="The answer the bot sends"></textarea>';}
            box.appendChild(n);num();n.querySelector('input').focus();});
          num();})();
        </script>
      </div>      <div class="box">
        <h2>What the bot knows</h2>
        <label class="f">Knowledge <span class="muted">(services, prices, offers, FAQs — one fact per line. The bot answers only from this.)</span><textarea name="chat_knowledge" rows="12">{{ $v('chat_knowledge') ?: \App\Services\ChatBot::DEFAULT_KNOWLEDGE }}</textarea></label>
        <label class="f">Rules for the bot <span class="muted">(tone, language, what it must never do — empty = recommended rules)</span><textarea name="chat_system" rows="6" placeholder="{{ \Illuminate\Support\Str::limit(\App\Services\ChatBot::DEFAULT_SYSTEM, 140) }}">{{ $v('chat_system') }}</textarea></label>
      </div>
    </div>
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
@if($tab === 'automation')
<div class="box" style="margin-top:22px;max-width:860px">
  <h2>Test &amp; tools</h2>
  <p class="muted" style="margin-top:0">These buttons use the values you have <b>saved</b>. Save first, then test.</p>
  <div class="row" style="gap:10px;flex-wrap:wrap">
    <form method="post" action="/admin/settings/n8n-test">@csrf<button class="btn s" @disabled(! \App\Services\Automation::url())>Send a test lead to n8n</button></form>
    <form method="post" action="/admin/settings/n8n-token" onsubmit="return {{ \App\Services\Automation::token() ? "confirm('Make a new key? The old key stops working — update it in n8n.')" : 'true' }}">@csrf<button class="btn g s">{{ \App\Services\Automation::token() ? 'Make a new API key' : 'Create API key' }}</button></form>
    <a class="btn g s" href="/admin/settings/n8n-workflow.json">Download a starter n8n workflow</a>
  </div>
  <p class="muted" style="margin:10px 0 0">The starter workflow (import it in n8n → ⋯ → Import from file) receives a lead, writes “auto-reply prepared” on the lead, and marks it “Contacted”. Add your WhatsApp / Gmail node in the middle to actually send the message.</p>
</div>
@endif
@if($tab === 'chatbot')
<div class="box" style="margin-top:22px;max-width:860px">
  <h2>Try the bot</h2>
  <p class="muted" style="margin-top:0">Uses the saved settings. Nothing is logged for tests.</p>
  <form id="cbtest" class="row" onsubmit="return cbTest(event)">@csrf<input class="in" id="cbq" placeholder="Ask something, e.g. “Facebook ad er price koto?”" style="flex:1;min-width:240px"><button class="btn s">Ask</button></form>
  <div id="cba" class="muted" style="margin-top:10px;white-space:pre-wrap"></div>
  <script>function cbTest(e){e.preventDefault();var a=document.getElementById('cba');a.textContent='…';fetch('/admin/settings/chat-test',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('#cbtest [name=_token]').value,'Accept':'application/json'},body:JSON.stringify({q:document.getElementById('cbq').value})}).then(function(r){return r.json()}).then(function(j){a.textContent=j.reply||j.message||'No answer'}).catch(function(){a.textContent='Could not reach the bot.'});return false}</script>
</div>
@php($chats = \Illuminate\Support\Facades\DB::table('chat_messages')->orderByDesc('id')->limit(40)->get())
<div class="box" style="margin-top:22px;max-width:860px">
  <h2>Recent conversations <span class="muted" style="font-weight:400">· {{ \Illuminate\Support\Facades\DB::table('chat_messages')->where('role', 'user')->where('created_at', '>=', now()->startOfDay())->count() }} questions today</span></h2>
  @forelse($chats->groupBy('session_id') as $sid => $msgs)
    <div style="border-top:1px solid var(--line);padding:8px 0">
      <span class="muted" style="font-size:12px">{{ \Illuminate\Support\Carbon::parse($msgs->last()->created_at)->diffForHumans() }} · {{ \Illuminate\Support\Str::limit($msgs->first()->page_url ?? '', 60) }}</span>
      @foreach($msgs->reverse() as $m)<div><b>{{ $m->role === 'user' ? 'Visitor' : 'Bot' }}:</b> {{ \Illuminate\Support\Str::limit($m->content, 220) }}</div>@endforeach
    </div>
  @empty
    <p class="muted">No conversations yet.</p>
  @endforelse
</div>
@endif
@endsection
