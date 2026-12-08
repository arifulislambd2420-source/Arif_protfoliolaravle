<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Post;

/** Public /sitemap.xml and /robots.txt, built from what is live right now. */
class SeoController extends Controller
{
    /** Pages that are always part of the site. */
    public const STATIC_PAGES = ['/', '/about', '/services', '/projects', '/case-studies', '/products', '/reviews', '/blog', '/courses', '/videos', '/privacy-policy', '/terms-and-conditions', '/cookie-policy'];

    /** @return array<int, array{loc:string, lastmod:?string}> */
    public static function entries(): array
    {
        $out = [];
        foreach (self::STATIC_PAGES as $p) {
            if (setting('seo_'.(trim($p, '/') === '' ? 'home' : str_replace('-', '_', trim($p, '/'))).'_noindex')) {
                continue;
            }
            if (\App\Services\Nav::pageOff(trim($p, '/'))) {
                continue; // a page switched off in Menu & pages is not offered to Google
            }
            $out[] = ['loc' => url($p), 'lastmod' => null];
        }
        foreach (Post::live()->where(fn ($q) => $q->whereNull('noindex')->orWhere('noindex', false))->get(['slug', 'updated_at']) as $p) {
            $out[] = ['loc' => url('/blog/'.$p->slug), 'lastmod' => $p->updated_at?->toAtomString()];
        }
        foreach (['services', 'projects', 'cases', 'products'] as $t) {
            if (\App\Services\Nav::pageOff(trim(\App\Services\Catalog::TYPES[$t]['list'], '/'))) {
                continue;
            }
            foreach (\App\Services\Catalog::TYPES[$t]['model']::live()->where(fn ($q) => $q->whereNull('noindex')->orWhere('noindex', false))->get(['slug', 'updated_at']) as $it) {
                $out[] = ['loc' => url(\App\Services\Catalog::TYPES[$t]['detail'].$it->slug), 'lastmod' => $it->updated_at?->toAtomString()];
            }
        }
        foreach (Course::live()->where(fn ($q) => $q->whereNull('noindex')->orWhere('noindex', false))->get(['slug', 'updated_at']) as $c) {
            $out[] = ['loc' => url('/courses/'.$c->slug), 'lastmod' => $c->updated_at?->toAtomString()];
        }

        return $out;
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        // a site told to hide from search engines publishes an empty sitemap
        foreach (setting('seo_noindex') ? [] : self::entries() as $e) {
            $xml .= '  <url><loc>'.htmlspecialchars($e['loc'], ENT_XML1).'</loc>'
                .($e['lastmod'] ? '<lastmod>'.$e['lastmod'].'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = ['User-agent: *'];
        if (setting('seo_noindex')) {
            $lines[] = 'Disallow: /';
        } else {
            $lines[] = 'Disallow: /admin';
            $lines[] = 'Disallow: /t';
            $lines[] = 'Disallow: /account';
            foreach (preg_split('/\r\n|\r|\n/', (string) setting('robots_extra', '')) as $l) {
                $l = trim($l);
                if ($l !== '' && ! preg_match('/^(sitemap|user-agent)\s*:/i', $l)) {
                    $lines[] = $l; // extra Allow/Disallow lines only — the sitemap line is managed here
                }
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
