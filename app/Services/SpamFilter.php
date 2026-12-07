<?php

namespace App\Services;

use App\Models\BlocklistEntry;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class SpamFilter
{
    /** Defaults for every spam setting (the admin can change them in Inbox settings). */
    public const DEFAULTS = [
        'spam_min_seconds' => 3,       // faster than this = a bot
        'spam_max_links' => 2,         // more links than this in one message = spam
        'spam_block_cyrillic' => 1,    // Russian/Cyrillic text
        'spam_rate_limit' => 5,        // submissions per IP per 10 minutes
        'spam_dup_hours' => 24,        // same email/phone within this window = merged
    ];

    public static function opt(string $key)
    {
        return setting($key, self::DEFAULTS[$key] ?? null);
    }

    /** A signed timestamp for the form's hidden field. */
    public static function stamp(): string
    {
        return Crypt::encryptString((string) time());
    }

    /** Returns the reason a submission looks like spam, or null if it looks fine. */
    public static function check(Request $request, Form $form, array $data, array $meta): ?string
    {
        // 1. too fast
        if ($ts = $request->input('_ts')) {
            try {
                $age = time() - (int) Crypt::decryptString($ts);
                if ($age < (int) self::opt('spam_min_seconds')) {
                    return "Submitted too fast ({$age}s)";
                }
            } catch (\Throwable $e) {
                return 'Tampered form token';
            }
        }

        // 2. blocklist
        $block = BlocklistEntry::all();
        $text = mb_strtolower(collect($data)->flatten()->implode(' '));
        foreach ($block as $b) {
            $v = mb_strtolower($b->value);
            $hit = match ($b->type) {
                'ip' => $request->ip() === $b->value,
                'email' => ($meta['email'] ?? null) === $v,
                'domain' => ($meta['email'] ?? null) && str_ends_with($meta['email'], '@'.ltrim($v, '@')),
                'keyword' => $v !== '' && str_contains($text, $v),
                default => false,
            };
            if ($hit) {
                $b->increment('hits');

                return 'Blocklist: '.$b->type.' "'.$b->value.'"';
            }
        }

        // 3. too many links
        $links = preg_match_all('~(?:https?://|www\.)\S+~i', $text);
        if ($links > (int) self::opt('spam_max_links')) {
            return "$links links in the message";
        }

        // 4. Cyrillic
        if ((int) self::opt('spam_block_cyrillic') && preg_match('/\p{Cyrillic}/u', $text)) {
            return 'Cyrillic text';
        }

        // 5. same IP posting too often
        $limit = (int) self::opt('spam_rate_limit');
        if ($limit > 0 && FormSubmission::where('ip', $request->ip())->where('created_at', '>=', now()->subMinutes(10))->count() >= $limit) {
            return "More than $limit submissions from this IP in 10 minutes";
        }

        return null;
    }

    /** An earlier lead from the same person (same email or phone) inside the merge window. */
    public static function duplicateOf(Form $form, array $meta): ?FormSubmission
    {
        $hours = (int) self::opt('spam_dup_hours');
        if ($hours <= 0 || (! $meta['email'] && ! $meta['phone'])) {
            return null;
        }

        return FormSubmission::where('form_id', $form->id)->where('status', '!=', 'spam')
            ->where('created_at', '>=', now()->subHours($hours))
            ->where(function ($q) use ($meta) {
                if ($meta['email']) {
                    $q->orWhere('email', $meta['email']);
                }
                if ($meta['phone']) {
                    $q->orWhere('phone', $meta['phone']);
                }
            })->latest('id')->first();
    }
}
