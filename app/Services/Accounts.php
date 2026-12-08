<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/** Customer accounts: the on/off switches (Admin > Customers > Account settings) and the verification mails / WhatsApp codes. */
class Accounts
{
    public const DEFAULT_OFFERS = "Video courses|Learn Meta Ads, tracking and automation step by step, at your own pace.|/courses\nDigital products|Ready-made templates, guides and PDFs you can download and use today.|/products\nMarketing services|Ads, tracking, websites and automation done for you by Ariful.|/services\nFree video lessons|Watch practical tutorials on the YouTube channel before you buy.|/videos";

    public static function on(): bool
    {
        return (int) setting('acct_on', 1) === 1;
    }

    public static function registrationOpen(): bool
    {
        return (int) setting('acct_reg', 1) === 1;
    }

    public static function emailVerify(): bool
    {
        return (int) setting('acct_email_verify', 1) === 1;
    }

    public static function waVerify(): bool
    {
        return (int) setting('acct_wa_on', 0) === 1 && self::waHook() !== '';
    }

    public static function waRequired(): bool
    {
        return (int) setting('acct_wa_required', 0) === 1;
    }

    public static function waHook(): string
    {
        return trim((string) setting('acct_wa_hook', ''));
    }

    /** @return list<array{title:string, text:string, url:string}> what is shown on My Account to encourage buying */
    public static function offers(): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) (setting('acct_offers') ?: self::DEFAULT_OFFERS)) as $line) {
            [$t, $d, $u] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            if ($t !== '') {
                $out[] = ['title' => $t, 'text' => $d, 'url' => preg_match('~^(/|https?://)~', $u) ? $u : '/'];
            }
        }

        return array_slice($out, 0, 8);
    }

    public static function clean(?string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', (string) $phone);
    }

    /** Must this customer verify before using the account? */
    public static function needsVerify(Customer $c): bool
    {
        return (self::emailVerify() && ! $c->email_verified_at) || (self::waVerify() && $c->whatsapp && ! $c->whatsapp_verified_at);
    }

    // ---------- email ----------

    public static function verifyUrl(Customer $c): string
    {
        return URL::temporarySignedRoute('account.verify', now()->addHours(48), ['id' => $c->id, 'h' => sha1($c->email)]);
    }

    public static function sendVerifyEmail(Customer $c): void
    {
        $site = setting('site_name', 'our website');
        $link = self::verifyUrl($c);
        self::mail($c->email, 'Confirm your email — '.$site, "<p>Hi ".e($c->firstName()).",</p><p>Welcome to ".e($site)."! Please confirm your email address to finish setting up your account:</p><p><a href=\"{$link}\" style=\"background:#2563eb;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700\">Confirm my email</a></p><p style=\"color:#64748b;font-size:13px\">The link works for 48 hours. If you did not create this account, you can ignore this email.</p>");
    }

    public static function sendResetEmail(Customer $c): void
    {
        $site = setting('site_name', 'our website');
        $link = URL::temporarySignedRoute('account.reset', now()->addHour(), ['id' => $c->id, 'h' => sha1($c->password)]);
        self::mail($c->email, 'Reset your password — '.$site, "<p>Hi ".e($c->firstName()).",</p><p>Use this link to choose a new password (it works for 1 hour):</p><p><a href=\"{$link}\" style=\"background:#2563eb;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700\">Choose a new password</a></p><p style=\"color:#64748b;font-size:13px\">If you did not ask for this, ignore this email — your password stays the same.</p>");
    }

    protected static function mail(string $to, string $subject, string $html): void
    {
        try {
            Mail::html($html, fn ($m) => $m->to($to)->subject($subject));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ---------- WhatsApp code (sent through your own n8n / WhatsApp provider webhook) ----------

    /** @return string|null an error message, or null when the code was handed to the webhook */
    public static function sendWhatsAppCode(Customer $c): ?string
    {
        $hook = self::waHook();
        if ($hook === '' || ! $c->whatsapp) {
            return 'WhatsApp verification is not set up.';
        }
        $recent = \DB::table('customer_codes')->where('customer_id', $c->id)->where('kind', 'whatsapp')->where('created_at', '>', now()->subMinute())->exists();
        if ($recent) {
            return 'A code was just sent. Please wait a minute before asking again.';
        }
        $code = (string) random_int(100000, 999999);
        \DB::table('customer_codes')->where('customer_id', $c->id)->where('kind', 'whatsapp')->delete();
        \DB::table('customer_codes')->insert(['customer_id' => $c->id, 'kind' => 'whatsapp', 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(10), 'attempts' => 0, 'created_at' => now(), 'updated_at' => now()]);

        $site = setting('site_name', 'our website');
        $err = Automation::post($hook, Payments::secret('acct_wa_secret'), [
            'event' => 'whatsapp.otp', 'phone' => self::clean($c->whatsapp), 'code' => $code, 'name' => $c->name,
            'message' => "Your {$site} verification code is {$code}. It works for 10 minutes. Do not share it with anyone.",
        ]);

        return $err ? 'The WhatsApp code could not be sent right now. Please try again later.' : null;
    }

    public static function checkWhatsAppCode(Customer $c, string $code): bool
    {
        $row = \DB::table('customer_codes')->where('customer_id', $c->id)->where('kind', 'whatsapp')->first();
        if (! $row || now()->gt($row->expires_at) || $row->attempts >= 5) {
            return false;
        }
        \DB::table('customer_codes')->where('id', $row->id)->increment('attempts');
        if (! Hash::check(trim($code), $row->code_hash)) {
            return false;
        }
        \DB::table('customer_codes')->where('id', $row->id)->delete();
        $c->forceFill(['whatsapp_verified_at' => now()])->save();

        return true;
    }

    /** Attach an order made while signed in to the customer. */
    public static function claim(FormSubmission $lead, ?Customer $c): void
    {
        if ($c && ! $lead->customer_id) {
            $lead->forceFill(['customer_id' => $c->id])->save();
        }
    }
}
