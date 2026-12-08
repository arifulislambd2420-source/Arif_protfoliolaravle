<?php

namespace App\Services;

use App\Models\FormSubmission;
use App\Models\LeadNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Orders and payments.
 *  Manual  : bKash / Nagad / Rocket (customer sends money, types sender number + transaction ID, you confirm), bank transfer, WhatsApp.
 *  Online  : SSLCommerz and aamarPay (customer is sent to the gateway; the payment is checked with the gateway before it counts as Paid).
 */
class Payments
{
    public const MOBILE = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];

    public const DEFAULT_PRICES = "Facebook Ads | 5000\nGoogle Ads | 6000\nWhatsApp Marketing | 3000\nWordPress Website | 12000\nE-commerce Setup | 15000\nWebsite Troubleshooting | 2000\nPixel + CAPI Setup | 4000\nGA4 & GTM Tracking | 4000\nn8n Automation | 5000\nStarter package | 8000\nGrowth package | 18000\nPro package | 35000\nFacebook Ads Playbook | 499\nLanding Page Template | 999\nPixel + CAPI Setup Kit | 799\nAd Copy Swipe File | 299\nMarketing Report Template | 199\nWhatsApp Marketing Guide | 399";

    // ---------- secrets (encrypted in the database, never shown again) ----------

    public static function secret(string $key): string
    {
        $v = (string) setting($key, '');
        if (str_starts_with($v, 'enc:')) {
            try {
                return Crypt::decryptString(substr($v, 4));
            } catch (\Throwable) {
                return '';
            }
        }

        return $v;
    }

    public static function lock(string $plain): string
    {
        return 'enc:'.Crypt::encryptString($plain);
    }

    // ---------- what the customer can choose ----------

    /** @return array<string, array{label:string, kind:string, hint:string}> */
    public static function methods(): array
    {
        $m = [];
        foreach (self::MOBILE as $k => $label) {
            $num = trim((string) setting("pay_{$k}_number", ''));
            if ((string) setting("pay_{$k}_on") === '1' && $num !== '') {
                $type = (string) setting("pay_{$k}_type", 'Personal');
                $m[$k] = ['label' => $label, 'kind' => 'mobile', 'hint' => "Send the money (Send Money) to {$label} {$type} number {$num}, then type the number you paid from and the transaction ID below."];
            }
        }
        if ((string) setting('pay_bank_on') === '1' && trim((string) setting('pay_bank_details', '')) !== '') {
            $m['bank'] = ['label' => 'Bank transfer', 'kind' => 'bank', 'hint' => trim((string) setting('pay_bank_details')).' — after paying, type the transaction / reference number below.'];
        }
        if (self::gatewayReady('sslcommerz')) {
            $m['sslcommerz'] = ['label' => 'Pay online (card / mobile banking / net banking)', 'kind' => 'gateway', 'hint' => 'You will be taken to the secure SSLCommerz page to pay.'];
        }
        if (self::gatewayReady('aamarpay')) {
            $m['aamarpay'] = ['label' => 'Pay online (aamarPay)', 'kind' => 'gateway', 'hint' => 'You will be taken to the secure aamarPay page to pay.'];
        }
        if ((int) setting('pay_wa_on', 1) === 1) {
            $m['whatsapp'] = ['label' => 'Confirm on WhatsApp first', 'kind' => 'chat', 'hint' => 'We will message you on WhatsApp, agree the details and send you the payment instructions.'];
        }

        return $m;
    }

    public static function gatewayReady(string $g): bool
    {
        return match ($g) {
            'sslcommerz' => (string) setting('pay_ssl_on') === '1' && trim((string) setting('pay_ssl_store', '')) !== '' && self::secret('pay_ssl_pass') !== '',
            'aamarpay' => (string) setting('pay_aamar_on') === '1' && trim((string) setting('pay_aamar_store', '')) !== '' && self::secret('pay_aamar_key') !== '',
            default => false,
        };
    }

    // ---------- price list (the server decides the amount, not the browser) ----------

    public static function priceFor(?string $package): ?float
    {
        $package = mb_strtolower(trim((string) $package));
        if ($package === '') {
            return null;
        }
        foreach (preg_split('/\r\n|\r|\n/', (string) (setting('pay_prices') ?: self::DEFAULT_PRICES)) as $line) {
            [$name, $amt] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($name !== '' && mb_strtolower($name) === $package && is_numeric(str_replace(',', '', $amt))) {
                return (float) str_replace(',', '', $amt);
            }
        }

        // a course on your Courses page: its own price (set in the course editor)
        $course = \App\Models\Course::whereRaw('lower(title) = ?', [$package])->first();
        if ($course) {
            $p = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($course->sale_price ?: $course->price)));

            return $p > 0 ? $p : null;
        }

        return null;
    }

    public static function money($amount): string
    {
        return '৳'.number_format((float) $amount, 0);
    }

    // ---------- marking an order paid / unpaid ----------

    public static function markPaid(FormSubmission $lead, string $how, ?string $ref = null, ?float $amount = null, ?int $userId = null): void
    {
        if ($lead->payment_status === 'paid') {
            return;
        }
        $lead->forceFill([
            'payment_status' => 'paid', 'paid_at' => now(), 'payment_ref' => $ref ?: $lead->payment_ref,
            'payment_amount' => $amount ?? $lead->payment_amount, 'status' => in_array($lead->status, ['new', 'contacted', 'qualified'], true) ? 'converted' : $lead->status,
        ])->save();
        LeadNote::create(['submission_id' => $lead->id, 'user_id' => $userId, 'type' => 'system', 'body' => 'Payment received ('.$how.')'.($lead->payment_amount ? ' '.self::money($lead->payment_amount) : '').($ref ? ' · ref '.$ref : '').'.']);
        Automation::emit('order.paid', ['lead' => ['id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone, 'whatsapp' => LeadParser::waNumber($lead->phone), 'service' => $lead->service, 'admin_url' => url('/admin/leads/'.$lead->id)],
            'payment' => ['method' => $lead->payment_method, 'amount' => $lead->payment_amount, 'currency' => 'BDT', 'ref' => $lead->payment_ref, 'status' => 'paid']]);
        Funnel::fire($lead, 'confirmed');
        if ($lead->status === 'converted') {
            Funnel::fire($lead, 'stage_converted');
        }
        if (self::purchaseOnPaid()) {
            self::trackPurchase($lead);
        }
    }

    /**
     * Move a service request / enrollment / product order to Pending, In progress, Completed or Cancelled.
     * Completed sends the Purchase event (once) and makes the lead a customer.
     */
    public static function setFulfil(FormSubmission $lead, string $to, ?int $userId = null): void
    {
        if (! isset(FormSubmission::FULFIL[$to]) || $lead->fulfil_status === $to) {
            return;
        }
        $from = $lead->fulfil_status ?: 'pending';
        $lead->forceFill(['fulfil_status' => $to]);
        if ($to === 'completed' && in_array($lead->status, ['new', 'contacted', 'qualified', 'closed'], true)) {
            $lead->status = 'converted';
        }
        if ($to === 'cancelled' && in_array($lead->status, ['new', 'contacted', 'qualified'], true)) {
            $lead->status = 'closed';
        }
        if ($to !== 'cancelled' && $to !== 'completed' && $lead->status === 'new') {
            $lead->status = 'contacted';
            $lead->contacted_at = $lead->contacted_at ?: now();
        }
        $lead->save();
        $lab = fn ($s) => FormSubmission::FULFIL[$s]['label'] ?? $s;
        LeadNote::create(['submission_id' => $lead->id, 'user_id' => $userId, 'type' => 'status', 'body' => 'Request: '.$lab($from).' → '.$lab($to)]);
        \App\Models\ActivityLog::record('request.status', $lead->displayName(), ['request' => ['old' => $lab($from), 'new' => $lab($to)]]);
        Automation::emit('order.status', ['lead' => ['id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone, 'whatsapp' => LeadParser::waNumber($lead->phone), 'service' => $lead->service, 'admin_url' => url('/admin/leads/'.$lead->id)],
            'order' => ['kind' => $lead->order_kind, 'from' => $from, 'status' => $to, 'payment_status' => $lead->payment_status]]);
        if ($to === 'completed') {
            if ($lead->status === 'converted') {
                Funnel::fire($lead, 'stage_converted');
            }
            self::trackPurchase($lead->fresh());
        }
        if ($to === 'cancelled') {
            Funnel::fire($lead, 'cancelled');
        }
    }

    /** By default Purchase is sent when you mark the request Completed. Turn on "Purchase when paid" to send it at payment instead. */
    public static function purchaseOnPaid(): bool
    {
        return (int) setting('purchase_on_paid', 0) === 1;
    }

    /** Amount for the Purchase event: what was paid, else the price in the order. */
    public static function orderValue(FormSubmission $lead): float
    {
        if ((float) $lead->payment_amount > 0) {
            return (float) $lead->payment_amount;
        }
        $p = (string) (($lead->data['price'] ?? '') ?: '');

        return (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', $p));
    }

    public static function markUnpaid(FormSubmission $lead, string $status, ?int $userId = null): void
    {
        $lead->forceFill(['payment_status' => $status, 'paid_at' => null])->save();
        LeadNote::create(['submission_id' => $lead->id, 'user_id' => $userId, 'type' => 'system', 'body' => 'Payment marked '.$status.'.']);
    }

    /** One server-side Purchase event (Meta CAPI + GA4); the browser repeats it with the same id so it is counted once. */
    public static function trackPurchase(FormSubmission $lead): void
    {
        $name = EventMap::name('purchase');
        if (! $name || $lead->purchase_sent_at) {
            return; // switched off in Settings > Tracking, or already sent (once per order)
        }
        $lead->forceFill(['purchase_sent_at' => now()])->save();
        $r = Request::create($lead->page_url ?: url('/'), 'GET', [], array_filter(['_fbp' => $lead->fbp, '_fbc' => $lead->fbc]), [], ['REMOTE_ADDR' => $lead->ip ?: '127.0.0.1', 'HTTP_USER_AGENT' => (string) $lead->user_agent]);
        Tracking::send($name, self::purchaseEventId($lead), $r, array_filter(['email' => $lead->email, 'phone' => $lead->phone, 'name' => $lead->name]),
            ['value' => self::orderValue($lead), 'currency' => 'BDT', 'content_name' => (string) $lead->service, 'content_category' => $lead->order_kind], $lead->page_url);
        Automation::emit('order.purchase', ['lead' => ['id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone, 'service' => $lead->service, 'admin_url' => url('/admin/leads/'.$lead->id)],
            'order' => ['kind' => $lead->order_kind, 'value' => self::orderValue($lead), 'currency' => 'BDT', 'status' => $lead->fulfil_status]]);
    }

    public static function purchaseEventId(FormSubmission $lead): string
    {
        return 'purchase-'.$lead->id;
    }

    // ---------- online gateways ----------

    public static function newToken(): string
    {
        return Str::lower(Str::random(40));
    }

    /** @return array{url:?string, error:?string} */
    public static function start(FormSubmission $lead): array
    {
        $tran = 'ORD'.$lead->id.'-'.time();
        $lead->forceFill(['gateway_tran' => $tran])->save();
        $back = fn (string $r) => url("/pay/{$lead->pay_token}/{$r}");
        $email = $lead->email ?: 'customer@'.parse_url(url('/'), PHP_URL_HOST);
        $name = $lead->name ?: 'Customer';
        $phone = preg_replace('/\D/', '', (string) $lead->phone) ?: '01700000000';
        $amount = number_format((float) $lead->payment_amount, 2, '.', '');
        $title = Str::limit((string) ($lead->service ?: 'Service order'), 90, '');

        try {
            if ($lead->payment_method === 'sslcommerz') {
                $res = Http::asForm()->timeout(20)->post(self::sslBase().'/gwprocess/v4/api.php', [
                    'store_id' => trim((string) setting('pay_ssl_store')), 'store_passwd' => self::secret('pay_ssl_pass'),
                    'total_amount' => $amount, 'currency' => 'BDT', 'tran_id' => $tran,
                    'success_url' => $back('success'), 'fail_url' => $back('fail'), 'cancel_url' => $back('cancel'), 'ipn_url' => url('/pay/ipn/sslcommerz'),
                    'cus_name' => $name, 'cus_email' => $email, 'cus_add1' => 'Bangladesh', 'cus_city' => 'Dhaka', 'cus_country' => 'Bangladesh', 'cus_phone' => $phone,
                    'shipping_method' => 'NO', 'product_name' => $title, 'product_category' => 'Service', 'product_profile' => 'non-physical-goods',
                ]);
                $j = $res->json();

                return ($j['status'] ?? '') === 'SUCCESS' && ! empty($j['GatewayPageURL'])
                    ? ['url' => $j['GatewayPageURL'], 'error' => null]
                    : ['url' => null, 'error' => 'SSLCommerz said: '.Str::limit((string) ($j['failedreason'] ?? $res->body()), 160)];
            }
            if ($lead->payment_method === 'aamarpay') {
                $res = Http::timeout(20)->acceptJson()->post(self::aamarBase().'/jsonpost.php', [
                    'store_id' => trim((string) setting('pay_aamar_store')), 'signature_key' => self::secret('pay_aamar_key'),
                    'cus_name' => $name, 'cus_email' => $email, 'cus_phone' => $phone, 'cus_add1' => 'Dhaka', 'cus_city' => 'Dhaka', 'cus_country' => 'Bangladesh',
                    'amount' => $amount, 'currency' => 'BDT', 'tran_id' => $tran, 'desc' => $title,
                    'success_url' => $back('success'), 'fail_url' => $back('fail'), 'cancel_url' => $back('cancel'), 'type' => 'json',
                ]);
                $j = $res->json();

                return is_array($j) && ! empty($j['payment_url'])
                    ? ['url' => $j['payment_url'], 'error' => null]
                    : ['url' => null, 'error' => 'aamarPay said: '.Str::limit(is_array($j) ? json_encode($j) : $res->body(), 160)];
            }
        } catch (\Throwable $e) {
            report($e);

            return ['url' => null, 'error' => 'Could not reach the payment gateway: '.Str::limit($e->getMessage(), 100)];
        }

        return ['url' => null, 'error' => 'This payment method is not available.'];
    }

    /** Ask the gateway itself whether this order was really paid (never trust the browser coming back). */
    public static function verify(FormSubmission $lead, Request $r): bool
    {
        try {
            if ($lead->payment_method === 'sslcommerz') {
                $val = (string) $r->input('val_id');
                if ($val === '') {
                    return false;
                }
                $j = Http::timeout(20)->get(self::sslBase().'/validator/api/validationserverAPI.php', [
                    'val_id' => $val, 'store_id' => trim((string) setting('pay_ssl_store')), 'store_passwd' => self::secret('pay_ssl_pass'), 'format' => 'json',
                ])->json();

                return in_array($j['status'] ?? '', ['VALID', 'VALIDATED'], true)
                    && ($j['tran_id'] ?? '') === $lead->gateway_tran
                    && abs((float) ($j['currency_amount'] ?? $j['amount'] ?? 0) - (float) $lead->payment_amount) < 0.01
                    && ($j['currency_type'] ?? $j['currency'] ?? 'BDT') === 'BDT'
                    && self::finish($lead, (string) ($j['bank_tran_id'] ?? $val), (float) ($j['amount'] ?? $lead->payment_amount));
            }
            if ($lead->payment_method === 'aamarpay') {
                $j = Http::timeout(20)->get(self::aamarBase().'/api/v1/trxcheck/request.php', [
                    'request_id' => $lead->gateway_tran, 'store_id' => trim((string) setting('pay_aamar_store')), 'signature_key' => self::secret('pay_aamar_key'), 'type' => 'json',
                ])->json();

                return ($j['pay_status'] ?? '') === 'Successful'
                    && abs((float) ($j['amount'] ?? 0) - (float) $lead->payment_amount) < 0.01
                    && self::finish($lead, (string) ($j['pg_txnid'] ?? $j['mer_txnid'] ?? $lead->gateway_tran), (float) $j['amount']);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return false;
    }

    protected static function finish(FormSubmission $lead, string $ref, float $amount): bool
    {
        self::markPaid($lead, $lead->payment_method === 'sslcommerz' ? 'SSLCommerz' : 'aamarPay', $ref, $amount);

        return true;
    }

    protected static function sslBase(): string
    {
        return (int) setting('pay_ssl_sandbox', 1) === 1 ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    protected static function aamarBase(): string
    {
        return (int) setting('pay_aamar_sandbox', 1) === 1 ? 'https://sandbox.aamarpay.com' : 'https://secure.aamarpay.com';
    }
}