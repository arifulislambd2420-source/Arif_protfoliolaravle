@php
    // Round "follow me" button that spins; it opens a fan of your social icons. Links come from your footer / Settings > SEO.
    $__sl = [];
    $__add = function ($label, $url, $bg, $img = null, $svg = null, $txt = null) use (&$__sl) {
        $url = trim((string) $url);
        if ($url !== '' && $url !== '#') {
            $__sl[] = compact('label', 'url', 'bg', 'img', 'svg', 'txt');
        }
    };
    $__wa = \App\Services\LeadParser::waNumber(setting('whatsapp'));
    $__add('WhatsApp', cms_link('layout.footer.l5') !== '#' ? cms_link('layout.footer.l5') : ($__wa ? 'https://wa.me/'.$__wa : ''), '#25d366', cms_img('layout.footer.i5'));
    $__add('Facebook', social_link('layout.footer.l1', 'social_facebook'), '#0866ff', cms_img('layout.footer.i1'));
    $__add('Instagram', social_link('layout.footer.l2', 'social_instagram'), 'linear-gradient(45deg,#f09433,#dc2743,#bc1888)', cms_img('layout.footer.i2'));
    $__add('YouTube', social_link('layout.footer.l3', 'social_youtube'), '#ff0000', cms_img('layout.footer.i3'));
    $__add('TikTok', social_link('layout.footer.l4', 'social_tiktok'), '#111111', cms_img('layout.footer.i4'));
    $__add('LinkedIn', setting('social_linkedin'), '#0a66c2', null, 'M20.4 20.5h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6c.5-.9 1.6-1.8 3.4-1.8 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.1 2.1 2.1 0 0 1 0 4.1zM7.1 20.5H3.6V9h3.5v11.5z');
    $__add('X', setting('social_x'), '#111111', null, 'M18.2 2.3h3.3l-7.2 8.3 8.5 11.2h-6.7l-5.2-6.8-6 6.8H1.6l7.7-8.8L1.2 2.3H8l4.7 6.2 5.5-6.2zm-1.2 17.5h1.8L7 4.2H5.1L17 19.8z');
    $__add('Facebook profile', setting('social_facebook_profile'), '#1877f2', null, 'M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z');
    $__right = setting('social_launcher_side') === 'right';
    // two rings: the first 4 icons close to the button, the rest further out (44px between icons)
    $__pos = [];
    foreach (array_chunk(array_keys($__sl), 4) as $__ri => $__ids) {
        $__r = 98 + $__ri * 74;
        $__n = count($__ids);
        $__span = $__n > 1 ? min(90, ($__n - 1) * (54 / $__r) * 57.3 + 2) : 0;
        $__start = 45 - $__span / 2 + ($__ri ? 6 : 0);
        foreach ($__ids as $__k => $__id) {
            $__a = deg2rad($__n > 1 ? $__start + $__k * ($__span / ($__n - 1)) : 45);
            $__pos[$__id] = [round(cos($__a) * $__r) * ($__right ? -1 : 1), -round(sin($__a) * $__r)];
        }
    }
@endphp
@if($__sl)
<div class="sl {{ $__right ? 'r' : '' }}" id="sl">
  <div class="sl-fan" id="slFan">
    @foreach($__sl as $__i => $__s)
      <a class="sl-i" href="{{ $__s['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $__s['label'] }}" title="{{ $__s['label'] }}" style="--x:{{ $__pos[$__i][0] }}px;--y:{{ $__pos[$__i][1] }}px;--d:{{ $__i * 45 }}ms;background:{{ $__s['bg'] }}">
        @if($__s['img'])<img src="{{ $__s['img'] }}" alt="" loading="lazy" style="filter:brightness(0) invert(1);width:22px;height:22px;object-fit:contain">@elseif($__s['svg'])<svg viewBox="0 0 24 24" width="20" height="20" fill="#fff" aria-hidden="true"><path d="{{ $__s['svg'] }}"/></svg>@endif
      </a>
    @endforeach
  </div>
  <button type="button" class="sl-b" id="slBtn" aria-expanded="false" aria-controls="slFan" aria-label="Follow me on social media">
    <span class="sl-ring" aria-hidden="true"></span>
    <span class="sl-core" aria-hidden="true">
      <svg class="sl-ic" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
      <svg class="sl-x" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </span>
  </button>
</div>
@endif
