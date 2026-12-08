<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('admin.pagination');
        \Illuminate\Pagination\Paginator::defaultSimpleView('admin.pagination');

        // Each public endpoint has its OWN counter per visitor (a plain 	hrottle:10,1 shares one counter across all routes).
        foreach (['form' => 10, 'unlock' => 10, 'chat' => 20, 'chat-lead' => 5, 'chat-poll' => 30, 'track' => 120, 'n8n-api' => 120, 'pay' => 60] as $name => $max) {
            \Illuminate\Support\Facades\RateLimiter::for($name, fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinute($max)->by($name.'|'.$r->ip()));
        }
        // customer accounts: [attempts, minutes]
        foreach (['acct-login' => [10, 1], 'acct-register' => [8, 10], 'acct-forgot' => [5, 10], 'acct-link' => [20, 1], 'acct-reset' => [10, 1],
            'acct-mail' => [3, 5], 'acct-wa-send' => [3, 5], 'acct-wa-check' => [10, 5], 'acct-pw' => [6, 1]] as $name => [$max, $mins]) {
            \Illuminate\Support\Facades\RateLimiter::for($name, fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinutes($mins, $max)->by($name.'|'.$r->ip()));
        }
    }
}
