<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Global middleware (runs before routing, so it also catches addresses that no longer exist).
 * One cached array lookup per page view; the database is touched only when a rule matches.
 */
class HandleRedirects
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }
        $path = Redirect::normalize($request->getPathInfo());
        if ($path === '/' || str_starts_with($path, '/admin')) {
            return $next($request);
        }

        try {
            $map = Redirect::map();
        } catch (\Throwable $e) {
            return $next($request); // e.g. table not migrated yet — never take the site down
        }
        if (! isset($map[$path])) {
            return $next($request);
        }

        $rule = $map[$path];
        $final = Redirect::resolve($path, $map);
        if ($final && $final['loop']) {
            return $next($request); // a broken chain must not trap visitors
        }
        DB::table('redirects')->where('id', $rule['id'])->update(['hits' => DB::raw('hits + 1'), 'last_hit_at' => now()]);

        $to = $final['to'] ?? $rule['to'];
        $qs = $request->getQueryString();
        if ($qs && ! str_contains($to, '?')) {
            $to .= '?'.$qs; // keep utm_/fbclid/gclid so campaign tracking survives the redirect
        }

        // browsers keep a 301 forever; telling them not to means an undone or reversed rule can never trap a visitor in a loop
        return redirect($to, $rule['code'])->withHeaders(['Cache-Control' => 'no-store, max-age=0']);
    }
}
