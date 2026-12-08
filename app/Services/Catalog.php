<?php

namespace App\Services;

use App\Models\Catalog\CaseStudy;
use App\Models\Catalog\Product;
use App\Models\Catalog\Project;
use App\Models\Catalog\Review;
use App\Models\Catalog\Service;
use App\Models\Course;
use App\Models\Post;
use App\Models\Video;
use Illuminate\Support\Collection;

/**
 * What the admin adds under Content (services, projects, case studies, reviews, products, blog, courses, videos)
 * and how it shows on its page and on the home page.
 */
class Catalog
{
    /**
     * key => label, model, public list page, detail address, what a card says.
     * 'orig' = the page that also holds the designed sample content (switchable in Menu & pages).
     */
    public const TYPES = [
        'services' => ['label' => 'Services', 'one' => 'service', 'model' => Service::class, 'list' => '/services', 'detail' => '/services/', 'orig' => true,
            'eyebrow' => 'What I do', 'title' => 'My Services', 'lead' => 'Choose what you need.', 'more' => 'View all services →'],
        'projects' => ['label' => 'Projects', 'one' => 'project', 'model' => Project::class, 'list' => '/projects', 'detail' => '/projects/', 'orig' => true,
            'eyebrow' => 'My work', 'title' => 'Featured Projects', 'lead' => 'Some of my recent work and real results.', 'more' => 'View all projects →'],
        'cases' => ['label' => 'Case studies', 'one' => 'case study', 'model' => CaseStudy::class, 'list' => '/case-studies', 'detail' => '/case-studies/', 'orig' => true,
            'eyebrow' => 'Real results', 'title' => 'Case Studies', 'lead' => 'The problem, what I did, and the numbers.', 'more' => 'View all case studies →'],
        'reviews' => ['label' => 'Reviews', 'one' => 'review', 'model' => Review::class, 'list' => '/reviews', 'detail' => null, 'orig' => true,
            'eyebrow' => 'What clients say', 'title' => 'Client Reviews', 'lead' => 'Real feedback from real clients.', 'more' => 'View all reviews →'],
        'products' => ['label' => 'Products', 'one' => 'product', 'model' => Product::class, 'list' => '/products', 'detail' => '/products/', 'orig' => true,
            'eyebrow' => 'Digital products', 'title' => 'Digital Products', 'lead' => 'Guides, templates and tools you can use today.', 'more' => 'View all products →'],
        'posts' => ['label' => 'Blog posts', 'one' => 'post', 'model' => Post::class, 'list' => '/blog', 'detail' => '/blog/', 'orig' => false,
            'eyebrow' => 'From the blog', 'title' => 'Latest Articles', 'lead' => 'Guides and ideas to help you grow.', 'more' => 'Read the blog →'],
        'courses' => ['label' => 'Courses', 'one' => 'course', 'model' => Course::class, 'list' => '/courses', 'detail' => '/courses/', 'orig' => false,
            'eyebrow' => 'Learn', 'title' => 'Courses', 'lead' => 'Practical courses, step by step.', 'more' => 'View all courses →'],
        'videos' => ['label' => 'YouTube videos', 'one' => 'video', 'model' => Video::class, 'list' => '/videos', 'detail' => null, 'orig' => false,
            'eyebrow' => 'Watch', 'title' => 'Free YouTube Videos', 'lead' => 'Watch free lessons — no signup needed.', 'more' => 'More videos →'],
    ];

    /** The five that have a designed sample list on their own page. */
    public const PAGES = ['services', 'projects', 'cases', 'reviews', 'products'];

    /** Live items of a type, in the order the admin set. */
    public static function live(string $type, ?int $limit = null, bool $homeOnly = false): Collection
    {
        $m = self::TYPES[$type]['model'];
        $q = $m::published();
        if ($homeOnly) {
            $q->where('show_home', true);
        }

        return $limit ? $q->limit($limit)->get() : $q->get();
    }

    /** Categories (with how many live items) of a type, for the filter chips. */
    public static function categories(Collection $items): Collection
    {
        return $items->pluck('category')->map(fn ($c) => trim((string) $c))->filter()->unique()->values();
    }

    /** Is the designed sample content of this page switched off (Menu & pages)? */
    public static function originalOff(string $type): bool
    {
        return in_array($type, (array) json_decode((string) setting('orig_off', '[]'), true), true);
    }

    /** The address of one item (list page for the ones without a detail page). */
    public static function itemUrl(string $type, $it): string
    {
        $d = self::TYPES[$type]['detail'];

        return $d && ($it->slug ?? null) ? $d.$it->slug : self::TYPES[$type]['list'];
    }

    /** Price text for a card ("Free" for courses without one, nothing for the rest). */
    public static function priceHtml($it): string
    {
        $price = trim((string) ($it->price ?? ''));
        $sale = trim((string) ($it->sale_price ?? ''));
        if ($sale !== '') {
            return '<b>'.e($sale).'</b> <s>'.e($price).'</s>';
        }

        return $price !== '' ? '<b>'.e($price).'</b>' : '';
    }
}
