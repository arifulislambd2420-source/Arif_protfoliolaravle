<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'auto' => 'boolean', 'last_hit_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => static::forget());
        static::deleted(fn () => static::forget());
    }

    public static function forget(): void
    {
        Cache::forget('cms.redirects');
    }

    /** "/Blog/Old/?a=1" or "https://site.com/blog/old" → "/blog/old" */
    public static function normalize(string $path): string
    {
        $path = trim($path);
        if (preg_match('#^https?://#i', $path)) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }
        $path = strtok($path, '?#') ?: '';
        $path = '/'.ltrim($path, '/');
        $path = rawurldecode($path);
        $path = mb_strtolower($path);

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /** @return array<string, array{id:int,to:string,code:int}> active rules, keyed by from_path */
    public static function map(): array
    {
        return Cache::rememberForever('cms.redirects', fn () => static::where('is_active', true)->get(['id', 'from_path', 'to_url', 'code'])
            ->mapWithKeys(fn ($r) => [$r->from_path => ['id' => $r->id, 'to' => $r->to_url, 'code' => $r->code]])->all());
    }

    /** Where would a visitor end up if they asked for this path? Follows the chain; null = no rule. */
    public static function resolve(string $path, ?array $map = null, int $maxHops = 10): ?array
    {
        $map ??= static::map();
        $seen = [];
        $cur = static::normalize($path);
        $dest = null; // the destination exactly as typed (case is kept)
        for ($i = 0; $i < $maxHops && isset($map[$cur]); $i++) {
            $seen[$cur] = true;
            $dest = $map[$cur]['to'];
            if (! str_starts_with($dest, '/')) {
                return ['to' => $dest, 'hops' => count($seen), 'loop' => false]; // left the site
            }
            $cur = static::normalize($dest);
            if (isset($seen[$cur])) {
                return ['to' => $dest, 'hops' => count($seen), 'loop' => true];
            }
        }

        return $dest === null ? null : ['to' => $dest, 'hops' => count($seen), 'loop' => false];
    }
}
