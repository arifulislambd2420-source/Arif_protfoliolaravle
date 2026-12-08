<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadNote;
use App\Services\EventMap;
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
        $isOrder = $form->slug === 'order';
        if ($isOrder && ! $honeypot) {
            $pm = \App\Services\Payments::methods();
            $rules['payment_method'] = ['required', 'string', 'in:'.implode(',', array_keys($pm) ?: ['none'])];
            $rules['sender_number'] = [in_array($request->input('payment_method'), array_keys(\App\Services\Payments::MOBILE), true) ? 'required' : 'nullable', 'string', 'regex:/^[0-9+\s-]{10,20}$/'];
            $rules['transaction_id'] = [in_array($request->input('payment_method'), array_merge(array_keys(\App\Services\Payments::MOBILE), ['bank']), true) ? 'required' : 'nullable', 'string', 'regex:/^[A-Za-z0-9._\/-]{3,60}$/'];
        }
        if ($honeypot) {
            $data = collect($request->only(array_keys($rules)))->map(fn ($v) => is_array($v) ? array_map(fn ($x) => mb_substr((string) $x, 0, 500), $v) : mb_substr((string) $v, 0, 2000))->all();
        } else {
            $data = $request->validate($rules);
        }

        $orderPay = null;
        if ($isOrder && ! $honeypot) {
            $method = (string) $data['payment_method'];
            $orderPay = [
                'method' => $method, 'amount' => \App\Services\Payments::priceFor($data['package'] ?? null),
                'sender' => trim((string) ($data['sender_number'] ?? '')), 'ref' => trim((string) ($data['transaction_id'] ?? '')),
            ];
            if (($pm[$method]['kind'] ?? '') === 'gateway' && ! $orderPay['amount']) {
                return back()->withInput()->withErrors(['payment_method' => 'Online payment is only available for the listed packages. Please choose another method or message us on WhatsApp.']);
            }
            $data['payment_method'] = $pm[$method]['label'];
            unset($data['sender_number'], $data['transaction_id']);
            if ($orderPay['sender']) { $data['paid_from'] = $orderPay['sender']; }
            if ($orderPay['ref']) { $data['transaction_id'] = $orderPay['ref']; }
            if ($orderPay['amount']) { $data['price'] = \App\Services\Payments::money($orderPay['amount']); }
        }
        $meta = LeadParser::extract($data);
        $spam = $honeypot ? 'Honeypot field filled' : SpamFilter::check($request, $form, $data, $meta);

        // Same person again within the merge window → add to the first lead instead of making a second.
        if (! $spam && ! $isOrder && ($first = SpamFilter::duplicateOf($form, $meta))) { // every order is its own record
            $first->increment('duplicates');
            LeadNote::create(['submission_id' => $first->id, 'type' => 'system', 'body' => 'Sent the form again ('.now()->format('d M, H:i').'): '.\Illuminate\Support\Str::limit(collect($data)->flatten()->implode(' · '), 300)]);

            return back()->with(['form_ok' => $okMessage]);
        }

        $attr = (array) $request->session()->get('attr', []);
        $lead = $form->submissions()->create([
            'data' => $data, 'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'page_url' => url()->previous(),
            'status' => $spam ? 'spam' : 'new', 'spam_reason' => $spam, 'fbp' => $request->cookie('_fbp'), 'fbc' => $request->cookie('_fbc'),
            'source' => $attr['source'] ?? null, 'medium' => $attr['medium'] ?? null, 'campaign' => $attr['campaign'] ?? null, 'referrer' => $attr['referrer'] ?? null,
        ] + $meta);

        if ($orderPay && ! $spam) {
            $lead->forceFill([
                'payment_status' => 'pending', 'payment_method' => $orderPay['method'], 'payment_amount' => $orderPay['amount'],
                'payment_sender' => $orderPay['sender'] ?: null, 'payment_ref' => $orderPay['ref'] ?: null, 'pay_token' => \App\Services\Payments::newToken(),
                'order_kind' => in_array($request->input('kind'), array_keys(FormSubmission::KINDS), true) ? $request->input('kind') : 'service',
                'fulfil_status' => 'pending',
            ])->save();
            \App\Services\Accounts::claim($lead, auth('customer')->user());
        }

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
        // which event: Buy now orders use the request event of their kind; the normal Lead form uses "Lead form sent"; any other form keeps its own event name.
        // Each one can be switched off or renamed in Settings > Tracking.
        $prevPath = (string) parse_url(url()->previous(), PHP_URL_PATH);
        $evKey = $isOrder ? 'request_'.($lead->order_kind ?: 'service') : ($form->track_event === 'Lead' ? 'form_lead' : null);
        $evName = $evKey ? EventMap::name($evKey, $prevPath) : ($form->track_event ?: null);
        if ($evName) {
            Tracking::send($evName, $eventId, $request, $user, array_filter(['content_name' => $isOrder ? $lead->service : $form->name, 'content_category' => $lead->order_kind, 'value' => $isOrder && \App\Services\Payments::orderValue($lead) > 0 ? \App\Services\Payments::orderValue($lead) : null, 'currency' => $isOrder ? 'BDT' : null]), url()->previous());
        }

        LeadNotifier::newLead($lead, $form);

        $flash = ['form_ok' => $okMessage, 'track' => ['event' => $evName, 'id' => $eventId]];
        if ($orderPay && $lead->pay_token) {
            $gateway = ($pm[$orderPay['method']]['kind'] ?? '') === 'gateway';

            return redirect($gateway ? '/pay/'.$lead->pay_token : '/pay/'.$lead->pay_token.'/status')->with($flash);
        }

        return ($form->redirect_url ? redirect($form->redirect_url) : back())->with($flash);
    }
}
