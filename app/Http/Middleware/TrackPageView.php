<?php

namespace App\Http\Middleware;

use App\Services\Tracking;
use Closure;
use Illuminate\Http\Request;

class TrackPageView
{
    public function handle(Request $request, Closure $next)
    {
        $id = Tracking::id();
        view()->share('pageEventId', $id);
        $editing = $request->has('_editor') && auth()->check();
        if ($request->isMethod('get') && ! $editing) {
            $this->rememberSource($request);
            if (setting('capi_pageview')) {
                Tracking::send('PageView', $id, $request);
            }
        }

        return $next($request);
    }

    /** First touch wins: where did this visitor come from? Stored in the session, copied onto the lead. */
    private function rememberSource(Request $request): void
    {
        if ($request->session()->has('attr') || $request->hasHeader('X-Requested-With')) {
            return;
        }
        $ref = (string) $request->headers->get('referer', '');
        $refHost = $ref ? strtolower(preg_replace('/^www\./', '', (string) parse_url($ref, PHP_URL_HOST))) : '';
        $own = strtolower(preg_replace('/^www\./', '', $request->getHost()));
        if ($refHost === $own) {
            $refHost = '';
        }

        $source = $request->query('utm_source');
        $medium = $request->query('utm_medium');
        if (! $source) {
            $source = match (true) {
                $request->query('fbclid') !== null => 'facebook',
                $request->query('gclid') !== null => 'google',
                $request->query('ttclid') !== null => 'tiktok',
                $refHost !== '' => $refHost,
                default => 'direct',
            };
            $medium = $medium ?: ($request->query('fbclid') || $request->query('gclid') || $request->query('ttclid') ? 'paid' : ($refHost ? 'referral' : null));
        }

        $request->session()->put('attr', [
            'source' => mb_substr((string) $source, 0, 100), 'medium' => $medium ? mb_substr((string) $medium, 0, 100) : null,
            'campaign' => ($c = $request->query('utm_campaign')) ? mb_substr((string) $c, 0, 150) : null,
            'referrer' => $ref ? mb_substr($ref, 0, 500) : null,
        ]);
    }
}
