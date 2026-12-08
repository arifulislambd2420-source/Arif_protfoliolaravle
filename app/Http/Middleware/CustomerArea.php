<?php

namespace App\Http\Middleware;

use App\Services\Accounts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Guards the customer pages. Uses only the "customer" guard, never the admin one.
 *   customer.area:auth   → must be a signed-in customer (otherwise → login)
 *   customer.area:guest  → login / register pages: signed-in customers go to My Account
 */
class CustomerArea
{
    public function handle(Request $request, Closure $next, string $mode = 'auth')
    {
        abort_unless(Accounts::on(), 404);
        $g = Auth::guard('customer');

        if ($mode === 'guest') {
            return $g->check() ? redirect('/account') : $next($request);
        }
        if (! $g->check()) {
            return redirect('/account/login'.($request->isMethod('get') && ! $request->ajax() ? '?next='.rawurlencode($request->getRequestUri()) : ''));
        }
        if (! $g->user()->is_active) {
            $g->logout();
            $request->session()->regenerateToken();

            return redirect('/account/login')->withErrors(['email' => 'This account has been switched off. Please contact us.']);
        }

        return $next($request);
    }
}
