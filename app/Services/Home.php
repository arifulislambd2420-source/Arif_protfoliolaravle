<?php

namespace App\Services;

/**
 * The home page is a stack of blocks: the designed sections that came with the site plus (switchable) blocks
 * that list what the admin added under Content. Order, on/off, count and headings: Admin > Menu & pages.
 */
class Home
{
    /** static section id => admin label (the designed sections, edited text by text in the Visual Editor). */
    public const STATIC = [
        'hero' => 'Top banner (headline and buttons)',
        'stats' => 'Numbers strip (years, projects…)',
        'trusted' => 'Trusted by (client logos)',
        'vreviews' => 'Video reviews (designed)',
        'projects' => 'Featured projects (designed)',
        'cases' => 'Case studies (designed)',
        'testimonials' => 'Client testimonials (designed)',
        'about' => 'About me',
        'tools' => 'Tools I use',
        'products' => 'Digital products (designed)',
        'blog' => 'Blog / news (designed)',
        'faq' => 'Questions & answers',
        'contact' => 'Contact call-to-action',
    ];

    /** The order the page has today; blocks that list your own items sit next to their designed cousin (and start switched off). */
    public const DEFAULT = ['hero', 'd_services', 'stats', 'trusted', 'vreviews', 'projects', 'd_projects', 'cases', 'd_cases', 'testimonials', 'd_reviews', 'about', 'tools', 'products', 'd_products', 'd_courses', 'd_videos', 'blog', 'd_posts', 'faq', 'contact'];

    protected static ?array $cfg = null;

    public static function forget(): void
    {
        self::$cfg = null;
    }

    public static function isBlock(string $id): bool
    {
        return str_starts_with($id, 'd_') && isset(Catalog::TYPES[substr($id, 2)]);
    }

    public static function config(): array
    {
        if (self::$cfg === null) {
            $j = json_decode((string) setting('home_config', ''), true) ?: [];
            $valid = fn ($i) => is_string($i) && (isset(self::STATIC[$i]) || self::isBlock($i));
            self::$cfg = [
                'order' => array_values(array_filter((array) ($j['order'] ?? []), $valid)),
                'off' => array_values(array_filter((array) ($j['off'] ?? []), fn ($i) => is_string($i) && isset(self::STATIC[$i]))),
                'on' => array_values(array_filter((array) ($j['on'] ?? []), fn ($i) => is_string($i) && self::isBlock($i))),
                'blocks' => is_array($j['blocks'] ?? null) ? $j['blocks'] : [],
            ];
        }

        return self::$cfg;
    }

    /** every block id in display order (anything never ordered goes where it sits in the default order) */
    public static function ids(): array
    {
        $out = self::config()['order'];
        foreach (self::DEFAULT as $i => $id) {
            if (in_array($id, $out, true)) {
                continue;
            }
            // put a block that was never ordered right after the block that precedes it in the default order
            $prev = $i > 0 ? array_search(self::DEFAULT[$i - 1], $out, true) : false;
            if ($prev === false) {
                $out[] = $id;
            } else {
                array_splice($out, $prev + 1, 0, [$id]);
            }
        }

        return $out;
    }

    public static function enabled(string $id): bool
    {
        $c = self::config();

        return self::isBlock($id) ? in_array($id, $c['on'], true) : ! in_array($id, $c['off'], true);
    }

    /** What the home page shows, in order: [['id' => ..., 'type' => null | 'services' ...]] */
    public static function sections(): array
    {
        $out = [];
        foreach (self::ids() as $id) {
            if (! self::enabled($id)) {
                continue;
            }
            $out[] = ['id' => $id, 'type' => self::isBlock($id) ? substr($id, 2) : null];
        }

        return $out;
    }

    /** Settings of a list block with defaults filled in. */
    public static function block(string $type): array
    {
        $m = Catalog::TYPES[$type];
        $b = self::config()['blocks'][$type] ?? [];

        return [
            'count' => max(1, min(24, (int) ($b['count'] ?? 3))),
            'mode' => ($b['mode'] ?? 'picked') === 'latest' ? 'latest' : 'picked',
            'eyebrow' => (string) ($b['eyebrow'] ?? '') !== '' ? $b['eyebrow'] : $m['eyebrow'],
            'title' => (string) ($b['title'] ?? '') !== '' ? $b['title'] : $m['title'],
            'lead' => (string) ($b['lead'] ?? '') !== '' ? $b['lead'] : $m['lead'],
            'all' => ! isset($b['all']) || (bool) $b['all'],
        ];
    }

    /** The items a block shows: the ones ticked "Show on the home page" (or the newest), up to the chosen count. */
    public static function items(string $type): \Illuminate\Support\Collection
    {
        $b = self::block($type);

        return Catalog::live($type, $b['count'], $b['mode'] === 'picked');
    }

    /** Extra headlines for the contact banner: shown one after another, each with the next colour step. */
    public static function ctaLines(): array
    {
        $lines = array_values(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 120), preg_split('/\r\n|\r|\n/', (string) setting('cta_texts', ''))), fn ($l) => $l !== ''));

        return array_slice($lines, 0, 9);
    }

    public static function ctaSeconds(): int
    {
        return max(3, min(30, (int) setting('cta_interval', 5)));
    }

    public static function save(array $order, array $off, array $on, array $blocks): void
    {
        $clean = [];
        foreach (Catalog::TYPES as $t => $m) {
            $b = (array) ($blocks[$t] ?? []);
            $clean[$t] = [
                'count' => max(1, min(24, (int) ($b['count'] ?? 3))),
                'mode' => ($b['mode'] ?? 'picked') === 'latest' ? 'latest' : 'picked',
                'eyebrow' => mb_substr(trim((string) ($b['eyebrow'] ?? '')), 0, 80),
                'title' => mb_substr(trim((string) ($b['title'] ?? '')), 0, 120),
                'lead' => mb_substr(trim((string) ($b['lead'] ?? '')), 0, 200),
                'all' => ! empty($b['all']),
            ];
        }
        $valid = fn ($i) => is_string($i) && (isset(self::STATIC[$i]) || self::isBlock($i));
        \App\Support\Cms::saveSettings(['home_config' => json_encode([
            'order' => array_values(array_unique(array_filter($order, $valid))),
            'off' => array_values(array_unique(array_filter($off, fn ($i) => is_string($i) && isset(self::STATIC[$i])))),
            'on' => array_values(array_unique(array_filter($on, fn ($i) => is_string($i) && self::isBlock($i)))),
            'blocks' => $clean,
        ])]);
        self::forget();
    }
}
