@php
    // Cookie pop-up: on by default; text, button and "re-ask everyone" are set in Admin > Legal & cookies.
    $__ccPreview = request()->has('cookie_preview');
    $__ccOn = (int) setting('cookie_on', 1) === 1
        && ! request()->is('admin*')
        && ($__ccPreview || ! preg_match('/bot|crawl|spider|slurp|lighthouse|pagespeed|headless|facebookexternalhit|preview/i', (string) request()->userAgent()));
    $__ccV = max(1, (int) setting('cookie_version', 1));
    $__ccBlock = (int) setting('cookie_block', 1) === 1;
    $__ccTitle = trim((string) setting('cookie_title', '')) ?: 'We use cookies 🍪';
    $__ccText = trim((string) setting('cookie_text', '')) ?: 'This website uses cookies to make it work, to understand how it is used and to measure our ads. By clicking "I agree" you accept our cookies, the Privacy Policy and the Terms & Conditions.';
    $__ccBtn = trim((string) setting('cookie_accept', '')) ?: 'I agree';
@endphp
@if($__ccOn)
<div class="cc-ov{{ $__ccBlock ? ' blk' : '' }}" id="ccOv" data-v="{{ $__ccV }}" data-preview="{{ $__ccPreview ? 1 : 0 }}" role="dialog" aria-modal="true" aria-labelledby="ccT" aria-describedby="ccD" hidden>
  <div class="cc-box">
    <div class="cc-ic" aria-hidden="true">🍪</div>
    <h2 id="ccT">{{ $__ccTitle }}</h2>
    <p id="ccD">{{ $__ccText }}</p>
    <p class="cc-links"><a href="/privacy-policy" target="_blank" rel="noopener">Privacy Policy</a> · <a href="/terms-and-conditions" target="_blank" rel="noopener">Terms &amp; Conditions</a> · <a href="/cookie-policy" target="_blank" rel="noopener">Cookie Policy</a></p>
    <button type="button" class="cc-btn" id="ccOk">{{ $__ccBtn }}</button>
  </div>
</div>
<script>(function(){var o=document.getElementById("ccOv");if(!o)return;var ok=new RegExp("(?:^|; )cc_v"+o.getAttribute("data-v")+"=1").test(document.cookie);if(ok&&o.getAttribute("data-preview")!=="1")return;o.hidden=false;document.documentElement.classList.add("cc-lock");if(o.className.indexOf("blk")>-1)document.documentElement.classList.add("cc-blk");})();</script>
@endif
