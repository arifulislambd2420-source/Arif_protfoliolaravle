<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Server-side tracking: Meta Conversions API + GA4 Measurement Protocol.
 * Browser pixels send the same event_id, so Meta de-duplicates.
 * Calls run after the response is sent (app()->terminating), so pages stay fast.
 */
class Tracking
{
    public static function id(): string
    {
        return (string) Str::uuid();
    }

    public static function send(string $event, string $eventId, Request $r, array $user = [], array $custom = [], ?string $url = null): void
    {
        $data = [
            'ip' => $r->ip(), 'ua' => (string) $r->userAgent(), 'url' => $url ?: $r->fullUrl(),
            'fbp' => $r->cookie('_fbp'), 'fbc' => $r->cookie('_fbc') ?: ($r->query('fbclid') ? 'fb.1.'.round(microtime(true) * 1000).'.'.$r->query('fbclid') : null),
            'ga' => $r->cookie('_ga'),
        ];
        app()->terminating(function () use ($event, $eventId, $data, $user, $custom) {
            try {
                static::meta($event, $eventId, $data, $user, $custom);
                static::ga4($event, $data, $custom);
            } catch (\Throwable $e) {
                Log::warning('tracking: '.$e->getMessage());
            }
        });
    }

    /**
     * A lead-funnel event for Meta (Intake, Qualified, Converted, Lost, Not qualified ...), sent from the server when you change a lead in the admin.
     * Sent as a CRM event (action_source system_generated) and matched to the person by the hashed email / phone and the Facebook cookies saved with the lead.
     */
    public static function stage(string $name, \App\Models\FormSubmission $lead, array $custom = []): void
    {
        $data = ['ip' => $lead->ip, 'ua' => (string) $lead->user_agent, 'url' => url('/'), 'fbp' => $lead->fbp, 'fbc' => $lead->fbc, 'ga' => null];
        $user = array_filter(['email' => $lead->email, 'phone' => $lead->phone, 'name' => $lead->name]);
        $id = 'stage-'.Str::slug($name).'-'.$lead->id; // the same lead + stage always has the same id, so Meta never counts it twice
        app()->terminating(function () use ($name, $id, $data, $user, $custom) {
            try {
                static::meta($name, $id, $data, $user, $custom, true);
                static::ga4($name, $data, $custom);
            } catch (\Throwable $e) {
                Log::warning('tracking: '.$e->getMessage());
            }
        });
    }

    protected static function hash(?string $v): ?array
    {
        return $v ? [hash('sha256', strtolower(trim($v)))] : null;
    }

    protected static function meta(string $event, string $eventId, array $d, array $user, array $custom, bool $crm = false): void
    {
        $pixel = setting('meta_pixel_id');
        $token = setting('meta_capi_token');
        if (! $pixel || ! $token) {
            return;
        }
        $phone = isset($user['phone']) ? preg_replace('/\D/', '', $user['phone']) : null;
        if ($phone && str_starts_with($phone, '01')) {
            $phone = '88'.$phone; // Bangladesh local → international
        }
        $payload = ['data' => [array_filter([
            'event_name' => $event,
            'event_time' => time(),
            'event_id' => $eventId,
            'action_source' => $crm ? 'system_generated' : 'website',
            'event_source_url' => $crm ? null : $d['url'],
            'user_data' => array_filter([
                'client_ip_address' => $d['ip'], 'client_user_agent' => $d['ua'], 'fbp' => $d['fbp'], 'fbc' => $d['fbc'],
                'em' => static::hash($user['email'] ?? null), 'ph' => static::hash($phone), 'fn' => static::hash($user['name'] ?? null),
            ]),
            'custom_data' => ($crm ? $custom + ['event_source' => 'crm', 'lead_event_source' => (string) setting('site_name', 'Website CMS')] : $custom) ?: null,
        ])]];
        if ($test = setting('meta_test_code')) {
            $payload['test_event_code'] = $test;
        }
        Http::timeout(5)->post("https://graph.facebook.com/v21.0/{$pixel}/events?access_token={$token}", $payload);
    }

    protected static function ga4(string $event, array $d, array $custom): void
    {
        $mid = setting('ga4_id');
        $secret = setting('ga4_api_secret');
        if (! $mid || ! $secret || $event === 'PageView') {
            return; // GA4 page views come from gtag in the browser
        }
        $cid = $d['ga'] ? implode('.', array_slice(explode('.', $d['ga']), -2)) : random_int(1, 2147483647).'.'.time();
        $name = Str::snake(['Lead' => 'generate_lead', 'Contact' => 'contact', 'Purchase' => 'purchase'][$event] ?? $event);
        Http::timeout(5)->post("https://www.google-analytics.com/mp/collect?measurement_id={$mid}&api_secret={$secret}", [
            'client_id' => $cid,
            'events' => [['name' => $name, 'params' => $custom + ['page_location' => $d['url']]]],
        ]);
    }
}
