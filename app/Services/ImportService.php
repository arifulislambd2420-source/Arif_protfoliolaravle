<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\Video;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Bring posts, courses, videos and leads in from a CSV or JSON file (for example an export of the old site).
 * Nothing is fetched from the internet: the admin uploads a file, maps its columns, and imports.
 */
class ImportService
{
    public const MAX_ROWS = 5000;

    public const MAX_BYTES = 10 * 1024 * 1024;

    /** What can be imported. field => [label, required, header names it is recognised by] */
    public const TYPES = [
        'posts' => [
            'label' => 'Blog posts', 'model' => Post::class,
            'fields' => [
                'title' => ['Title', true, ['title', 'name', 'post_title', 'headline', 'post title']],
                'slug' => ['Address (slug)', false, ['slug', 'post_name', 'permalink', 'url', 'handle']],
                'body' => ['Content', false, ['body', 'content', 'post_content', 'html', 'text', 'description', 'article']],
                'excerpt' => ['Short summary', false, ['excerpt', 'summary', 'post_excerpt', 'short_description', 'intro']],
                'image' => ['Cover image', false, ['image', 'featured_image', 'thumbnail', 'cover', 'photo', 'image_url', 'picture']],
                'meta_title' => ['SEO title', false, ['meta_title', 'seo_title', 'seo title']],
                'meta_description' => ['SEO description', false, ['meta_description', 'seo_description', 'seo description']],
                'status' => ['Status', false, ['status', 'post_status', 'published', 'is_published', 'state']],
                'date' => ['Date', false, ['date', 'created_at', 'post_date', 'published_at', 'created', 'publish_date']],
            ],
        ],
        'courses' => [
            'label' => 'Courses', 'model' => Course::class,
            'fields' => [
                'title' => ['Title', true, ['title', 'name', 'course', 'course_name', 'course_title']],
                'slug' => ['Address (slug)', false, ['slug', 'permalink', 'handle']],
                'body' => ['Description', false, ['body', 'content', 'description', 'details', 'html', 'about']],
                'excerpt' => ['Short summary', false, ['excerpt', 'summary', 'short_description', 'intro']],
                'image' => ['Cover image', false, ['image', 'thumbnail', 'cover', 'photo', 'image_url', 'picture']],
                'price' => ['Price', false, ['price', 'regular_price', 'fee', 'cost']],
                'sale_price' => ['Sale price', false, ['sale_price', 'offer_price', 'discount_price', 'special_price']],
                'buy_url' => ['Buy link', false, ['buy_url', 'buy_link', 'checkout', 'purchase_url', 'enroll_url', 'link']],
                'youtube_url' => ['YouTube link', false, ['youtube_url', 'youtube', 'video', 'video_url', 'preview']],
                'meta_title' => ['SEO title', false, ['meta_title', 'seo_title']],
                'meta_description' => ['SEO description', false, ['meta_description', 'seo_description']],
                'status' => ['Status', false, ['status', 'published', 'is_published', 'state']],
                'date' => ['Date', false, ['date', 'created_at', 'created', 'published_at']],
            ],
        ],
        'videos' => [
            'label' => 'YouTube videos', 'model' => Video::class,
            'fields' => [
                'title' => ['Title', true, ['title', 'name', 'video_title', 'headline']],
                'youtube_url' => ['YouTube link', true, ['youtube_url', 'youtube', 'url', 'link', 'video_url', 'video']],
                'category' => ['Category', false, ['category', 'type', 'topic', 'group', 'playlist']],
                'description' => ['Description', false, ['description', 'summary', 'details', 'content', 'text']],
                'status' => ['Status', false, ['status', 'published', 'is_published', 'state']],
                'date' => ['Date', false, ['date', 'created_at', 'created', 'published_at']],
            ],
        ],
        'leads' => [
            'label' => 'Leads', 'model' => FormSubmission::class,
            'fields' => [
                'name' => ['Name', false, ['name', 'full_name', 'fullname', 'your_name', 'customer', 'client']],
                'email' => ['Email', false, ['email', 'e-mail', 'email_address', 'mail']],
                'phone' => ['Phone / WhatsApp', false, ['phone', 'mobile', 'whatsapp', 'tel', 'phone_number', 'contact', 'number']],
                'service' => ['Service / interest', false, ['service', 'interest', 'subject', 'product', 'package', 'topic']],
                'message' => ['Message', false, ['message', 'msg', 'comment', 'comments', 'details', 'note', 'notes', 'body']],
                'status' => ['Status', false, ['status', 'stage', 'state']],
                'source' => ['Where it came from', false, ['source', 'utm_source', 'channel', 'origin', 'referrer']],
                'date' => ['Date', false, ['date', 'created_at', 'created', 'submitted_at', 'time', 'timestamp']],
            ],
        ],
    ];

