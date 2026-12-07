<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlocklistEntry;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\LeadNotifier;
use App\Services\SpamFilter;
use App\Support\Cms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class InboxSettingsController extends Controller
{
    public function show()
    {
        $opts = [];
        foreach (SpamFilter::DEFAULTS as $k => $v) {
            $opts[$k] = SpamFilter::opt($k);
        }

        return view('admin.leads.settings', [
            'opts' => $opts,
            'notify' => [
                'email' => setting('notify_email', ''), 'email_on' => (int) setting('notify_email_on', 1),
                'webhook' => setting('notify_webhook', ''), 'secret' => setting('notify_webhook_secret', ''),
            ],
            'blocklist' => BlocklistEntry::orderBy('type')->orderBy('value')->get(),
            'types' => BlocklistEntry::TYPES,
            'spamCount' => FormSubmission::where('status', 'spam')->count(),
            'mailer' => config('mail.default'),
            'formsWithEmail' => Form::whereNotNull('notify_email')->where('notify_email', '!=', '')->get(['id', 'name', 'notify_email']),
        ]);
    }

    public function save(Request $request)
    {
        $d = $request->validate([
            'spam_min_seconds' => 'required|integer|min:0|max:60',
            'spam_max_links' => 'required|integer|min:0|max:20',
            'spam_rate_limit' => 'required|integer|min:0|max:100',
            'spam_dup_hours' => 'required|integer|min:0|max:720',
            'notify_email' => 'nullable|string|max:300',
            'notify_webhook' => 'nullable|url|max:500',
            'notify_webhook_secret' => 'nullable|string|max:120',
        ]);
        foreach (array_filter(array_map('trim', explode(',', (string) ($d['notify_email'] ?? '')))) as $e) {
            if (! filter_var($e, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['notify_email' => "\"$e\" is not a valid email address."])->withInput();
            }
        }
        $new = $d + [
            'spam_block_cyrillic' => $request->boolean('spam_block_cyrillic') ? 1 : 0,
            'notify_email_on' => $request->boolean('notify_email_on') ? 1 : 0,
        ];
        $new['notify_email'] = implode(', ', array_filter(array_map('trim', explode(',', (string) ($new['notify_email'] ?? '')))));

        $diff = [];
        foreach ($new as $k => $v) {
            $old = (string) setting($k, SpamFilter::DEFAULTS[$k] ?? '');
            if ($old !== (string) $v) {
                $diff[$k] = ['old' => $old, 'new' => (string) $v];
            }
        }
        Cms::saveSettings(array_map(fn ($v) => (string) ($v ?? ''), $new));
        if ($diff) {
            ActivityLog::record('inbox.settings', count($diff).' setting(s)', $diff);
        }

        return back()->with('ok', 'Inbox settings saved');
    }

    public function addBlock(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:email,domain,ip,keyword', 'value' => 'required|string|max:190', 'note' => 'nullable|string|max:190']);
        $value = mb_strtolower(trim($d['value']));
        if ($d['type'] === 'domain') {
            $value = ltrim($value, '@');
        }
        if ($d['type'] === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['value' => 'That is not a valid email address.']);
        }
        if ($d['type'] === 'ip' && ! filter_var($value, FILTER_VALIDATE_IP)) {
            return back()->withErrors(['value' => 'That is not a valid IP address.']);
        }
        BlocklistEntry::firstOrCreate(['type' => $d['type'], 'value' => $value], ['note' => $d['note'] ?? null]);
        ActivityLog::record('blocklist.add', $d['type'].': '.$value);

        return back()->with('ok', 'Added to the blocklist');
    }

    public function removeBlock(BlocklistEntry $entry)
    {
        ActivityLog::record('blocklist.remove', $entry->type.': '.$entry->value);
        $entry->delete();

        return back()->with('ok', 'Removed from the blocklist');
    }

    public function emptySpam()
    {
        $n = FormSubmission::where('status', 'spam')->delete();
        ActivityLog::record('lead.delete', "$n spam message(s)");

        return back()->with('ok', "$n spam message(s) deleted");
    }

    public function testWebhook()
    {
        $err = LeadNotifier::webhook(['event' => 'test', 'message' => 'Test from '.setting('site_name', 'your site'), 'sent_at' => now()->toIso8601String()]);

        return back()->with($err ? 'err' : 'ok', $err ?: 'Webhook answered OK.');
    }

    public function testEmail(Request $request)
    {
        $to = array_filter(array_map('trim', explode(',', (string) setting('notify_email', ''))));
        if (! $to) {
            return back()->with('err', 'Save a notification email first.');
        }
        try {
            Mail::raw('This is a test from your site\'s lead notifications.', fn ($m) => $m->to($to)->subject('Test: lead notification'));
        } catch (\Throwable $e) {
            return back()->with('err', 'Email failed: '.\Illuminate\Support\Str::limit($e->getMessage(), 160));
        }

        return back()->with('ok', config('mail.default') === 'log' ? 'Test email written to the log (your mailer is set to "log", so nothing was really sent).' : 'Test email sent to '.implode(', ', $to));
    }
}
