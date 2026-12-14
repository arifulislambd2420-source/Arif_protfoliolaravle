<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/** Checks the signed-in admin's role against the page they are opening. */
class AdminAccess
{
    /** First URL segment after /admin → required ability (null = any signed-in admin). */
    private const MAP = [
        '' => 'dashboard', 'search' => 'dashboard',
        'editor' => 'editor', 'contents' => 'editor', 'inline' => 'editor',
        'media' => 'media',
        'leads' => 'leads', 'submissions' => 'leads', 'requests' => 'leads', 'chats' => 'leads',
        'inbox-settings' => 'inbox_settings',
        'customers' => 'leads', 'legal' => 'marketing', 'menu' => 'editor',
        'settings' => 'marketing', 'forms' => 'marketing', 'redirects' => 'marketing',
        'courses' => 'content', 'videos' => 'content', 'posts' => 'content',
        'services' => 'content', 'projects' => 'content', 'cases' => 'content', 'reviews' => 'content', 'products' => 'content',
        'admins' => 'users',
        'activity' => 'activity',
        'account' => null, 'notifications' => null,
    ];

    /** Required ability for an /admin/... path, or ['*'] when only a Super Admin may open it. */
    public static function abilityFor(string $path): string|array|null
    {
        $path = trim(preg_replace('#^/?admin/?#', '', '/'.ltrim($path, '/')), '/');
        $seg = explode('/', $path);
        $first = $seg[0] ?? '';

        // form submissions/export belong to leads; the form builder itself is marketing
        if ($first === 'forms' && in_array($seg[2] ?? '', ['submissions', 'export'], true)) {
            return 'leads';
        }
        // the media picker feeds image fields everywhere
        if ($first === 'media' && ($seg[1] ?? '') === 'json') {
            return ['media', 'content', 'editor', 'marketing'];
        }

        return array_key_exists($first, self::MAP) ? self::MAP[$first] : ['*'];
    }

    public static function permits(User $user, string $path): bool
    {
        $need = self::abilityFor($path);
        if ($need === null) {
            return true;
        }
        if ($need === ['*']) {
            return $user->isSuper();
        }

        return is_array($need) ? $user->allowsAny($need) : $user->allows($need);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            // with a private sign-in address the admin simply "does not exist" for visitors (the address is never revealed)
            abort_if(\App\Http\Controllers\Admin\AuthController::customPath() !== '', 404);

            return redirect()->route('login');
        }
        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect(\App\Http\Controllers\Admin\AuthController::loginUrl())->withErrors(['email' => 'This account is disabled.']);
        }
        if (! self::permits($user, $request->path())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Your role cannot do this.'], 403);
            }

            return response()->view('admin.forbidden', ['need' => self::abilityFor($request->path())], 403);
        }

        return $next($request);
    }
}