    // ---------------------------------------------------------------- reading a file

    /** @return array{headers: string[], rows: array<int, array<string, string>>} */
    public static function parse(string $path, string $originalName): array
    {
        if (! is_file($path) || filesize($path) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The file is too big (the limit is '.(self::MAX_BYTES / 1048576).' MB).');
        }
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $trim = ltrim($raw);
        $records = ($ext === 'json' || str_starts_with($trim, '[') || str_starts_with($trim, '{'))
            ? self::fromJson($raw)
            : self::fromCsv($raw);

        if (! $records) {
            throw new InvalidArgumentException('No rows found in this file. Check that the first line has column names.');
        }
        if (count($records) > self::MAX_ROWS) {
            throw new InvalidArgumentException('This file has '.count($records).' rows; the limit is '.self::MAX_ROWS.' at a time. Split it into smaller files.');
        }

        $headers = [];
        foreach ($records as $r) {
            foreach (array_keys($r) as $h) {
                $headers[$h] = true;
            }
        }
        $headers = array_keys($headers);
        $rows = array_map(fn ($r) => array_map(fn ($h) => (string) ($r[$h] ?? ''), array_combine($headers, $headers)), $records);

        return ['headers' => array_map('strval', $headers), 'rows' => $rows];
    }

    protected static function fromJson(string $raw): array
    {
        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // NDJSON: one object per line
            $data = [];
            foreach (preg_split('/\R/', trim($raw)) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $one = json_decode($line, true);
                if (! is_array($one)) {
                    throw new InvalidArgumentException('This is not valid JSON ('.json_last_error_msg().').');
                }
                $data[] = $one;
            }
        }
        // {"posts": [...]} or {"data": [...]}: take the first list of objects
        if (is_array($data) && ! array_is_list($data)) {
            $list = null;
            foreach ($data as $v) {
                if (is_array($v) && array_is_list($v) && $v && is_array($v[0])) {
                    $list = $v;
                    break;
                }
            }
            $data = $list ?? [$data];
        }

        $out = [];
        foreach ((array) $data as $item) {
            if (is_array($item)) {
                $out[] = self::flatten($item);
            }
        }

