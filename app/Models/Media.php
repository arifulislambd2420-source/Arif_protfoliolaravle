<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';

    protected $guarded = ['id'];

    protected $casts = ['external' => 'boolean'];

    public function scopeSearch($q, ?string $term)
    {
        return $term ? $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('alt', 'like', "%$term%")) : $q;
    }

    public function getHumanSizeAttribute(): string
    {
        $b = $this->size;
        if ($b <= 0) {
            return $this->external ? 'External link' : '—';
        }

        return $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB';
    }

    public function getIsVideoAttribute(): bool
    {
        return $this->type === 'video';
    }

    /** Small card for the picker / grid */
    public function toCard(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'type' => $this->type, 'url' => $this->url,
            'alt' => $this->alt, 'size' => $this->human_size, 'w' => $this->width, 'h' => $this->height,
            'external' => $this->external,
        ];
    }
}
