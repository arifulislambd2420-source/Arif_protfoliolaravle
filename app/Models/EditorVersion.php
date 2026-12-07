<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorVersion extends Model
{
    public const UPDATED_AT = null;

    public const KEEP = 30;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    /** @param array $data {page, global, texts, theme} as returned by EditorController::capture() */
    public static function snapshot(string $pageKey, string $path, array $data, string $summary): self
    {
        $v = static::create([
            'page_key' => $pageKey, 'path' => $path, 'summary' => mb_substr($summary, 0, 250), 'data' => $data,
            'user_id' => auth()->id(), 'user_name' => auth()->user()?->name,
        ]);
        $old = static::where('page_key', $pageKey)->orderByDesc('id')->skip(self::KEEP)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            static::whereIn('id', $old)->delete();
        }

        return $v;
    }
}
