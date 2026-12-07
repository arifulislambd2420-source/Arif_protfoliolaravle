<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SeoController;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Post;
use App\Services\MediaService;
use App\Support\Cms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public const TABS = [
        'general' => 'General', 'theme' => 'Theme', 'seo' => 'SEO', 'tracking' => 'Tracking', 'code' => 'Custom code',
    ];

    /** Pages whose Google title/description can be set one by one (key = Cms::pageKey() with "-" → "_"). */
    public const PAGES = [
        'home' => 'Home', 'about' => 'About', 'services' => 'Services', 'projects' => 'Projects', 'case_studies' => 'Case studies',
        'products' => 'Products', 'reviews' => 'Reviews', 'blog' => 'Blog', 'courses' => 'Courses', 'videos' => 'Videos',
    ];

    public const COLORS = ['color_p', 'color_pd', 'color_soft', 'color_amber', 'color_ink', 'color_muted', 'color_bg', 'color_dark'];

    /** @return array<string, array{0:string, 1?:string}> field => [type, validation rule] for one tab */
    protected function fields(string $tab): array
    {
        $f = match ($tab) {
            'general' => [
                'site_name' => ['text', 'nullable|string|max:120'], 'site_description' => ['textarea', 'nullable|string|max:320'],
                'whatsapp' => ['text', 'nullable|string|max:40'], 'favicon' => ['image'],
            ],
            'theme' => ['theme' => ['theme']] + collect(self::COLORS)->mapWithKeys(fn ($c) => [$c => ['color']])->all()
                + ['custom_css' => ['textarea', 'nullable|string|max:50000']],
            'seo' => [
                'seo_title_suffix' => ['text', 'nullable|string|max:60'], 'seo_og_image' => ['image'], 'seo_noindex' => ['bool'],
                'robots_extra' => ['textarea', 'nullable|string|max:2000'],
            ] + collect(self::PAGES)->flatMap(fn ($l, $k) => [
                "seo_{$k}_title" => ['text', 'nullable|string|max:120'], "seo_{$k}_desc" => ['textarea', 'nullable|string|max:320'],
            ])->all(),
            'tracking' => [
                'meta_pixel_id' => ['text', 'nullable|regex:/^\d{6,20}$/'], 'meta_capi_token' => ['secret', 'nullable|string|max:700'],
                'meta_test_code' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{1,40}$/'], 'capi_pageview' => ['bool'],
                'gtm_id' => ['text', 'nullable|regex:/^GTM-[A-Z0-9]{4,12}$/'], 'ga4_id' => ['text', 'nullable|regex:/^G-[A-Z0-9]{6,14}$/'],
                'ga4_api_secret' => ['secret', 'nullable|string|max:120'], 'tiktok_pixel_id' => ['text', 'nullable|regex:/^[A-Z0-9]{10,30}$/'],
            ],
            'code' => ['head_code' => ['textarea', 'nullable|string|max:50000'], 'body_code' => ['textarea', 'nullable|string|max:50000']],
            default => abort(404),
        };

        return $f;
    }

    protected const MESSAGES = [
        'meta_pixel_id.regex' => 'The Meta Pixel ID is only digits (for example 1234567890123456).',
        'meta_test_code.regex' => 'The test event code is letters and numbers only (for example TEST12345).',
        'gtm_id.regex' => 'The GTM ID looks like GTM-XXXXXXX.',
        'ga4_id.regex' => 'The GA4 measurement ID looks like G-XXXXXXXXXX.',
        'tiktok_pixel_id.regex' => 'The TikTok Pixel ID is capital letters and numbers (for example C1A2B3C4D5E6F7G8H9).',
    ];

    public function show(Request $request)
    {
        $asked = $request->query('tab');
        $tab = is_string($asked) && array_key_exists($asked, self::TABS) ? $asked : 'general';
        $data = ['tab' => $tab, 'tabs' => self::TABS, 'pages' => self::PAGES];

        if ($tab === 'seo') {
            $data['seo'] = $this->seoHealth();
        }
        if ($tab === 'tracking') {
            $data += $this->trackingStatus();
        }

        return view('admin.settings', $data);
    }

    public function save(Request $request)
    {
        $tab = (string) $request->input('tab');
        $fields = $this->fields($tab);

        // tidy the IDs before checking them
        foreach (['gtm_id', 'ga4_id', 'tiktok_pixel_id'] as $k) {
            if ($request->has($k)) {
                $request->merge([$k => strtoupper(trim((string) $request->input($k)))]);
            }
        }
        foreach (['meta_pixel_id', 'meta_test_code', 'site_name', 'whatsapp', 'seo_title_suffix'] as $k) {
            if ($request->has($k)) {
                $request->merge([$k => trim((string) $request->input($k))]);
            }
        }
        $rules = [];
        foreach ($fields as $k => $def) {
            if (isset($def[1])) {
                $rules[$k] = $def[1];
            }
        }
        if ($tab === 'theme') {
            $rules['theme'] = 'nullable|in:'.implode(',', array_keys(config('themes.presets')));
            foreach (self::COLORS as $c) {
                $rules[$c] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
            }
        }
        $request->validate($rules, self::MESSAGES);

        $new = [];
        foreach ($fields as $k => $def) {
            switch ($def[0]) {
                case 'bool':
                    $new[$k] = $request->boolean($k) ? '1' : '';
                    break;
                case 'image':
                    if ($request->hasFile($k)) {
                        try {
                            $new[$k] = MediaService::upload($request->file($k))->url;
                        } catch (\InvalidArgumentException $e) {
                            return back()->withErrors([$k => $e->getMessage()]);
                        }
                    } elseif ($request->boolean($k.'_remove')) {
                        $new[$k] = '';
                    }
                    break;
                case 'color':
                    $new[$k] = $request->boolean($k.'_on') ? (string) $request->input($k) : '';
                    break;
                case 'secret': // never shown again; blank keeps the saved value
                    if ($request->boolean($k.'_clear')) {
                        $new[$k] = '';
                    } elseif (filled($request->input($k))) {
                        $new[$k] = trim((string) $request->input($k));
                    }
                    break;
                default:
                    $new[$k] = (string) $request->input($k, '');
            }
        }

        $diff = [];
        foreach ($new as $k => $v) {
            $old = (string) setting($k, '');
            if ($old !== (string) $v) {
                $diff[$k] = ['old' => $old, 'new' => (string) $v];
            }
        }
        Cms::saveSettings($new);
        if ($diff) {
            ActivityLog::record('settings.update', self::TABS[$tab].': '.count($diff).' setting(s)', $diff);
        }

        return redirect('/admin/settings?tab='.$tab)->with('ok', $diff ? 'Saved.' : 'Nothing changed.');
    }

    // ---------- tracking tools ----------

    /** What the tracking tab shows: format checks, mistakes that double-count, and the tags the site really prints. */
    protected function trackingStatus(): array
    {
        $pixel = setting('meta_pixel_id');
        $token = setting('meta_capi_token');
        $gtm = setting('gtm_id');
        $ga4 = setting('ga4_id');
        $tt = setting('tiktok_pixel_id');
        $head = (string) setting('head_code', '');

        $c = [];
        $add = function (string $level, string $text) use (&$c) {
            $c[] = compact('level', 'text');
        };
        if (! $pixel && ! $gtm && ! $ga4 && ! $tt) {
            $add('warn', 'No tracking is connected yet.');
        }
        if ($pixel && ! preg_match('/^\d{6,20}$/', $pixel)) {
            $add('warn', "The saved Meta Pixel ID “{$pixel}” does not look right (it should be digits only).");
        }
        if ($ga4 && ! preg_match('/^G-[A-Z0-9]{6,14}$/', $ga4)) {
            $add('warn', "The saved GA4 ID “{$ga4}” does not look right (G-XXXXXXXXXX).");
        }
        if ($gtm && ! preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) {
            $add('warn', "The saved GTM ID “{$gtm}” does not look right (GTM-XXXXXXX).");
        }
        if ($pixel && $token) {
            $add('ok', 'Meta Pixel and Conversions API are both set up — events are sent from the browser and the server and de-duplicated.');
        } elseif ($pixel) {
            $add('info', 'Meta Pixel works in the browser only. Add a Conversions API token to also send events from the server (better accuracy with ad blockers).');
        } elseif ($token) {
            $add('warn', 'A Conversions API token is saved but there is no Pixel ID, so nothing is sent to Meta.');
        }
        if ($token && setting('meta_test_code')) {
            $add('warn', 'A test event code is still set, so server events are tagged as test events. Clear it once you have finished testing.');
        }
        if ($token && ! setting('capi_pageview')) {
            $add('info', 'Page views are sent from the browser only; lead and button events are sent from both. Tick the PageView box if you want page views from the server too.');
        }
        if ($gtm && $ga4) {
            $add('warn', 'Both GTM and GA4 are set. If your GTM container also contains a GA4 tag, every visit is counted twice — use only one of them.');
        }
        if ($ga4 && ! setting('ga4_api_secret')) {
            $add('info', 'GA4 collects page views in the browser. Add the API secret to also send lead events from the server.');
        }
        if ($pixel && str_contains($head, 'fbevents.js')) {
            $add('warn', 'Your custom head code already loads the Meta Pixel, and a Pixel ID is saved above too — the Pixel would fire twice.');
        }
        if (($gtm || $ga4) && preg_match('~googletagmanager\.com/(gtm|gtag)~', $head)) {
            $add('warn', 'Your custom head code already loads Google Tag Manager / gtag, and an ID is saved above too — it would load twice.');
        }
        if (! array_filter($c, fn ($i) => $i['level'] === 'warn') && ($pixel || $gtm || $ga4 || $tt)) {
            $add('ok', 'No problems found in your tracking setup.');
        }

        // the tags the public pages will actually print
        $html = view('partials.tracking-head', ['pageEventId' => 'admin-check'])->render();
        $tags = [
            'Google Tag Manager' => str_contains($html, 'googletagmanager.com/gtm.js'),
            'Google Analytics 4' => str_contains($html, 'googletagmanager.com/gtag/js'),
            'Meta Pixel' => str_contains($html, 'fbevents.js'),
            'TikTok Pixel' => str_contains($html, 'analytics.tiktok.com'),
            'Your custom head code' => trim($head) !== '',
        ];

        return [
            'checks' => $c, 'tags' => $tags,
            'has' => ['meta' => (bool) ($pixel && $token), 'ga4' => (bool) $ga4, 'meta_token' => (bool) $token, 'ga4_secret' => (bool) setting('ga4_api_secret')],
        ];
    }

    public function testMeta(Request $request)
    {
        $pixel = setting('meta_pixel_id');
        $token = setting('meta_capi_token');
        $code = trim((string) ($request->input('test_code') ?: setting('meta_test_code', '')));
        if (! $pixel || ! $token) {
            return back()->with('err', 'Save a Meta Pixel ID and a Conversions API token first.');
        }
        if (! preg_match('/^[A-Za-z0-9_-]{1,40}$/', $code)) {
            return back()->with('err', 'Type your test event code first (Events Manager → Test events). Without one, a test would be counted as a real event.');
        }

        try {
            $res = Http::timeout(10)->acceptJson()->post("https://graph.facebook.com/v21.0/{$pixel}/events", [
                'access_token' => $token,
                'test_event_code' => $code,
                'data' => [[
                    'event_name' => 'PageView', 'event_time' => time(), 'event_id' => 'admin-test-'.Str::uuid(),
                    'action_source' => 'website', 'event_source_url' => url('/'),
                    'user_data' => ['client_ip_address' => $request->ip(), 'client_user_agent' => (string) $request->userAgent()],
                ]],
            ]);
        } catch (\Throwable $e) {
            return back()->with('err', 'Could not reach Meta: '.Str::limit($e->getMessage(), 140));
        }

        ActivityLog::record('tracking.test', 'Meta test event');
        if ($res->successful() && (int) $res->json('events_received', 0) >= 1) {
            return back()->with('ok', "Meta received the test event. Open Events Manager → Test events and look for “{$code}” (it shows up within a few seconds). Trace ID: ".$res->json('fbtrace_id'));
        }

        $msg = $res->json('error.message') ?: 'Meta answered with status '.$res->status().'.';
        $hint = (int) $res->json('error.code') === 190 ? ' The token is invalid or expired — generate a new one in Events Manager.' : '';

        return back()->with('err', 'Meta refused the test event: '.Str::limit($msg, 220).$hint);
    }

    public function testGa4(Request $request)
    {
        $id = setting('ga4_id');
        $secret = setting('ga4_api_secret');
        if (! $id || ! $secret) {
            return back()->with('err', 'Save the GA4 measurement ID and the API secret first.');
        }

        try {
            // Google's validation endpoint: checks the event format and records nothing
            $res = Http::timeout(10)->acceptJson()->post('https://www.google-analytics.com/debug/mp/collect?'.http_build_query(['measurement_id' => $id, 'api_secret' => $secret]), [
                'client_id' => 'admin.test', 'events' => [['name' => 'generate_lead', 'params' => ['page_location' => url('/')]]],
            ]);
        } catch (\Throwable $e) {
            return back()->with('err', 'Could not reach Google: '.Str::limit($e->getMessage(), 140));
        }

        ActivityLog::record('tracking.test', 'GA4 validation');
        $msgs = collect($res->json('validationMessages', []))->pluck('description')->filter();
        if ($res->successful() && $msgs->isEmpty()) {
            return back()->with('ok', 'Google accepted the event format. (This check cannot confirm the API secret itself — after a real lead, look for “generate_lead” in GA4 → Realtime.)');
        }

        return back()->with('err', 'Google found a problem: '.Str::limit($msgs->implode('; ') ?: 'status '.$res->status(), 220));
    }

    // ---------- SEO health ----------

    protected function seoHealth(): array
    {
        $posts = Post::live()->get(['id', 'title', 'meta_description', 'excerpt', 'image']);
        $courses = Course::live()->get(['id', 'title', 'meta_description', 'excerpt', 'image']);
        $items = $posts->map(fn ($p) => ['res' => 'posts', 'it' => $p])->merge($courses->map(fn ($c) => ['res' => 'courses', 'it' => $c]));

        return [
            'urls' => count(SeoController::entries()),
            'no_desc' => $items->filter(fn ($i) => ! $i['it']->meta_description && ! $i['it']->excerpt)->values(),
            'no_image' => $items->filter(fn ($i) => ! $i['it']->image)->count(),
            'items' => $items->count(),
        ];
    }
}
