@php($ev = session('track'))
<script>
window.__track = {pageId: @json($pageEventId ?? null), meta: @json((bool) setting('meta_pixel_id')), ga: @json((bool) (setting('ga4_id') || setting('gtm_id'))), tt: @json((bool) setting('tiktok_pixel_id'))};
window.dataLayer = window.dataLayer || [];
// One call → Meta Pixel + GA4/GTM + TikTok in the browser AND Meta CAPI/GA4 MP on the server (same event_id).
window.track = function (event, params, id) {
  params = params || {}; id = id || (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '' + Math.random());
  if (window.fbq) fbq(['PageView','Lead','Contact','Purchase','ViewContent','InitiateCheckout','AddToCart','CompleteRegistration','Schedule','Subscribe','SubmitApplication','AddPaymentInfo','Search','StartTrial','FindLocation','CustomizeProduct','AddToWishlist','Donate'].includes(event) ? 'track' : 'trackCustom', event, params, {eventID: id});
  if (window.gtag) gtag('event', event, params);
  dataLayer.push(Object.assign({event: event, event_id: id}, params));
  if (window.ttq) ttq.track(event, params, {event_id: id});
  return id;
};
// evt('video_play', {...}): looks the event up in Settings > Tracking (on/off, name, pages), then sends it to the browser pixels and the server.
window.__ev = @json(\App\Services\EventMap::browser());
window.evt = function (key, params, browserOnly) {
  var c = (window.__ev || {})[key]; if (!c) return null;
  if (c.pages && c.pages.length && !c.pages.some(function (p) { return location.pathname.indexOf(p) === 0; })) return null;
  var id = track(c.name, params || {}); if (!browserOnly) trackServer(c.name, params || {}, id); return id;
};
window.trackServer = function (event, params, id) {
  navigator.sendBeacon('/t', new Blob([JSON.stringify({event: event, id: id, url: location.href, params: params || {}})], {type: 'application/json'}));
};
</script>
@if(setting('gtm_id'))
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ setting('gtm_id') }}');</script>
@endif
@if(setting('ga4_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('ga4_id') }}"></script>
<script>function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ setting('ga4_id') }}');</script>
@endif
@if(setting('meta_pixel_id'))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','{{ setting('meta_pixel_id') }}');fbq('track','PageView',{},{eventID:@json($pageEventId ?? null)});</script>
@endif
@if(setting('tiktok_pixel_id'))
<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=d.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=d.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('{{ setting('tiktok_pixel_id') }}');ttq.page();}(window,document,'ttq');</script>
@endif
@if($ev && $ev['event'])
<script>window.addEventListener('load',function(){track(@json($ev['event']),{},@json($ev['id']))});</script>
@endif
{!! setting('head_code') !!}
