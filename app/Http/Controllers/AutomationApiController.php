<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadNote;
use App\Services\Automation;
use App\Services\LeadNotifier;
use App\Services\LeadParser;
use Illuminate\Http\Request;

/**
 * Calls n8n makes back into the site. Every request needs the API key from Settings → Automation:
 *   Authorization: Bearer <key>   (or the header  X-Api-Key: <key>)
 */
class AutomationApiController extends Controller
{
    protected function guard(Request $request): void
    {
        $token = Automation::token();
        $given = (string) ($request->bearerToken() ?: $request->header('X-Api-Key', ''));
        abort_unless($token !== '' && $given !== '' && hash_equals($token, $given), 401, 'Wrong or missing API key.');
    }

    protected function leadJson(FormSubmission $l): array
    {
        return [
            'id' => $l->id, 'status' => $l->status, 'name' => $l->name, 'email' => $l->email, 'phone' => $l->phone,
            'whatsapp' => LeadParser::waNumber($l->phone), 'service' => $l->service, 'source' => $l->source,
            'data' => $l->data, 'follow_up_at' => optional($l->follow_up_at)->toIso8601String(),
            'contacted_at' => optional($l->contacted_at)->toIso8601String(), 'created_at' => optional($l->created_at)->toIso8601String(),
            'admin_url' => url('/admin/leads/'.$l->id),
        ];
    }

    public function ping(Request $request)
    {
        $this->guard($request);

        return response()->json(['ok' => true, 'site' => url('/'), 'time' => now()->toIso8601String()]);
    }

    /** n8n made a lead itself (e.g. a WhatsApp / Messenger / email message came in). */
    public function create(Request $request)
    {
        $this->guard($request);
        $d = $request->validate([
            'name' => 'nullable|string|max:190', 'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:190',
            'message' => 'nullable|string|max:5000', 'service' => 'nullable|string|max:190',
            'channel' => 'nullable|string|max:40', 'notify' => 'nullable|boolean',
        ]);
        abort_if(empty($d['phone']) && empty($d['email']) && empty($d['message']), 422, 'Send at least a phone, an email or a message.');

        $form = Form::where('slug', 'contact')->first() ?: Form::orderBy('id')->first();
        abort_unless($form, 422, 'Create a form first (Admin → Forms).');
        $data = array_filter([
            'name' => $d['name'] ?? null, 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null,
            'service' => $d['service'] ?? null, 'message' => $d['message'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        $channel = $d['channel'] ?? 'automation';

        // the same person again → add to the first lead instead of making a second one
        $meta = LeadParser::extract($data);
        if (($first = \App\Services\SpamFilter::duplicateOf($form, $meta))) {
            $first->increment('duplicates');
            LeadNote::create(['submission_id' => $first->id, 'type' => 'system', 'body' => "New message via $channel: ".\Illuminate\Support\Str::limit((string) ($d['message'] ?? ''), 500)]);

            return response()->json(['ok' => true, 'duplicate' => true] + $this->leadJson($first->fresh()));
        }

        $lead = $form->submissions()->create([
            'data' => $data, 'ip' => null, 'user_agent' => 'n8n', 'page_url' => null, 'status' => 'new',
            'source' => $channel, 'medium' => 'automation', 'campaign' => null, 'referrer' => null,
        ] + $meta);
        LeadNote::create(['submission_id' => $lead->id, 'type' => 'system', 'body' => "Created by automation (n8n) from $channel."]);
        if ($request->boolean('notify', true)) {
            LeadNotifier::emailOnly($lead, $form);
        }
        ActivityLog::record('lead.api', $lead->displayName(), ['channel' => $channel]);

        return response()->json(['ok' => true] + $this->leadJson($lead), 201);
    }

    public function show(Request $request, FormSubmission $lead)
    {
        $this->guard($request);

        return response()->json($this->leadJson($lead));
    }

    /** Log "auto reply sent", "client answered", … on the lead's timeline. */
    public function note(Request $request, FormSubmission $lead)
    {
        $this->guard($request);
        $d = $request->validate(['body' => 'required|string|max:5000', 'type' => 'nullable|in:note,system']);
        $n = LeadNote::create(['submission_id' => $lead->id, 'type' => $d['type'] ?? 'note', 'body' => $d['body']]);
        if (! $lead->seen_at) {
            $lead->forceFill(['seen_at' => now()])->save();
        }

        return response()->json(['ok' => true, 'note_id' => $n->id], 201);
    }

    /** Change status / follow-up date. Setting "contacted" stamps the first-contact time (so response time is measured). */
    public function update(Request $request, FormSubmission $lead)
    {
        $this->guard($request);
        $d = $request->validate(['status' => 'nullable|in:new,contacted,qualified,unqualified,converted,closed', 'follow_up_at' => 'nullable|date', 'note' => 'nullable|string|max:5000']);
        if (! empty($d['status']) && $d['status'] !== $lead->status) {
            $from = $lead->status;
            $lead->status = $d['status'];
            if ($d['status'] === 'contacted' && ! $lead->contacted_at) {
                $lead->contacted_at = now();
            }
            LeadNote::create(['submission_id' => $lead->id, 'type' => 'status', 'body' => "$from → {$d['status']} (automation)"]);
            $statusChanged = [$from, $d['status']];
        }
        if (array_key_exists('follow_up_at', $d)) {
            $lead->follow_up_at = $d['follow_up_at'] ?: null;
        }
        $lead->save();
        if (! empty($statusChanged)) {
            \App\Services\Funnel::status($lead, $statusChanged[0], $statusChanged[1]);
        }
        if (! empty($d['note'])) {
            LeadNote::create(['submission_id' => $lead->id, 'type' => 'note', 'body' => $d['note']]);
        }

        return response()->json(['ok' => true] + $this->leadJson($lead->fresh()));
    }
}
