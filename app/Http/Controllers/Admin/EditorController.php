<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\Course;
use App\Models\EditorVersion;
use App\Models\Post;
use App\Support\Cms;
use Illuminate\Http\Request;

class EditorController extends Controller
{
    public const PAGES = [
        '/' => 'Home', '/about' => 'About', '/services' => 'Services', '/projects' => 'Projects',
        '/case-studies' => 'Case Studies', '/reviews' => 'Reviews', '/products' => 'Products',
        '/blog' => 'Blog', '/courses' => 'Courses', '/videos' => 'Videos',
    ];

    public function index(Request $request)
    {
        $path = '/'.ltrim((string) $request->query('path', '/'), '/');
        abort_if(str_contains($path, '//') || str_contains($path, '..') || preg_match('/[^\w\-\/]/', $path), 404);
        $key = Cms::pageKey($path);
        $themeVars = array_keys(config('themes.presets.blue'));

        return view('admin.editor', [
            'groups' => $this->pageChoices(),
            'pages' => self::PAGES,
            'path' => $path,
            'data' => [
                'path' => $path,
                'pageKey' => $key,
                'page' => Cms::styleData($key),
                'global' => Cms::styleData('_global'),
                'themeVars' => $themeVars,
                'breakpoints' => Cms::BREAKPOINTS,
            ],
        ]);
    }

    /** Main pages first, then the live posts and courses (they can be styled too). */
    protected function pageChoices(): array
    {
        $groups = ['Main pages' => self::PAGES];
        $posts = Post::live()->limit(60)->get(['slug', 'title'])->mapWithKeys(fn ($p) => ['/blog/'.$p->slug => $p->title])->all();
        $courses = Course::live()->limit(60)->get(['slug', 'title'])->mapWithKeys(fn ($c) => ['/courses/'.$c->slug => $c->title])->all();
        if ($posts) {
            $groups['Blog posts'] = $posts;
        }
        if ($courses) {
            $groups['Courses'] = $courses;
        }

        return $groups;
    }

    /** Everything a save can change, as it is right now — the unit stored in a version and put back by a restore. */
    protected function capture(string $pageKey, array $textKeys, array $colorKeys): array
    {
        return [
            'page' => Cms::styleData($pageKey),
            'global' => Cms::styleData('_global'),
            'texts' => collect($textKeys)->mapWithKeys(fn ($k) => [$k => Content::where('key', $k)->value('value')])->all(), // null = never edited
            'theme' => collect($colorKeys)->mapWithKeys(fn ($k) => [$k => (string) setting($k, '')])->all(),
        ];
    }

    protected function applyCapture(string $pageKey, array $c): void
    {
        $p = $c['page'] ?? [];
        Cms::saveStyleData($pageKey, $p['rules'] ?? [], $p['css'] ?? '', $p['tablet'] ?? [], $p['mobile'] ?? []);
        if (isset($c['global'])) {
            $g = $c['global'];
            Cms::saveStyleData('_global', $g['rules'] ?? [], $g['css'] ?? '', $g['tablet'] ?? [], $g['mobile'] ?? []);
        }
        foreach ($c['texts'] ?? [] as $k => $v) {
            if ($v === null) {
                Content::where('key', $k)->delete(); // back to the design default
                Cms::flush();
            } else {
                Cms::put($k, (string) $v);
            }
        }
        if (! empty($c['theme'])) {
            Cms::saveSettings($c['theme']);
        }
    }

