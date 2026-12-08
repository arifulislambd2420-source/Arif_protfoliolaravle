<?php

namespace App\Services;

use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Sends "new lead" email + webhook. Runs after the response, so visitors never wait for it. */
class LeadNotifier
{
    public static function newLead(FormSubmission $lead, Form $form): void
    {
        Funnel::intake($lead); // Meta lead-funnel event: Intake
        app()->terminating(function () use ($lead, $form) {
            $to = array_values(array_unique(array_filter(array_map('trim', explode(',', $form->notify_email.','.setting('notify_email', ''))))));
            if ($to && (int) setting('notify_email_on', 1)) {
                try {
                    Mail::raw(self::emailBody($lead, $form), fn ($m) => $m->to($to)->subject('New lead: '.($lead->name ?: $form->name)));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
            $payload = self::payload($lead, $form);
            self::webhook($payload);
            self::n8n($lead, $payload, $form);
        });
    }



    /** Email only (used for leads made by automation — they must not bounce back to n8n). */
    public static function emailOnly(FormSubmission $lead, Form $form): void
    {
        Funnel::intake($lead);
        app()->terminating(function () use ($lead, $form) {
            $to = array_values(array_unique(array_filter(array_map('trim', explode(',', $form->notify_email.','.setting('notify_email', ''))))));
            if ($to && (int) setting('notify_email_on', 1)) {
                try {
                    Mail::raw(self::emailBody($lead, $form), fn ($m) => $m->to($to)->subject('New lead: '.($lead->name ?: $form->name)));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }
    /** Same lead → your n8n webhook (a separate address from the plain webhook above), with a ready auto-reply text. */
    protected static function n8n(FormSubmission $lead, array $payload, Form $form): void
    {
        $event = $form->slug === 'order' ? 'order.created' : 'lead.created';
        $url = Automation::url();
        if (! Automation::enabled($event) || $url === trim((string) setting('notify_webhook'))) {
            return; // not wanted, or already delivered through the plain webhook
        }
        Automation::post($url, (string) setting('n8n_secret', ''), self::forN8n($lead, $payload, $event));
    }

    /** The lead payload plus what n8n needs to answer the client. */
    public static function forN8n(FormSubmission $lead, array $payload, string $event = 'lead.created'): array
    {
        $reply = Automation::replyText(['name' => $lead->name, 'service' => $lead->service, 'phone' => $lead->phone, 'email' => $lead->email]);

        return ['event' => $event, 'auto_reply' => $reply, 'callbacks' => Automation::callbacks($lead->id)] + $payload;
    }
    public static function payload(FormSubmission $lead, Form $form): array
    {
        return [
            'event' => 'lead.created',
            'lead' => [
                'id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
                'whatsapp' => LeadParser::waNumber($lead->phone), 'service' => $lead->service,
                'form' => $form->name, 'data' => $lead->data, 'source' => $lead->source, 'medium' => $lead->medium,
                'campaign' => $lead->campaign, 'page_url' => $lead->page_url,
                'created_at' => optional($lead->created_at)->toIso8601String(),
                'admin_url' => url('/admin/leads/'.$lead->id),
            ],
        ];
    }

    /** @return string|null error message, null on success (or when no webhook is set) */
    public static function webhook(array $payload): ?string
    {
        $url = trim((string) setting('notify_webhook'));
        if ($url === '' || ! preg_match('~^https?://~i', $url)) {
            return $url === '' ? 'No webhook URL is set.' : 'Webhook URL must start with http:// or https://';
        }
        try {
            $req = Http::timeout(6)->acceptJson();
            if ($secret = setting('notify_webhook_secret')) {
                $req = $req->withHeaders(['X-Webhook-Secret' => $secret]);
            }
            $res = $req->post($url, $payload);

            return $res->successful() ? null : 'The webhook answered HTTP '.$res->status();
        } catch (\Throwable $e) {
            report($e);

            return 'Could not reach the webhook: '.\Illuminate\Support\Str::limit($e->getMessage(), 120);
        }
    }

    public static function emailBody(FormSubmission $lead, Form $form): string
    {
        $lines = collect($lead->data)->map(fn ($v, $k) => ucfirst(str_replace('_', ' ', $k)).': '.(is_array($v) ? implode(', ', $v) : $v));

        return "New lead from \"{$form->name}\"\n\n".$lines->implode("\n")
            ."\n\nSource: ".($lead->source ?: 'direct')
            .($lead->page_url ? "\nPage: {$lead->page_url}" : '')
            ."\n\nOpen in admin: ".url('/admin/leads/'.$lead->id);
    }
}