        return $out;
    }

    /** Nested objects become "parent.child" columns; lists of plain values are joined with ", ". */
    protected static function flatten(array $item, string $prefix = '', int $depth = 0): array
    {
        $out = [];
        foreach ($item as $k => $v) {
            $key = $prefix.$k;
            if (is_array($v)) {
                if (array_is_list($v) && ! array_filter($v, 'is_array')) {
                    $out[$key] = implode(', ', array_map('strval', $v));
                } elseif ($depth < 2) {
                    $out += self::flatten($v, $key.'.', $depth + 1);
                }
            } elseif (is_bool($v)) {
                $out[$key] = $v ? '1' : '0';
            } elseif ($v !== null) {
                $out[$key] = (string) $v;
            }
        }

        return $out;
    }

    protected static function fromCsv(string $raw): array
    {
        $line = strtok($raw, "\n") ?: '';
        $best = ',';
        $max = 0;
        foreach ([',', ';', "\t", '|'] as $d) {
            $n = substr_count($line, $d);
            if ($n > $max) {
                [$max, $best] = [$n, $d];
            }
        }
        $h = fopen('php://temp', 'r+');
        fwrite($h, $raw);
        rewind($h);
        $header = null;
        $out = [];
        while (($row = fgetcsv($h, 0, $best, '"', '')) !== false) {
            if ($row === [null] || ! array_filter($row, fn ($c) => trim((string) $c) !== '')) {
                continue;
            }
            if ($header === null) {
                $header = [];
                foreach ($row as $i => $c) {
                    $c = trim((string) $c);
                    $c = $c === '' ? 'column '.($i + 1) : $c;
                    $base = $c;
                    for ($n = 2; in_array($c, $header, true); $n++) {
                        $c = $base.' ('.$n.')';
                    }
                    $header[] = $c;
                }
                continue;
            }
            $rec = [];
            foreach ($header as $i => $name) {
                $rec[$name] = (string) ($row[$i] ?? '');
            }
            $out[] = $rec;
        }
        fclose($h);

        return $out;
    }

    // ---------------------------------------------------------------- mapping

    /** Guess which file column feeds each field: field => column name. */
    public static function autoMap(string $type, array $headers): array
    {
        $norm = fn ($s) => preg_replace('/[^a-z0-9]+/', '_', strtolower(trim((string) $s)));
        $byNorm = [];
        foreach ($headers as $h) {
            $byNorm[$norm($h)] ??= $h;
        }
        $map = [];
        $used = [];
        foreach (self::TYPES[$type]['fields'] as $field => [, , $names]) {
            foreach ($names as $n) {
                $key = $norm($n);
                $k2 = 'title_rendered';
                if (isset($byNorm[$key]) && ! isset($used[$byNorm[$key]])) {
                    $map[$field] = $byNorm[$key];
                    $used[$byNorm[$key]] = true;
                    break;
                }
                if ($key === 'title' && isset($byNorm[$k2]) && ! isset($used[$byNorm[$k2]])) {
                    $map[$field] = $byNorm[$k2];
                    $used[$byNorm[$k2]] = true;
                    break;
                }
            }
        }

        return $map;
    }

    /** A sample file for each type, so people can see the shape. */
    public static function sample(string $type): string
    {
        $rows = [
            'posts' => [['title', 'slug', 'content', 'excerpt', 'image', 'status', 'date'], ['My first post', 'my-first-post', '<p>Hello world</p>', 'A short summary', 'https://example.com/cover.jpg', 'published', '2024-05-01 10:00']],
            'courses' => [['title', 'slug', 'description', 'price', 'sale_price', 'buy_url', 'youtube_url', 'status'], ['Facebook Ads Course', 'facebook-ads-course', '<p>Learn ads</p>', '5000', '3500', 'https://example.com/buy', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'published']],
            'videos' => [['title', 'youtube_url', 'category', 'description', 'status'], ['Pixel setup', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Tutorial', 'How to install the pixel', 'published']],
            'leads' => [['name', 'email', 'phone', 'service', 'message', 'status', 'date'], ['Rahim Uddin', 'rahim@example.com', '01700000000', 'Facebook ads', 'I need help with ads', 'new', '2024-05-02 14:30']],
        ][$type];
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $r) {
            fputcsv($h, $r, ',', '"', '');
        }
        rewind($h);

        return "\xEF\xBB\xBF".stream_get_contents($h);
    }

    // ---------------------------------------------------------------- running

    /**
     * @param  array<string,string>  $map  field => file column
     * @param  array{status?: string, skip_existing?: bool, form_id?: int}  $opts
     * @return array{total:int, created:int, skipped:int, failed:int, errors:string[]}
     */
    public static function run(string $type, array $rows, array $map, array $opts = []): array
    {
        $res = ['total' => count($rows), 'created' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        $skipExisting = (bool) ($opts['skip_existing'] ?? true);
        $statusMode = in_array($opts['status'] ?? '', ['draft', 'published', 'file'], true) ? $opts['status'] : 'draft';
        $form = $type === 'leads' ? (Form::find($opts['form_id'] ?? 0) ?? Form::orderBy('sort')->orderBy('id')->first()) : null;
        if ($type === 'leads' && ! $form) {
            throw new InvalidArgumentException('Create a form first: imported leads need a form to belong to.');
        }

        DB::transaction(function () use ($type, $rows, $map, $skipExisting, $statusMode, $form, &$res) {
            foreach ($rows as $i => $row) {
                $line = $i + 2; // row 1 is the header
                try {
                    $v = fn (string $f) => isset($map[$f]) && $map[$f] !== '' ? trim((string) ($row[$map[$f]] ?? '')) : '';
                    $out = $type === 'leads'
                        ? self::importLead($row, $map, $v, $form, $skipExisting)
                        : self::importContent($type, $v, $statusMode, $skipExisting);
                    $res[$out]++;
                } catch (\Throwable $e) {
                    $res['failed']++;
                    if (count($res['errors']) < 15) {
                        $res['errors'][] = "Row $line: ".($e instanceof InvalidArgumentException ? $e->getMessage() : 'could not be saved');
                    }
                    if (! $e instanceof InvalidArgumentException) {
                        report($e);
                    }
                }
            }
        });

        return $res;
    }

    protected static function importContent(string $type, \Closure $v, string $statusMode, bool $skipExisting): string
    {
        $model = self::TYPES[$type]['model'];
        $title = Str::limit(trim(strip_tags($v('title'))), 250, '');
        if ($title === '') {
            throw new InvalidArgumentException('no title');
        }
        $attrs = ['title' => $title];

        if ($type === 'videos') {
            $url = self::url($v('youtube_url'));
            if (! $url) {
                throw new InvalidArgumentException('no valid YouTube link');
            }
            $attrs += ['youtube_url' => $url, 'category' => Str::limit(strip_tags($v('category')), 100, '') ?: null, 'description' => $v('description') !== '' ? strip_tags($v('description')) : null];
            if ($skipExisting && $model::where('youtube_url', $url)->exists()) {
                return 'skipped';
            }
        } else {
            $slug = Str::slug($v('slug')) ?: Str::slug($title);
            if ($skipExisting && ($model::where('slug', $slug)->exists() || $model::whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->exists())) {
                return 'skipped';
            }
            $attrs['slug'] = self::uniqueSlug($model, $slug ?: Str::lower(Str::random(6)));
            $attrs['body'] = $v('body') !== '' ? self::cleanHtml($v('body')) : null;
            $attrs['excerpt'] = $v('excerpt') !== '' ? Str::limit(trim(strip_tags($v('excerpt'))), 1000, '') : null;
            $attrs['image'] = self::url($v('image'));
            $attrs['meta_title'] = Str::limit(strip_tags($v('meta_title')), 250, '') ?: null;
            $attrs['meta_description'] = Str::limit(strip_tags($v('meta_description')), 320, '') ?: null;
            if ($type === 'courses') {
                $attrs['price'] = Str::limit(strip_tags($v('price')), 50, '') ?: null;
                $attrs['sale_price'] = Str::limit(strip_tags($v('sale_price')), 50, '') ?: null;
                $attrs['buy_url'] = self::url($v('buy_url'));
                $attrs['youtube_url'] = self::url($v('youtube_url'));
            }
        }

        $attrs['is_published'] = match ($statusMode) {
            'published' => true,
            'file' => self::isLive($v('status')),
            default => false,
        };
        $attrs['sort'] = 0;
        $date = self::date($v('date'));
        $item = new $model($attrs);
        if ($date) {
            $item->created_at = $date;
            $item->updated_at = $date;
        }
        $item->save();

        return 'created';
    }

    protected static function importLead(array $row, array $map, \Closure $v, Form $form, bool $skipExisting): string
    {
        // everything in the row is kept in "data", labelled by the file's own column names
        $data = [];
        foreach ($row as $col => $val) {
            if (trim((string) $val) !== '') {
                $data[$col] = trim((string) $val);
            }
        }
        if (! $data) {
            throw new InvalidArgumentException('empty row');
        }
        $lead = new FormSubmission(['form_id' => $form->id, 'data' => $data]);
        $lead->fillContact();

        $email = strtolower($v('email'));
        $phone = $v('phone');
        $name = $v('name');
        $lead->fill(array_filter([
            'name' => Str::limit(strip_tags($name), 190, ''),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'phone' => Str::limit(preg_replace('/[^\d+\-\s().]/', '', $phone), 40, ''),
            'service' => Str::limit(strip_tags($v('service')), 190, ''),
            'source' => Str::limit(strip_tags($v('source')), 190, ''),
        ], fn ($x) => $x !== null && $x !== ''));

        if (! $lead->name && ! $lead->email && ! $lead->phone) {
            throw new InvalidArgumentException('no name, email or phone');
        }

        $status = strtolower($v('status'));
        $lead->status = isset(FormSubmission::STAGES[$status]) || $status === 'spam' ? $status : 'new';
        $lead->page_url = 'import';
        $date = self::date($v('date'));
        if ($date) {
            $lead->created_at = $date;
            $lead->updated_at = $date;
        }
        $lead->seen_at = now(); // old leads should not light up the "new" bell

        if ($skipExisting) {
            // same person (email, else phone, else name) at the same time — or, without a date, the same person again
            $dupe = FormSubmission::query()
                ->when($lead->email, fn ($q) => $q->where('email', $lead->email),
                    fn ($q) => $lead->phone ? $q->where('phone', $lead->phone) : $q->where('name', $lead->name))
                ->when($date, fn ($q) => $q->where('created_at', $date), fn ($q) => $q->where('name', $lead->name))
                ->exists();
            if ($dupe) {
                return 'skipped';
            }
        }
        $lead->save();

        return 'created';
    }

    // ---------------------------------------------------------------- small helpers

    protected static function uniqueSlug(string $model, string $base): string
    {
        $slug = $base;
        for ($n = 2; $model::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    protected static function isLive(string $s): bool
    {
        return in_array(strtolower(trim($s)), ['1', 'true', 'yes', 'y', 'publish', 'published', 'live', 'public', 'active', 'on'], true);
    }

    /** http(s) links and site-relative paths only. */
    protected static function url(string $s): ?string
    {
        $s = trim($s);
        if ($s === '' || strlen($s) > 1000) {
            return null;
        }
        if (preg_match('~^https?://[^\s<>"\']+$~i', $s) || preg_match('~^/(?!/)[^\s<>"\']*$~', $s)) {
            return $s;
        }
        if (preg_match('~^(www\.)[^\s<>"\']+\.[a-z]{2,}[^\s<>"\']*$~i', $s)) {
            return 'https://'.$s;
        }

        return null;
    }

    protected static function date(string $s): ?Carbon
    {
        $s = trim($s);
        if ($s === '' || $s === '0000-00-00 00:00:00') {
            return null;
        }
        try {
            $d = ctype_digit($s) && strlen($s) >= 9 ? Carbon::createFromTimestamp((int) ($s > 99999999999 ? $s / 1000 : $s)) : Carbon::parse($s);
        } catch (\Throwable) {
            return null;
        }

        return $d->year >= 1990 && $d->year <= (int) date('Y') + 1 ? $d : null;
    }

    /**
     * Keep ordinary formatting (paragraphs, headings, lists, links, images, tables, YouTube/Vimeo embeds) and drop
     * everything that can run code: scripts, styles, event attributes, javascript: links, other iframes.
     * Plain text becomes paragraphs.
     */
    public static function cleanHtml(string $html): string
    {
        $html = trim($html);
        if (! preg_match('/<[a-z!\/][^>]*>/i', $html)) {
            $paras = preg_split('/\R{2,}/', $html);

            return implode("\n", array_map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>', array_filter($paras, fn ($p) => trim($p) !== '')));
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xp = new DOMXPath($doc);
        foreach ($xp->query('//script|//style|//object|//embed|//applet|//meta|//link|//base|//form|//input|//button|//textarea|//select|//noscript|//svg|//math|//template|//frame|//frameset') as $n) {
            $n->parentNode?->removeChild($n);
        }
        foreach (iterator_to_array($xp->query('//iframe')) as $n) {
            $src = $n->getAttribute('src');
            $host = strtolower((string) parse_url($src, PHP_URL_HOST));
            $ok = preg_match('~^https://~i', $src) && preg_match('/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be|player\.vimeo\.com)$/', $host);
            if (! $ok) {
                $n->parentNode?->removeChild($n);
            }
        }
        foreach ($xp->query('//*') as $el) {
            /** @var DOMElement $el */
            foreach (iterator_to_array($el->attributes) as $a) {
                $name = strtolower($a->nodeName);
                $val = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($a->nodeValue, ENT_QUOTES | ENT_HTML5)));
                $bad = str_starts_with($name, 'on') || $name === 'style' && str_contains($val, 'expression') || $name === 'srcdoc'
                    || (in_array($name, ['href', 'src', 'action', 'formaction', 'poster', 'xlink:href', 'background'], true)
                        && (str_starts_with($val, 'javascript:') || str_starts_with($val, 'vbscript:') || (str_starts_with($val, 'data:') && ! preg_match('~^data:image/(png|jpe?g|gif|webp);base64,~', $val))));
                if ($bad) {
                    $el->removeAttribute($a->nodeName);
                }
            }
            if ($el->nodeName === 'a' && $el->getAttribute('target') === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $root = $doc->getElementById('__root') ?? $doc->documentElement;
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }
}