    public function save(Request $request)
    {
        $d = $request->validate([
            'path' => 'required|string|max:200',
            'page' => 'required|array',
            'page.rules' => 'nullable|array', 'page.tablet' => 'nullable|array', 'page.mobile' => 'nullable|array',
            'page.css' => 'nullable|string|max:100000',
            'global' => 'nullable|array',
            'global.rules' => 'nullable|array', 'global.tablet' => 'nullable|array', 'global.mobile' => 'nullable|array',
            'texts' => 'nullable|array',
            'theme' => 'nullable|array',
        ]);
        $path = '/'.ltrim($d['path'], '/');
        $key = Cms::pageKey($path);

        // what is being saved, cleaned the same way it will be stored
        $texts = [];
        foreach ($d['texts'] ?? [] as $k => $value) {
            if (preg_match('/^[\w.\-]{1,120}$/', (string) $k)) {
                $texts[$k] = is_string($value) ? $value : '';
            }
        }
        $colors = [];
        foreach (array_keys(config('themes.presets.blue')) as $v) {
            if (array_key_exists($v, $d['theme'] ?? [])) {
                $c = (string) $d['theme'][$v];
                $colors['color_'.$v] = preg_match('/^#[0-9a-fA-F]{3,8}$/', $c) ? $c : '';
            }
        }
        $newPage = [
            'rules' => Cms::cleanRules($d['page']['rules'] ?? []), 'tablet' => Cms::cleanRules($d['page']['tablet'] ?? []),
            'mobile' => Cms::cleanRules($d['page']['mobile'] ?? []), 'css' => (string) ($d['page']['css'] ?? ''),
        ];
        $newGlobal = array_key_exists('global', $d) ? [
            'rules' => Cms::cleanRules($d['global']['rules'] ?? []), 'tablet' => Cms::cleanRules($d['global']['tablet'] ?? []),
            'mobile' => Cms::cleanRules($d['global']['mobile'] ?? []), 'css' => '',
        ] : null;

        // keep what was there before, but only when something really changes
        $before = $this->capture($key, array_keys($texts), array_keys($colors));
        $changedTexts = array_filter($texts, fn ($v, $k) => (string) ($before['texts'][$k] ?? "\0") !== $v, ARRAY_FILTER_USE_BOTH);
        $changedColors = array_filter($colors, fn ($v, $k) => $before['theme'][$k] !== $v, ARRAY_FILTER_USE_BOTH);
        $pageChanged = $newPage != $before['page'];
        $globalChanged = $newGlobal !== null && ($newGlobal['rules'] != $before['global']['rules'] || $newGlobal['tablet'] != $before['global']['tablet'] || $newGlobal['mobile'] != $before['global']['mobile']);
        if (! $pageChanged && ! $globalChanged && ! $changedTexts && ! $changedColors) {
            return response()->json(['ok' => true, 'changed' => false]);
        }

        $nRules = count($newPage['rules']) + count($newPage['tablet']) + count($newPage['mobile']);
        $summary = implode(', ', array_filter([
            $pageChanged ? "page styles ($nRules rule(s))" : null, $globalChanged ? 'header/footer styles' : null,
            $changedTexts ? count($changedTexts).' text(s)' : null, $changedColors ? 'theme colors' : null,
        ]));
        EditorVersion::snapshot($key, $path, $before, 'Saved: '.$summary);

        Cms::saveStyleData($key, $newPage['rules'], $newPage['css'], $newPage['tablet'], $newPage['mobile']);
        if ($newGlobal) {
            Cms::saveStyleData('_global', $newGlobal['rules'], '', $newGlobal['tablet'], $newGlobal['mobile']);
        }
        foreach ($texts as $k => $v) {
            Cms::put($k, $v);
        }
        if ($colors) {
            Cms::saveSettings($colors);
        }
        ActivityLog::record('editor.save', $path, array_filter([
            'style rules' => $nRules, 'texts' => count($changedTexts) ?: null,
            'theme colors' => $changedColors ? implode(', ', array_keys($changedColors)) : null,
        ]));

        return response()->json(['ok' => true, 'changed' => true]);
    }

    public function versions(Request $request)
    {
        $key = Cms::pageKey('/'.ltrim((string) $request->query('path', '/'), '/'));

        return response()->json(EditorVersion::where('page_key', $key)->orderByDesc('id')->limit(EditorVersion::KEEP)->get()
            ->map(fn ($v) => [
                'id' => $v->id, 'summary' => $v->summary, 'by' => $v->user_name,
                'ago' => $v->created_at->diffForHumans(), 'at' => $v->created_at->format('d M Y, H:i'),
            ]));
    }

    /** Put a page back the way it was before a save (the current state is kept as a new version first). */
    public function restore(EditorVersion $version)
    {
        $d = $version->data;
        $textKeys = array_keys($d['texts'] ?? []);
        $colorKeys = array_keys($d['theme'] ?? []);
        EditorVersion::snapshot($version->page_key, $version->path, $this->capture($version->page_key, $textKeys, $colorKeys), "Before restoring the version from {$version->created_at->format('d M, H:i')}");
        $this->applyCapture($version->page_key, $d);
        ActivityLog::record('editor.restore', $version->path, ['version' => $version->id, 'from' => $version->created_at->format('d M Y H:i')]);

        return response()->json(['ok' => true]);
    }
}
