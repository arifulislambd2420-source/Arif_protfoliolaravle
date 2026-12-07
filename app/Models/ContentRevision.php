<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentRevision extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    /** Keep the newest $keep versions of an item. */
    public static function snapshot(string $type, Model $item, array $fields, int $keep = 20): void
    {
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = $item->getRawOriginal($f) ?? $item->getAttribute($f);
        }
        $u = auth()->user();
        static::create(['type' => $type, 'item_id' => $item->getKey(), 'user_id' => $u?->id, 'user_name' => $u?->name, 'data' => $data]);
        $old = static::where('type', $type)->where('item_id', $item->getKey())->orderByDesc('id')->skip($keep)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            static::whereIn('id', $old)->delete();
        }
    }
}
