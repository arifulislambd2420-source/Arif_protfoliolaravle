<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadNote;
use App\Services\LeadNotifier;
use App\Services\LeadParser;
use App\Services\SpamFilter;
use App\Services\Tracking;
use Illuminate\Http\Request;

class FormController extends Controller
{
    public function submit(Request $request, Form $form)
    {
        abort_unless($form->is_published, 404);
        $okMessage = $form->success_message ?: 'Thank you! We will contact you soon.';

        // Bots get the same "thank you", but their message goes to the spam folder.
        $honeypot = $request->filled('website_hp');
        $rules = [];
        foreach ($form->fields ?? [] as $f) {
            $r = [! empty($f['required']) ? 'required' : 'nullable'];
            $r[] = match ($f['type'] ?? 'text') {
                'email' => 'email', 'number' => 'numeric', 'checkbox' => 'array', default => 'string',
            };
            if (($f['type'] ?? '') !== 'checkbox') {
                $r[] = 'max:5000';
            }
            $rules[$f['name']] = $r;
        }
        if ($honeypot) {
            $data = collect($request->only(array_keys($rules)))->map(fn ($v) => is_array($v) ? array_map(fn ($x) => mb_substr((string) $x, 0, 500), $v) : mb_substr((string) $v, 0, 2000))->all();
        } else {
            $data = $request->validate($rules);
        }

        $meta = LeadParser::extract($data);
        $spam = $honeypot ? 'Honeypot field filled' : SpamFilter::check($request, $form, $data, $meta);

        // Same person again within the merge window → add to the first lead instead of making a second.
        if (! $spam && ($first = SpamFilter::duplicateOf($form, $meta))) {
            $first->increment('duplicates');
            LeadNote::create(['submission_id' => $first->id, 'type' => 'system', 'body' => 'Sent the form again ('.now()->format('d M, H:i').'): '.\Illuminate\Support\Str::limit(collect($data)->flatten()->implode(' · '), 300)]);

            return back()->with(['form_ok' => $okMessage]);
        }

        $attr = (array) $request->session()->get('attr', []);
        $lead = $form->submissions()->create([
            'data' => $data, 'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'page_url' => url()->previous(),
            'status' => $spam ? 'spam' : 'new', 'spam_reason' => $spam,
            'source' => $attr['source'] ?? null, 'medium' => $attr['medium'] ?? null, 'campaign' => $attr['campaign'] ?? null, 'referrer' => $attr['referrer'] ?? null,
        ] + $meta);

        if (random_int(1, 40) === 1) {
            FormSubmission::where('status', 'spam')->where('created_at', '<', now()->subDays(30))->delete(); // spam folder cleans itself
        }
        if ($spam) {
            return back()->with(['form_ok' => $okMessage]); // no tracking event, no notifications
        }

        $eventId = $request->input('_event_id') ?: Tracking::id();
        $user = array_filter(['email' => $lead->email, 'phone' => $lead->phone, 'name' => $lead->name]);
        foreach ($data as $k => $v) {
            if (is_string($v) && $v !== '') {
                if (empty($user['email']) && str_contains($k, 'mail')) $user['email'] = $v;
                if (empty($user['phone']) && (str_contains($k, 'phone') || str_contains($k, 'mobile'))) $user['phone'] = $v;
            }
        }
        if ($form->track_event) {
            Tracking::send($form->track_event, $eventId, $request, $user, ['content_name' => $form->name], url()->previous());
        }

        LeadNotifier::newLead($lead, $form);

        $flash = ['form_ok' => $okMessage, 'track' => ['event' => $form->track_event, 'id' => $eventId]];

        return ($form->redirect_url ? redirect($form->redirect_url) : back())->with($flash);
    }
}
