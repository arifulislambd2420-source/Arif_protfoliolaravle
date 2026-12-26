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
        'general' => 'General', 'theme' => 'Theme', 'seo' => 'SEO', 'tracking' => 'Tracking', 'payments' => 'Payments', 'automation' => 'Automation', 'chatbot' => 'Chatbot', 'code' => 'Custom code',
    ];

    /** Pages whose Google title/description can be set one by one (key = Cms::pageKey() with "-" → "_"). */
    public const PAGES = [
        'home' => 'Home', 'about' => 'About', 'services' => 'Services', 'projects' => 'Projects', 'case_studies' => 'Case studies',
        'products' => 'Products', 'reviews' => 'Reviews', 'blog' => 'Blog', 'courses' => 'Courses', 'videos' => 'Videos',
    ];

    /** Social profiles: used for the footer icons and the "sameAs" links Google reads. key => label */
    public const SOCIALS = [
        'social_facebook' => 'Facebook page', 'social_facebook_profile' => 'Facebook profile (personal)', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube',
        'social_tiktok' => 'TikTok', 'social_linkedin' => 'LinkedIn', 'social_x' => 'X (Twitter)',
    ];

    /** Top-level addresses the site (or the server) already uses: a private sign-in address may not be one of these. */
    public const RESERVED_PATHS = 'admin,account,login,logout,register,about,services,projects,case-studies,products,reviews,blog,courses,videos,pay,chat,api,storage,deploy,sitemap,robots,privacy-policy,terms-and-conditions,cookie-policy,css,js,images,build,vendor,fonts,favicon,index,wp-admin,wp-login,dashboard,user,users';

    public const COLORS = ['color_p', 'color_pd', 'color_soft', 'color_amber', 'color_ink', 'color_muted', 'color_bg', 'color_dark'];

    /** @return array<string, array{0:string, 1?:string}> field => [type, validation rule] for one tab */
    protected function fields(string $tab): array
    {
        $f = match ($tab) {
            'general' => [
                'site_name' => ['text', 'nullable|string|max:120'], 'site_description' => ['textarea', 'nullable|string|max:320'],
                'whatsapp' => ['text', 'nullable|string|max:40'], 'favicon' => ['image'],
                'login_photo' => ['image'], 'login_bg' => ['image'],
                // private address for the admin sign-in; words that already belong to the site can never be used
                'admin_login_path' => ['text', ['nullable', 'regex:/^[a-z0-9][a-z0-9_-]{3,39}$/', 'not_in:'.self::RESERVED_PATHS]],
            ],
            'theme' => ['theme' => ['theme']] + collect(self::COLORS)->mapWithKeys(fn ($c) => [$c => ['color']])->all()
                + ['custom_css' => ['textarea', 'nullable|string|max:50000']],
            'seo' => [
                'seo_title_suffix' => ['text', 'nullable|string|max:60'], 'seo_og_image' => ['image'], 'seo_noindex' => ['bool'],
                'robots_extra' => ['textarea', 'nullable|string|max:2000'],
                // advanced: site verification, social cards, structured data (JSON-LD)
                'google_verify' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{10,100}$/'], 'bing_verify' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{10,100}$/'],
                'facebook_verify' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{10,100}$/'], 'pinterest_verify' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{10,100}$/'],
                'twitter_handle' => ['text', 'nullable|regex:/^@?[A-Za-z0-9_]{1,15}$/'], 'og_locale' => ['text', 'nullable|in:en_US,bn_BD,en_GB,hi_IN'],
                'theme_color' => ['color'], 'seo_max_preview' => ['bool'],
                'schema_on' => ['bool'], 'schema_type' => ['text', 'nullable|in:Person,Organization,LocalBusiness'], 'schema_name' => ['text', 'nullable|string|max:120'],
                'schema_job' => ['text', 'nullable|string|max:120'], 'schema_phone' => ['text', 'nullable|string|max:40'], 'schema_email' => ['text', 'nullable|email|max:120'],
                'schema_city' => ['text', 'nullable|string|max:80'], 'schema_country' => ['text', 'nullable|string|max:80'], 'schema_image' => ['image'],
                'schema_knows' => ['textarea', 'nullable|string|max:600'],
            ] + collect(self::SOCIALS)->mapWithKeys(fn ($l, $k) => [$k => ['text', 'nullable|url|max:255']])->all()
              + collect(self::PAGES)->flatMap(fn ($l, $k) => [
                "seo_{$k}_title" => ['text', 'nullable|string|max:120'], "seo_{$k}_desc" => ['textarea', 'nullable|string|max:320'],
                "seo_{$k}_og" => ['image'], "seo_{$k}_noindex" => ['bool'], "seo_{$k}_canonical" => ['text', 'nullable|url|max:255'],
            ])->all(),
            'tracking' => [
                'meta_pixel_id' => ['text', 'nullable|regex:/^\d{6,20}$/'], 'meta_capi_token' => ['secret', 'nullable|string|max:700'],
                'meta_test_code' => ['text', 'nullable|regex:/^[A-Za-z0-9_-]{1,40}$/'], 'capi_pageview' => ['bool'],
                'gtm_id' => ['text', 'nullable|regex:/^GTM-[A-Z0-9]{4,12}$/'], 'ga4_id' => ['text', 'nullable|regex:/^G-[A-Z0-9]{6,14}$/'],
                'ga4_api_secret' => ['secret', 'nullable|string|max:120'], 'tiktok_pixel_id' => ['text', 'nullable|regex:/^[A-Z0-9]{10,30}$/'],
                'track_events' => ['events'],
            ],
            'payments' => [
                'pay_bkash_on' => ['bool'], 'pay_bkash_number' => ['text', 'nullable|regex:/^[0-9+\s-]{10,20}$/'], 'pay_bkash_type' => ['text', 'nullable|in:Personal,Agent,Merchant'],
                'pay_nagad_on' => ['bool'], 'pay_nagad_number' => ['text', 'nullable|regex:/^[0-9+\s-]{10,20}$/'], 'pay_nagad_type' => ['text', 'nullable|in:Personal,Agent,Merchant'],
                'pay_rocket_on' => ['bool'], 'pay_rocket_number' => ['text', 'nullable|regex:/^[0-9+\s-]{10,20}$/'], 'pay_rocket_type' => ['text', 'nullable|in:Personal,Agent,Merchant'],
                'pay_bank_on' => ['bool'], 'pay_bank_details' => ['textarea', 'nullable|string|max:800'], 'pay_wa_on' => ['flag'],
                'pay_prices' => ['textarea', 'nullable|string|max:4000'],
        'purchase_on_paid' => ['bool'], 'enroll_via_form' => ['flag'],
                'pay_ssl_on' => ['bool'], 'pay_ssl_sandbox' => ['flag'], 'pay_ssl_store' => ['text', 'nullable|string|max:80'], 'pay_ssl_pass' => ['vault', 'nullable|string|max:200'],
                'pay_aamar_on' => ['bool'], 'pay_aamar_sandbox' => ['flag'], 'pay_aamar_store' => ['text', 'nullable|string|max:80'], 'pay_aamar_key' => ['vault', 'nullable|string|max:200'],
            ],
            'automation' => [
                'n8n_url' => ['text', 'nullable|url|max:500'], 'n8n_secret' => ['text', 'nullable|string|max:120'],
                'n8n_events' => ['csv'], 'auto_reply_on' => ['flag'], 'auto_reply_text' => ['textarea', 'nullable|string|max:1000'],
            ],
            'chatbot' => [
                'chat_on' => ['flag'], 'chat_name' => ['text', 'nullable|string|max:60'], 'chat_welcome' => ['text', 'nullable|string|max:300'],
                'chat_capture' => ['flag'], 'chat_auto_open' => ['text', 'nullable|integer|min:0|max:120'], 'chat_daily_limit' => ['text', 'nullable|integer|min:10|max:5000'],
        'chat_keep_days' => ['text', 'nullable|integer|min:1|max:365'], 'chat_human_mins' => ['text', 'nullable|integer|min:1|max:240'], 'chat_wait_text' => ['text', 'nullable|string|max:200'],
                'chat_provider' => ['text', 'nullable|in:'.implode(',', array_keys(\App\Services\ChatBot::PROVIDERS))],
                'chat_api_key' => ['secret', 'nullable|string|max:300'], 'chat_model' => ['text', 'nullable|string|max:120'],
                'chat_base_url' => ['text', 'nullable|url|max:300'], 'chat_n8n_url' => ['text', 'nullable|url|max:500'],
                'chat_menu' => ['menu'], 'chat_greet_salam' => ['text', 'nullable|string|max:300'], 'chat_greet_hello' => ['text', 'nullable|string|max:300'],
                'chat_menu_intro' => ['text', 'nullable|string|max:300'], 'chat_footer' => ['text', 'nullable|string|max:300'], 'chat_fallback' => ['textarea', 'nullable|string|max:600'],
                'chat_knowledge' => ['textarea', 'nullable|string|max:12000'], 'chat_system' => ['textarea', 'nullable|string|max:6000'],
            ],
            'code' => ['head_code' => ['textarea', 'nullable|string|max:50000'], 'body_code' => ['textarea', 'nullable|string|max:50000']],
            default => abort(404),
        };

        return $f;
    }

    protected const MESSAGES = [
        'admin_login_path.regex' => 'Use 4–40 small letters, numbers, - or _ (for example my-private-door). No spaces or slashes.',
        'admin_login_path.not_in' => 'That word is already used by the website. Pick a different one.',
        'meta_pixel_id.regex' => 'The Meta Pixel ID is only digits (for example 1234567890123456).',
        'meta_test_code.regex' => 'The test event code is letters and numbers only (for example TEST12345).',
        'gtm_id.regex' => 'The GTM ID looks like GTM-XXXXXXX.',
        'ga4_id.regex' => 'The GA4 measurement ID looks like G-XXXXXXXXXX.',
        'google_verify.regex' => 'Paste only the verification code (letters, numbers, - and _).',
        'bing_verify.regex' => 'Paste only the verification code (letters, numbers, - and _).',
        'facebook_verify.regex' => 'Paste only the verification code (letters, numbers, - and _).',
        'pinterest_verify.regex' => 'Paste only the verification code (letters, numbers, - and _).',
        'twitter_handle.regex' => 'The X (Twitter) handle looks like @arifulislambd.',
        'tiktok_pixel_id.regex' =>'The TikTok Pixel ID is capital letters and numbers (for example C1A2B3C4D5E6F7G8H9).',
    ];

    public function show(Request $request)
    {
        $asked = $request->query('tab');
        $tab = is_string($asked) && array_key_exists($asked, self::TABS) ? $asked : 'general';
        $data = ['tab' => $tab, 'tabs' => self::TABS, 'pages' => self::PAGES, 'socials' => self::SOCIALS];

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
        foreach (['meta_pixel_id', 'meta_test_code', 'site_name', 'whatsapp', 'seo_title_suffix', 'google_verify', 'bing_verify', 'facebook_verify', 'pinterest_verify', 'twitter_handle'] as $k) {
            if ($request->has($k)) {
                $request->merge([$k => trim((string) $request->input($k))]);
            }
        }
        if ($request->has('admin_login_path')) { // "/My-Login/" → "my-login"
            $request->merge(['admin_login_path' => strtolower(trim((string) $request->input('admin_login_path'), " \t\n\r\0\x0B/"))]);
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
        // a pasted full <meta> tag or "google-site-verification=..." → keep only the code itself
        foreach (['google_verify', 'bing_verify', 'facebook_verify', 'pinterest_verify'] as $k) {
            if ($request->has($k)) {
                $c = (string) $request->input($k);
                $c = preg_match('/content=["\']([^"\']+)["\']/i', $c, $m) ? $m[1] : $c;
                $request->merge([$k => trim(preg_replace('/^[a-z-]+site-verification=/i', '', trim($c)))]);
            }
        }
        $request->validate($rules, self::MESSAGES);

        $new = [];
        foreach ($fields as $k => $def) {
            switch ($def[0]) {
                case 'bool':
                    $new[$k] = $request->boolean($k) ? '1' : '';
                    break;
                case 'menu': // the numbered menu: title + keywords + reply, in order
                    if ($request->boolean('menu_posted')) {
                        $rows = [];
                        foreach ((array) $request->input('menu_title', []) as $n => $title) {
                            $title = trim(strip_tags((string) $title));
                            if ($title === '' || count($rows) >= 30) {
                                continue;
                            }
                            $rows[] = [
                                'title' => mb_substr($title, 0, 80),
                                'keywords' => mb_substr(trim(strip_tags((string) ($request->input('menu_kw', [])[$n] ?? ''))), 0, 400),
                                'reply' => mb_substr(trim((string) ($request->input('menu_reply', [])[$n] ?? '')), 0, 1500),
                            ];
                        }
                        $new[$k] = json_encode($rows, JSON_UNESCAPED_UNICODE);
                    }
                    break;
                case 'events': // which tracking events run, their Meta names and pages (Settings > Tracking)
                    if ($request->boolean('events_posted')) {
                        $rows = [];
                        foreach (\App\Services\EventMap::EVENTS as $ek => $def) {
                            $name = trim(strip_tags((string) ($request->input('ev_name', [])[$ek] ?? '')));
                            $name = preg_match('/^[A-Za-z0-9 _.-]{2,40}$/', $name) ? $name : '';
                            $pages = collect(explode(',', (string) ($request->input('ev_pages', [])[$ek] ?? '')))->map(fn ($p) => trim(preg_replace('/[^A-Za-z0-9\/_.-]/', '', $p)))->filter()->implode(', ');
                            $on = (bool) ($request->input('ev_on', [])[$ek] ?? false);
                            if ($on !== $def['on'] || ($name !== '' && $name !== $def['name']) || ($pages !== '' && $def['where'] === 'browser')) {
                                $rows[$ek] = ['on' => $on ? 1 : 0, 'name' => $name === $def['name'] ? '' : $name, 'pages' => $def['where'] === 'browser' ? $pages : ''];
                            }
                        }
                        $new[$k] = json_encode($rows);
                    }
                    break;
                case 'vault': // an encrypted secret: never shown again, blank keeps it
                    if ($request->boolean($k.'_clear')) {
                        $new[$k] = '';
                    } elseif (filled($request->input($k))) {
                        $new[$k] = \App\Services\Payments::lock(trim((string) $request->input($k)));
                    }
                    break;
                case 'flag': // on/off that is ON by default until first saved
                    $new[$k] = $request->boolean($k) ? '1' : '0';
                    break;
                case 'csv':
                    // '-' = "none ticked" (an empty value would fall back to the defaults)
                    $new[$k] = implode(',', array_values(array_intersect(array_keys(\App\Services\Automation::EVENTS), (array) $request->input($k, [])))) ?: '-';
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
                    } elseif ($request->has($k.'_url')) { // picked from the library or pasted
                        $url = trim((string) $request->input($k.'_url'));
                        if ($url !== '' && $url !== (string) setting($k, '') && ! preg_match('~^(https?://|/(?!/))[^\s"\'<>\\\\]*$~i', $url)) {
                            return back()->withErrors([$k => 'The image address must start with https:// (or / for a file on this site).'])->withInput();
                        }
                        $new[$k] = $url;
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

    // ---------- automation & chatbot tools ----------

    public function n8nTest()
    {
        $url = \App\Services\Automation::url();
        if ($url === '') {
            return back()->with('err', 'Save the n8n webhook address first.');
        }
        $payload = [
            'event' => 'lead.created', 'test' => true,
            'auto_reply' => \App\Services\Automation::replyText(['name' => 'Test Client', 'service' => 'Facebook Ads']),
            'lead' => ['id' => 0, 'name' => 'Test Client', 'email' => 'test@example.com', 'phone' => '01700000000', 'whatsapp' => '8801700000000',
                'service' => 'Facebook Ads', 'source' => 'test', 'data' => ['message' => 'This is a test lead from the admin panel.'], 'admin_url' => url('/admin/leads')],
            'callbacks' => \App\Services\Automation::callbacks(),
        ];
        $err = \App\Services\Automation::post($url, (string) setting('n8n_secret', ''), $payload);
        ActivityLog::record('automation.test', 'n8n test event');

        return $err ? back()->with('err', $err) : back()->with('ok', 'n8n received the test lead. Open the workflow executions to see it.');
    }

    public function n8nToken()
    {
        Cms::saveSettings(['n8n_api_token' => \App\Services\Automation::newToken()]);
        ActivityLog::record('automation.token', 'API key created');

        return redirect('/admin/settings?tab=automation')->with('ok', 'New API key created. Put it in n8n (header Authorization: Bearer …).');
    }

    /** A starter workflow to import in n8n: webhook → note on the lead → mark Contacted. */
    public function n8nWorkflow()
    {
        $key = \App\Services\Automation::token() ?: 'PASTE_API_KEY';
        $h = ['sendHeaders' => true, 'headerParameters' => ['parameters' => [['name' => 'Authorization', 'value' => 'Bearer '.$key]]]];
        $wf = [
            'name' => 'Ariful site - new lead auto reply',
            'nodes' => [
                ['parameters' => ['httpMethod' => 'POST', 'path' => 'ariful-leads', 'options' => (object) []], 'name' => 'Lead from website', 'type' => 'n8n-nodes-base.webhook', 'typeVersion' => 2, 'position' => [0, 0], 'webhookId' => (string) Str::uuid()],
                ['parameters' => ['method' => 'POST', 'url' => '={{ $json.body.callbacks.note }}', 'sendBody' => true, 'specifyBody' => 'json',
                    'jsonBody' => '={{ JSON.stringify({ body: "Auto-reply prepared: " + $json.body.auto_reply }) }}'] + $h,
                    'name' => 'Write note on lead', 'type' => 'n8n-nodes-base.httpRequest', 'typeVersion' => 4.2, 'position' => [260, 0]],
                ['parameters' => ['method' => 'PATCH', 'url' => '={{ $("Lead from website").item.json.body.callbacks.update }}', 'sendBody' => true, 'specifyBody' => 'json',
                    'jsonBody' => '={"status":"contacted"}'] + $h,
                    'name' => 'Mark as Contacted', 'type' => 'n8n-nodes-base.httpRequest', 'typeVersion' => 4.2, 'position' => [520, 0]],
            ],
            'connections' => [
                'Lead from website' => ['main' => [[['node' => 'Write note on lead', 'type' => 'main', 'index' => 0]]]],
                'Write note on lead' => ['main' => [[['node' => 'Mark as Contacted', 'type' => 'main', 'index' => 0]]]],
            ],
            'settings' => (object) [],
        ];

        return response()->json($wf, 200, ['Content-Disposition' => 'attachment; filename="ariful-n8n-starter-workflow.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function chatTest(Request $request)
    {
        $q = Str::limit(trim((string) $request->input('q')), 500, '');
        if ($q === '') {
            return response()->json(['reply' => 'Type a question first.']);
        }

        return response()->json(['reply' => \App\Services\ChatBot::reply('admin-test', $q, [], url('/'))]);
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
