<?php

namespace App\Http\Middleware;

use App\Services\Nav;
use Closure;
use Illuminate\Http\Request;

/** A page switched off in Admin > Menu & pages answers "not found" to visitors (signed-in admins can still preview it). */
class PageSwitch
{
    public function handle(Request $request, Closure $next)
    {
        if (Nav::pageOff($request->segment(1)) && ! auth()->check()) {
            abort(404);
        }

        return $next($request);
    }
}
