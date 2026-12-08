<?php

namespace App\Services;

/**
 * The top menu: order, hidden items and switched-off pages (Admin > Menu & pages).
 * Texts and links still come from the Visual Editor, so nothing the owner already edited is lost.
 */
class Nav
{
    /** id => [label for the admin, text key, link key or fixed url, page switch (first URL segment) or null] */
    public const ITEMS = [
        'h4' => ['Home', 'layout.header.t4', 'layout.header.l2', null],
        'h5' => ['About', 'layout.header.t5', 'layout.header.l3', 'about'],
        'h6' => ['Services', 'layout.header.t6', 'layout.header.l4', 'services'],
        'h7' => ['Projects', 'layout.header.t7', 'layout.header.l5', 'projects'],
        'h8' => ['Case Studies', 'layout.header.t8', 'layout.header.l6', 'case-studies'],
        'h9' => ['Reviews', 'layout.header.t9', 'layout.header.l7', 'reviews'],
        'h10' => ['Products', 'layout.header.t10', 'layout.header.l8', 'products'],
        'h11' => ['Blog', 'layout.header.t11', 'layout.header.l9', 'blog'],
        'courses' => ['Courses', null, '/courses', 'courses'],
        'videos' => ['Videos', null, '/videos', 'videos'],
    ];

    protected static ?array $cfg = null;

    public static function config(): array
    {
        if (self::$cfg === null) {
            $j = json_decode((string) setting('nav_config', ''), true);
            self::$cfg = [
                'order' => array_values(array_filter((array) ($j['order'] ?? []), fn ($i) => isset(self::ITEMS[$i]))),
                'hide' => array_values(array_filter((array) ($j['hide'] ?? []), fn ($i) => isset(self::ITEMS[$i]))),
                'off' => array_values(array_filter((array) ($j['off'] ?? []), fn ($i) => isset(self::ITEMS[$i]) && self::ITEMS[$i][3])),
            ];
        }

        return self::$cfg;
    }

    public static function forget(): void
    {
        self::$cfg = null;
    }

    /** All item ids in the order they are shown (new ones that were never ordered go last). */
    public static function ids(): array
    {
        $order = self::config()['order'];

        return array_values(array_unique(array_merge($order, array_keys(self::ITEMS))));
    }

    /** Menu entries visitors see: [id, text key, link key|url] in order, without hidden / switched-off ones. */
    public static function visible(): array
    {
        $c = self::config();
        $out = [];
        foreach (self::ids() as $id) {
            if (in_array($id, $c['hide'], true) || in_array($id, $c['off'], true)) {
                continue;
            }
            [$label, $tk, $lk] = self::ITEMS[$id];
            $out[] = ['id' => $id, 'label' => $label, 'text' => $tk, 'link' => $lk];
        }

        return $out;
    }

    /** Is the page behind this first URL segment switched off? */
    public static function pageOff(?string $segment): bool
    {
        if (! $segment) {
            return false;
        }
        foreach (self::config()['off'] as $id) {
            if (self::ITEMS[$id][3] === $segment) {
                return true;
            }
        }

        return false;
    }

    public static function save(array $order, array $hide, array $off): void
    {
        $order = array_values(array_filter(array_unique($order), fn ($i) => isset(self::ITEMS[$i])));
        $hide = array_values(array_filter(array_unique($hide), fn ($i) => isset(self::ITEMS[$i])));
        $off = array_values(array_filter(array_unique($off), fn ($i) => isset(self::ITEMS[$i]) && self::ITEMS[$i][3]));
        \App\Support\Cms::saveSettings(['nav_config' => json_encode(compact('order', 'hide', 'off'))]);
        self::forget();
    }
}
