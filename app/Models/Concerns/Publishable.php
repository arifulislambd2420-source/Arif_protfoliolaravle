<?php

namespace App\Models\Concerns;

/** Draft / scheduled / published logic shared by posts, courses and videos. */
trait Publishable
{
    public function initializePublishable(): void
    {
        $this->mergeCasts(['is_published' => 'boolean', 'publish_at' => 'datetime']);
    }

    /** What visitors may see: switched on, and not waiting for its publish date. */
    public function scopeLive($q)
    {
        return $q->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }

    /** Live items in the order the site shows them (drag order, then newest). */
    public function scopePublished($q)
    {
        return $q->live()->orderBy('sort')->latest();
    }

    public function scopeScheduled($q)
    {
        return $q->where('is_published', true)->where('publish_at', '>', now());
    }

    public function scopeDraft($q)
    {
        return $q->where('is_published', false);
    }

    /** draft | scheduled | published */
    public function statusKey(): string
    {
        if (! $this->is_published) {
            return 'draft';
        }

        return $this->publish_at && $this->publish_at->isFuture() ? 'scheduled' : 'published';
    }

    public function isLive(): bool
    {
        return $this->statusKey() === 'published';
    }
}
