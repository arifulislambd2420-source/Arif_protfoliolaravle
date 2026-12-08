<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;

/** What to run after every deploy: add new database tables/columns (never deletes data), link uploads, clear caches. */
class Deploy
{
    /** The secret from .env (read from the file too, because env() is empty while the config is cached). */
    public static function token(): string
    {
        $t = (string) config('app.deploy_token');
        if ($t === '' && is_file(base_path('.env')) && preg_match('/^DEPLOY_TOKEN=(.*)$/m', (string) file_get_contents(base_path('.env')), $m)) {
            $t = trim($m[1], " \t\"'\r");
        }

        return $t;
    }

    public static function allowed(?string $given): bool
    {
        $t = self::token();

        return strlen($t) >= 16 && is_string($given) && $given !== '' && hash_equals($t, $given);
    }

    /** @return array<int, string> lines of what happened */
    public static function finish(): array
    {
        $out = [];
        $run = function (string $label, callable $fn) use (&$out) {
            try {
                $out[] = '✓ '.$label.(($r = trim((string) $fn())) !== '' ? ': '.preg_replace('/\s+/', ' ', $r) : '');
            } catch (\Throwable $e) {
                $out[] = '✗ '.$label.': '.$e->getMessage();
            }
        };
        $run('Database (new tables only, nothing deleted)', function () {
            Artisan::call('migrate', ['--force' => true]);

            return Artisan::output();
        });
        $run('Uploads link', function () {
            if (! file_exists(public_path('storage'))) {
                Artisan::call('storage:link');

                return 'created';
            }

            return 'already there';
        });
        $run('Caches cleared', function () {
            Artisan::call('optimize:clear');
            foreach (['config.php', 'events.php'] as $f) {
                @unlink(base_path('bootstrap/cache/'.$f));
            }
            foreach (glob(base_path('bootstrap/cache/routes-*.php')) ?: [] as $f) {
                @unlink($f);
            }

            return 'done';
        });

        return $out;
    }
}