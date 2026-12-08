<?php

namespace App\Models\Catalog;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Services, projects, case studies, reviews and products live in one table.
 * Each subclass sets TYPE; its global scope keeps it to its own rows and new rows get that type automatically.
 */
abstract class Item extends Model
{
    use Publishable;

    public const TYPE = '';

    protected $table = 'catalog_items';

    protected $guarded = ['id'];

    protected $casts = ['noindex' => 'boolean', 'show_home' => 'boolean', 'rating' => 'integer'];

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $q) => $q->where('catalog_items.type', static::TYPE));
        static::creating(fn (self $m) => $m->type = static::TYPE);
    }

    /** tags as an array */
    public function tagList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags))));
    }

    /** The price a visitor pays: the sale price if there is one. */
    public function shownPrice(): string
    {
        return trim((string) ($this->sale_price ?: $this->price));
    }

    /** Where the main button goes: services and products open our order form (kept in Service requests); projects and case studies open their own link. */
    public function ctaUrl(): ?string
    {
        $kind = ['services' => 'service', 'products' => 'product'][static::PAGE] ?? null;
        if ($kind && (int) setting('enroll_via_form', 1) === 1 && ($this->shownPrice() !== '' || ! $this->link_url)) {
            $num = preg_replace('/[^0-9.]/', '', str_replace(',', '', $this->shownPrice()));

            return '/f/order?'.http_build_query(array_filter(['kind' => $kind, 'package' => $this->title, 'price' => $num]));
        }

        return $this->link_url ?: null;
    }

    public function url(): ?string
    {
        return $this->slug ? '/'.static::PAGE_URL.'/'.$this->slug : null;
    }
}