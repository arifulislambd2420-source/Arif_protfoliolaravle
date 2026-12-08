<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Cms;
use Illuminate\Http\Request;

/** Cookie pop-up and the legal pages (Privacy, Terms, Cookie policy). Admin > Legal & cookies. */
class LegalController extends Controller
{
    public const DOCS = ['privacy' => 'Privacy Policy', 'terms' => 'Terms & Conditions', 'cookies' => 'Cookie Policy'];

    /** Tags that may stay in a legal page. Everything else (scripts, forms, event attributes) is removed. */
    public static function clean(string $html): string
    {
        $html = strip_tags($html, '<p><h2><h3><h4><ul><ol><li><b><strong><i><em><u><a><br><blockquote><hr><table><thead><tbody><tr><th><td><span><div>');
        $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*(javascript|data|vbscript):[^"\']*\2/i', '$1=$2#$2', $html);

        return trim($html);
    }

    public function show()
    {
        return view('admin.legal', ['docs' => self::DOCS]);
    }

    public function save(Request $r)
    {
        $d = $r->validate([
            'cookie_title' => 'nullable|string|max:120', 'cookie_text' => 'nullable|string|max:1500',
            'cookie_accept' => 'nullable|string|max:40', 'cookie_decline' => 'nullable|string|max:40',
            'cookie_version' => 'nullable|integer|min:1|max:9999',
            'legal_privacy_html' => 'nullable|string|max:60000', 'legal_terms_html' => 'nullable|string|max:60000', 'legal_cookies_html' => 'nullable|string|max:60000',
        ]);
        $save = [];
        foreach (['cookie_on', 'cookie_block', 'cookie_decline_on'] as $k) {
            $save[$k] = $r->boolean($k) ? '1' : '0';
        }
        foreach (['cookie_title', 'cookie_accept', 'cookie_decline'] as $k) {
            $save[$k] = trim(strip_tags((string) ($d[$k] ?? '')));
        }
        $save['cookie_text'] = trim(strip_tags((string) ($d['cookie_text'] ?? '')));
        $save['cookie_version'] = (string) max(1, (int) ($d['cookie_version'] ?? 1));
        if ($r->boolean('cookie_reask')) { // ask everybody again, e.g. after the policy changed
            $save['cookie_version'] = (string) (((int) setting('cookie_version', 1)) + 1);
        }
        foreach (array_keys(self::DOCS) as $doc) {
            $save["legal_{$doc}_html"] = self::clean((string) ($d["legal_{$doc}_html"] ?? ''));
        }
        Cms::saveSettings($save);
        ActivityLog::record('legal.save', 'Cookie pop-up / legal pages changed');

        return back()->with('ok', 'Saved. Your legal pages and cookie pop-up are updated.');
    }
}
