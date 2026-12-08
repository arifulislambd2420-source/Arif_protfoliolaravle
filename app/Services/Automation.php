<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * n8n (or any webhook tool) connection.
 *  - Out: the site POSTs events (new lead, new order, status change, chatbot) to your n8n webhook.
 *  - In : n8n calls back through /api/n8n/... with the API key (see AutomationApiController).
 */
class Automation
{
    public const EVENTS = [
        'lead.created' => 'A new lead — contact form, chatbot or any form',
        'order.created' => 'A new order (Buy now form)',
        'order.paid' => 'An order was paid (online, or you confirmed it)',
        'order.status' => 'A service request changed (Pending / In progress / Completed / Cancelled)',
        'order.purchase' => 'A request was completed and the Purchase event was sent',
        'lead.status' => 'A lead\'s status changed',
        'chat.reply' => 'You replied to a visitor from the Chat log',
        'chat.message' => 'Every chatbot message (can be a lot)',
    ];

    public const DEFAULT_EVENTS = 'lead.created,order.created,order.paid,lead.status';

    public const DEFAULT_REPLY = "Hi {name}! Thanks for contacting {site}. I got your message about {service} and will reply here shortly. If it is urgent, just send me a message on WhatsApp. — Ariful";

    public static function url(): string
    {
        return trim((string) setting('n8n_url', ''));
    }

    public static function enabled(string $event): bool
    {
        return self::url() !== '' && in_array($event, array_filter(explode(',', (string) setting('n8n_events', self::DEFAULT_EVENTS))), true);
    }

    /** The auto-reply text with {name} {service} {phone} {email} {site} filled in. n8n can send it as it is. */
    public static function replyText(array $vars): string
    {
        if (! (int) setting('auto_reply_on', 1)) {
            return '';
        }
        $tpl = (string) (setting('auto_reply_text') ?: self::DEFAULT_REPLY);
        $vars += ['name' => 'there', 'service' => 'your project', 'phone' => '', 'email' => '', 'site' => setting('site_name', 'my website')];
        foreach (['name' => 'there', 'service' => 'your project'] as $k => $fallback) {
            $vars[$k] = $vars[$k] ?: $fallback;
        }

        return trim(preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), $tpl));
    }

    /** What n8n can call back (every URL needs the API key). */
    public static function callbacks(?int $leadId = null): array
    {
        return array_filter([
            'note' => $leadId ? url("/api/n8n/leads/$leadId/notes") : null,
            'update' => $leadId ? url("/api/n8n/leads/$leadId") : null,
            'create_lead' => url('/api/n8n/leads'),
            'auth' => 'Send the API key as header  Authorization: Bearer <key>  (or X-Api-Key)',
        ]);
    }

    /** Send an event after the visitor already got the page. */
    public static function emit(string $event, array $payload): void
    {
        if (! self::enabled($event)) {
            return;
        }
        app()->terminating(fn () => self::post(self::url(), (string) setting('n8n_secret', ''), ['event' => $event] + $payload));
    }

    /** @return string|null error message, null on success */
    public static function post(string $url, string $secret, array $payload): ?string
    {
        if (! preg_match('~^https?://~i', $url)) {
            return 'The n8n webhook address must start with http:// or https://';
        }
        try {
            $req = Http::timeout(8)->acceptJson()->withHeaders(['User-Agent' => 'ArifulSite-Automation/1.0']);
            if ($secret !== '') {
                $req = $req->withHeaders(['X-Webhook-Secret' => $secret]);
            }
            $res = $req->post($url, $payload + ['site' => url('/'), 'sent_at' => now()->toIso8601String()]);

            return $res->successful() ? null : 'n8n answered HTTP '.$res->status().' — check that the workflow is active (production URL).';
        } catch (\Throwable $e) {
            report($e);

            return 'Could not reach n8n: '.Str::limit($e->getMessage(), 140);
        }
    }

    public static function token(): string
    {
        return (string) setting('n8n_api_token', '');
    }

    public static function newToken(): string
    {
        return 'ak_'.Str::random(40);
    }
}
