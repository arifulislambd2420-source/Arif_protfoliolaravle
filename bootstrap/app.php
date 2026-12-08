<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// A deploy replaces the code but not bootstrap/cache. If a cached config / routes file is older than the files it was built
// from, it is stale (that caused "Auth guard [customer] is not defined"): delete it so Laravel rebuilds from the real files.
(function () {
    $root = dirname(__DIR__);
    $newest = function (array $globs) use ($root) {
        $t = 0;
        foreach ($globs as $g) {
            foreach (glob($root.'/'.$g) ?: [] as $f) {
                $t = max($t, (int) @filemtime($f));
            }
        }

        return $t;
    };
    $config = __DIR__.'/cache/config.php';
    if (is_file($config) && (int) @filemtime($config) <= $newest(['config/*.php', '.env', 'composer.lock'])) {
        @unlink($config);
    }
    foreach (glob(__DIR__.'/cache/routes-*.php') ?: [] as $routes) {
        if ((int) @filemtime($routes) <= $newest(['routes/*.php', 'app/Http/Controllers/*.php', 'app/Http/Controllers/*/*.php'])) {
            @unlink($routes);
        }
    }
})();
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'track' => \App\Http\Middleware\TrackPageView::class,
            'admin.access' => \App\Http\Middleware\AdminAccess::class,
            'page.on' => \App\Http\Middleware\PageSwitch::class,
            'customer.area' => \App\Http\Middleware\CustomerArea::class,
        ]);
        // runs before routing so redirects also catch addresses that no longer exist
        $middleware->append(\App\Http\Middleware\HandleRedirects::class);
        // pixel cookies are set by JS, so they must not be decrypted
        $middleware->encryptCookies(except: ['_fbp', '_fbc', '_ga', '_ttp']);
        $middleware->validateCsrfTokens(except: ['t', 'api/*', 'chat', 'chat/*', 'pay/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // remember missing pages for the Redirects screen; returning null keeps the normal 404 page
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            \App\Models\NotFoundLog::note($request);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
