<?php

namespace App\Services;

use App\Models\FormSubmission;

/** Sends the lead-funnel / order events to Meta (and GA4) when a lead changes in the admin. Each event goes once per lead. */
class Funnel
{
    /** Send one funnel event for this lead (respecting the on/off switch and the name set in Settings > Tracking). */
    public static function fire(FormSubmission $lead, string $key, array $custom = []): bool
    {
        $name = EventMap::name($key);
        if (! $name || $lead->status === 'spam') {
            return false;
        }
        $sent = (array) json_decode((string) $lead->events_sent, true);
        if (isset($sent[$key])) {
            return false;
        }
        $sent[$key] = now()->toDateTimeString();
        $lead->forceFill(['events_sent' => json_encode($sent)])->saveQuietly();

        $value = Payments::orderValue($lead);
        $custom += array_filter(['content_name' => (string) $lead->service ?: null, 'content_category' => $lead->order_kind, 'value' => $value > 0 ? $value : null, 'currency' => $value > 0 ? 'BDT' : null]);
        Tracking::stage($name, $lead, $custom);

        return true;
    }

    /** A new lead just arrived. */
    public static function intake(FormSubmission $lead): void
    {
        self::fire($lead, 'stage_intake');
    }

    /** The lead moved from one status to another in the admin. */
    public static function status(FormSubmission $lead, string $from, string $to): void
    {
        if ($key = EventMap::STAGE_OF[$to] ?? null) {
            self::fire($lead, $key);
        }
    }
}
