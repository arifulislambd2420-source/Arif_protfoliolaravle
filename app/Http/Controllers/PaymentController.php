<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Models\LeadNote;
use App\Services\Payments;
use Illuminate\Http\Request;

/** The customer's payment pages: start online payment, come back from the gateway, see the order status. */
class PaymentController extends Controller
{
    protected function order(string $token): FormSubmission
    {
        abort_unless(preg_match('/^[a-z0-9]{40}$/', $token), 404);

        return FormSubmission::where('pay_token', $token)->firstOrFail();
    }

    public function start(string $token)
    {
        $lead = $this->order($token);
        if ($lead->payment_status === 'paid' || ! in_array($lead->payment_method, ['sslcommerz', 'aamarpay'], true) || ! Payments::gatewayReady($lead->payment_method)) {
            return redirect("/pay/{$token}/status");
        }
        $r = Payments::start($lead);
        if ($r['url']) {
            return redirect()->away($r['url']);
        }
        LeadNote::create(['submission_id' => $lead->id, 'type' => 'system', 'body' => 'Online payment could not start: '.$r['error']]);

        return redirect("/pay/{$token}/status")->with('pay_err', 'The online payment page could not be opened right now. Your order is saved; we will contact you to complete the payment.');
    }

    /** The gateway sends the customer back here (GET or POST). Only the gateway's own answer counts. */
    public function back(Request $request, string $token, string $result)
    {
        $lead = $this->order($token);
        if ($result === 'success') {
            if (! Payments::verify($lead, $request) && $lead->payment_status !== 'paid') {
                return redirect("/pay/{$token}/status")->with('pay_err', 'We could not confirm the payment yet. If money was deducted, do not worry: message us on WhatsApp with your transaction ID.');
            }
        } elseif ($lead->payment_status !== 'paid') {
            Payments::markUnpaid($lead, $result === 'cancel' ? 'cancelled' : 'failed');
        }

        return redirect("/pay/{$token}/status");
    }

    /** Server-to-server notice from SSLCommerz (covers customers who close the browser before returning). */
    public function ipn(Request $request)
    {
        $lead = FormSubmission::where('gateway_tran', (string) $request->input('tran_id'))->first();
        if ($lead && $lead->payment_status !== 'paid' && $lead->payment_method === 'sslcommerz' && $request->input('status') === 'VALID') {
            Payments::verify($lead, $request);
        }

        return response('ok');
    }

    public function status(string $token)
    {
        $lead = $this->order($token);
        $methods = Payments::methods();

        return view('pay.status', ['lead' => $lead, 'method' => $methods[$lead->payment_method] ?? null, 'amount' => $lead->payment_amount]);
    }
}