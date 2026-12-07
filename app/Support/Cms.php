<?php

namespace App\Support;

use App\Models\Content;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Cms
{
    protected static ?array $content = null;

    protected static ?array $settings = null;

    public static function content(): array
    {
        return static::$content ??= Cache::rememberForever('cms.content', fn () => array_merge(
            json_decode(file_get_contents(resource_path('content/defaults.json')), true),
            Content::pluck('value', 'key')->all()
        ));
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) (static::content()[$key] ?? $default);
    }

    public static function put(string $key, ?string $value): void
    {
        Content::updateOrCreate(['key' => $key], ['value' => $value]);
        static::flush();
    }

    public static function settings(): array
    {
        return static::$settings ??= Cache::rememberForever('cms.settings', fn () => Setting::pluck('value', 'key')->all());
    }

    public static function setting(string $key, $default = null)
    {
        $v = static::settings()[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function saveSettings(array $data): void
    {
        foreach ($data as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget('cms.content');
        Cache::forget('cms.settings');
        static::$content = static::$settings = null;
    }

    /** [form slug] shortcode → rendered form */
    public static function shortcodes(string $html): string
    {
        if (! str_contains($html, '[form ')) {
            return $html;
        }

        return preg_replace_callback('/\[form ([\w-]+)\]/', function ($m) {
            $form = \App\Models\Form::where('slug', $m[1])->where('is_published', true)->first();

            return $form ? view('forms.render', compact('form'))->render() : '';
        }, $html);
    }

    // ---------- visual editor (per-element style overrides) ----------

    public static function pageKey(?string $path = null): string
    {
        $k = trim($path ?? request()->path(), '/');

        return $k === '' ? 'home' : $k;
    }

    /** Screen widths for the tablet / mobile style layers made in the visual editor. */
    public const BREAKPOINTS = ['tablet' => 900, 'mobile' => 600];

    /** @return array{rules: array, tablet: array, mobile: array, css: string} desktop rules + the two smaller-screen layers */
    public static function styleData(string $key): array
    {
        $d = json_decode((string) static::setting('vedit.'.$key, ''), true);
        $get = fn ($k) => is_array($d[$k] ?? null) ? $d[$k] : [];

        return ['rules' => $get('rules'), 'tablet' => $get('tablet'), 'mobile' => $get('mobile'), 'css' => (string) ($d['css'] ?? '')];
    }

    public static function saveStyleData(string $key, array $rules, string $css = '', array $tablet = [], array $mobile = []): void
    {
        static::saveSettings(['vedit.'.$key => json_encode([
            'rules' => static::cleanRules($rules), 'tablet' => static::cleanRules($tablet), 'mobile' => static::cleanRules($mobile), 'css' => $css,
        ], JSON_UNESCAPED_UNICODE)]);
    }

    public static function cleanRules(array $rules): array
    {
        $out = [];
        foreach ($rules as $sel => $props) {
            $sel = trim(preg_replace('/[{};<]/', '', (string) $sel));
            if ($sel === '' || ! is_array($props)) {
                continue;
            }
            foreach ($props as $p => $v) {
                $v = trim(preg_replace('/[{};<]|!important/i', '', (string) $v));
                if (preg_match('/^-?[a-z][a-z-]*$/', (string) $p) && $v !== '' && strlen($v) < 600) {
                    $out[$sel][$p] = $v;
                }
            }
        }

        return $out;
    }

    public static function rulesToCss(array $rules): string
    {
        $css = '';
        foreach (static::cleanRules($rules) as $sel => $props) {
            $css .= $sel.'{'.collect($props)->map(fn ($v, $p) => "$p:$v !important")->implode(';').'}'."\n";
        }

        return $css;
    }

    /** CSS made in the visual editor: global (header/footer) + this page + this page's custom CSS */
    public static function visualCss(): string
    {
        $g = static::styleData('_global');
        $p = static::styleData(static::pageKey());
        $css = static::rulesToCss($g['rules']).static::rulesToCss($p['rules']);
        // smaller screens come after, so they win over the desktop rules (mobile last)
        foreach (static::BREAKPOINTS as $name => $px) {
            $inner = static::rulesToCss($g[$name]).static::rulesToCss($p[$name]);
            if ($inner !== '') {
                $css .= "@media (max-width:{$px}px){\n{$inner}}\n";
            }
        }

        return str_ireplace('</style', '', $css.$p['css']);
    }

    public static function themeCss(): string
    {
        $themes = config('themes.presets');
        $vars = $themes[static::setting('theme', 'blue')] ?? reset($themes);
        foreach (array_keys(config('themes.presets.blue')) as $var) {
            if ($c = static::setting('color_'.$var)) {
                $vars[$var] = $c;
            }
        }
        $css = collect($vars)->map(fn ($v, $k) => "--$k:$v")->implode(';');

        return ':root{'.$css.'}';
    }
}
