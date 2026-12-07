<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class NotFoundLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime'];

    /** Remember a missing page. Never lets logging break the 404 response itself. */
    public static function note(Request $request): void
    {
        try {
            if (! $request->isMethod('GET')) {
                return;
            }
            $path = Redirect::normalize($request->getPathInfo());
            // skip admin, assets, probes and anything with a file extension (favicon.ico, .map, .php scans…)
            if ($path === '/' || $path === '/t' || str_starts_with($path, '/admin')
                || preg_match('#\.[a-z0-9]{1,5}$#', $path) || str_starts_with($path, '/.') || strlen($path) > 190) {
                return;
            }
            $ref = $request->headers->get('referer');
            $row = static::firstOrNew(['path' => $path]);
            $row->hits = ($row->exists ? $row->hits : 0) + 1;
            $row->referrer = $ref ? mb_substr($ref, 0, 300) : $row->referrer;
            $row->last_seen_at = now();
            $row->save();

            if (random_int(1, 50) === 1 && static::count() > 500) { // keep the table small
                static::orderBy('hits')->orderBy('last_seen_at')->limit(static::count() - 400)->get()->each->delete();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
