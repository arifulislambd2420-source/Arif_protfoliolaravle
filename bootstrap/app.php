<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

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
