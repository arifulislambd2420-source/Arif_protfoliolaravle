<?php

namespace App\Services;

/**
 * Every tracking event the site can send, what triggers it, and the name Meta receives.
 * The admin can switch each one off, rename it, and (for browser events) limit it to some pages
 * in Settings > Tracking > "What is sent, and when". Only the changes are stored (setting track_events).
 */
class EventMap
{
    /** where: browser = fires on the page (Pixel + Conversions API); server = fires from the server when something happens in the admin. */
    public const EVENTS = [
        // ---- visitors on the website
        'view_course' => ['group' => 'Visitors', 'label' => 'Course page opened', 'when' => 'Someone opens a course page (with the course name and price).', 'name' => 'ViewContent', 'on' => true, 'where' => 'browser'],
        'view_post' => ['group' => 'Visitors', 'label' => 'Blog post opened', 'when' => 'Someone opens a blog post.', 'name' => 'ViewContent', 'on' => false, 'where' => 'browser'],
        'video_play' => ['group' => 'Visitors', 'label' => 'Video watched', 'when' => 'Someone presses play on a video (Videos page, course page, client review videos).', 'name' => 'VideoPlay', 'on' => true, 'where' => 'browser'],
        'contact_click' => ['group' => 'Visitors', 'label' => 'WhatsApp / phone / email click', 'when' => 'Someone taps a WhatsApp, call or email link.', 'name' => 'Contact', 'on' => true, 'where' => 'browser'],
        'chat_start' => ['group' => 'Visitors', 'label' => 'Chat started', 'when' => 'A visitor sends the first message in the chat bubble.', 'name' => 'Contact', 'on' => true, 'where' => 'browser'],
        'register' => ['group' => 'Visitors', 'label' => 'Account created', 'when' => 'Someone creates a customer account (name, phone, email).', 'name' => 'CompleteRegistration', 'on' => true, 'where' => 'both'],
        // ---- forms
        'chat_lead' => ['group' => 'Forms and requests', 'label' => 'Chat lead', 'when' => 'A chat visitor leaves a phone number or email.', 'name' => 'Lead', 'on' => true, 'where' => 'both'],
        'form_lead' => ['group' => 'Forms and requests', 'label' => 'Lead form sent', 'when' => 'Someone sends the contact form or any form whose track event is Lead.', 'name' => 'Lead', 'on' => true, 'where' => 'both'],
        'request_service' => ['group' => 'Forms and requests', 'label' => 'Service requested', 'when' => 'Someone places a Buy now order for a service.', 'name' => 'InitiateCheckout', 'on' => true, 'where' => 'both'],
        'request_course' => ['group' => 'Forms and requests', 'label' => 'Course enrollment requested', 'when' => 'Someone presses Enroll now and sends the order form.', 'name' => 'InitiateCheckout', 'on' => true, 'where' => 'both'],
        'request_product' => ['group' => 'Forms and requests', 'label' => 'Digital product ordered', 'when' => 'Someone orders a digital product.', 'name' => 'InitiateCheckout', 'on' => true, 'where' => 'both'],
        // ---- money: you press a button in the admin
        'purchase' => ['group' => 'Sales (from the admin)', 'label' => 'Purchase', 'when' => 'You mark a service request, enrollment or product order Completed (once per order, with the amount).', 'name' => 'Purchase', 'on' => true, 'where' => 'server'],
        'confirmed' => ['group' => 'Sales (from the admin)', 'label' => 'Payment confirmed', 'when' => 'You press Confirm payment on an order.', 'name' => 'Confirmed', 'on' => true, 'where' => 'server'],
        'cancelled' => ['group' => 'Sales (from the admin)', 'label' => 'Request cancelled', 'when' => 'You mark a request Cancelled.', 'name' => 'Cancelled', 'on' => true, 'where' => 'server'],
        // ---- the lead funnel in Meta (Intake, Qualified, Converted, Lost, Not qualified)
        'stage_intake' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Intake', 'when' => 'A new lead arrives (any form, chat or automation).', 'name' => 'Intake', 'on' => true, 'where' => 'server'],
        'stage_contacted' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Contacted', 'when' => 'You move a lead to Contacted. Not part of Meta\'s funnel, so it is off by default.', 'name' => 'Contacted', 'on' => false, 'where' => 'server'],
        'stage_qualified' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Qualified', 'when' => 'You move a lead to Qualified.', 'name' => 'Qualified', 'on' => true, 'where' => 'server'],
        'stage_unqualified' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Not qualified', 'when' => 'You move a lead to Not qualified.', 'name' => 'Not qualified', 'on' => true, 'where' => 'server'],
        'stage_converted' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Converted', 'when' => 'You move a lead to Converted (also when a request is Completed or a payment is confirmed).', 'name' => 'Converted', 'on' => true, 'where' => 'server'],
        'stage_lost' => ['group' => 'Meta lead funnel (from the admin)', 'label' => 'Lost', 'when' => 'You move a lead to Closed (lost).', 'name' => 'Lost', 'on' => true, 'where' => 'server'],
    ];

    /** Meta funnel stage for each lead status. */
    public const STAGE_OF = ['new' => 'stage_intake', 'contacted' => 'stage_contacted', 'qualified' => 'stage_qualified', 'unqualified' => 'stage_unqualified', 'converted' => 'stage_converted', 'closed' => 'stage_lost'];

    protected static ?array $saved = null;

    protected static function saved(): array
    {
        if (self::$saved === null) {
            $j = json_decode((string) setting('track_events', ''), true);
            self::$saved = is_array($j) ? $j : [];
        }

        return self::$saved;
    }

    public static function forget(): void
    {
        self::$saved = null;
    }

    /** The event with your changes applied. */
    public static function get(string $key): ?array
    {
        $d = self::EVENTS[$key] ?? null;
        if (! $d) {
            return null;
        }
        $s = self::saved()[$key] ?? [];
        $name = trim((string) ($s['name'] ?? ''));

        return [
            'key' => $key, 'on' => isset($s['on']) ? (bool) $s['on'] : $d['on'],
            'name' => $name !== '' ? $name : $d['name'], 'pages' => trim((string) ($s['pages'] ?? '')), 'where' => $d['where'],
        ];
    }

    /** Pages (path starts) an event may run on. Empty = everywhere. */
    public static function pages(string $csv): array
    {
        return array_values(array_filter(array_map(fn ($p) => '/'.ltrim(trim($p), '/'), explode(',', $csv)), fn ($p) => $p !== '/'));
    }

    /** The name to send, or null when the event is switched off (or not allowed on this page). */
    public static function name(string $key, ?string $path = null): ?string
    {
        $e = self::get($key);
        if (! $e || ! $e['on']) {
            return null;
        }
        if ($path !== null && $e['pages'] !== '') {
            $ok = false;
            foreach (self::pages($e['pages']) as $p) {
                if (str_starts_with($path ?: '/', $p)) {
                    $ok = true;
                }
            }
            if (! $ok) {
                return null;
            }
        }

        return $e['name'];
    }

    /** For the browser: only the events that fire on the page and are switched on. */
    public static function browser(): array
    {
        $out = [];
        foreach (self::EVENTS as $k => $d) {
            $e = self::get($k);
            if ($e['on'] && in_array($d['where'], ['browser'], true)) {
                $out[$k] = ['name' => $e['name'], 'pages' => self::pages($e['pages'])];
            }
        }

        return $out;
    }

    /** All rows for the admin table. */
    public static function rows(): array
    {
        $rows = [];
        foreach (self::EVENTS as $k => $d) {
            $rows[$k] = self::get($k) + $d + ['default' => $d['name']];
        }

        return $rows;
    }
}
