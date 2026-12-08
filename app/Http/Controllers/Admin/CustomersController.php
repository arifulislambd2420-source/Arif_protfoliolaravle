<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Services\Accounts;
use App\Services\Payments;
use App\Support\Cms;
use Illuminate\Http\Request;

/** Website customers (sign-ups) and the account switches. Admin > Customers. */
class CustomersController extends Controller
{
    public function index(Request $r)
    {
        $q = Customer::query();
        if ($term = trim((string) $r->query('q', ''))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('whatsapp', 'like', $like));
        }
        $f = (string) $r->query('f', '');
        match ($f) {
            'unverified' => $q->whereNull('email_verified_at'),
            'off' => $q->where('is_active', false),
            default => null,
        };
        $stats = ['all' => Customer::count(), 'unverified' => Customer::whereNull('email_verified_at')->count(), 'off' => Customer::where('is_active', false)->count(), 'week' => Customer::where('created_at', '>=', now()->subDays(7))->count()];

        return view('admin.customers.index', ['items' => $q->latest('id')->paginate(30)->withQueryString(), 'q' => $term, 'f' => $f, 'stats' => $stats]);
    }

    public function show(Customer $customer)
    {
        $orders = $customer->orders()->latest('id')->get();

        return view('admin.customers.show', ['c' => $customer, 'orders' => $orders, 'spent' => $orders->filter(fn ($o) => $o->fulfil_status === 'completed' || $o->payment_status === 'paid')->sum(fn ($o) => Payments::orderValue($o))]);
    }

    public function settings(Request $r)
    {
        abort_unless($r->user()->allows('marketing'), 403, 'Your role cannot change account settings.');
        $d = $r->validate([
            'acct_wa_hook' => 'nullable|url|max:500', 'acct_wa_secret' => 'nullable|string|max:200', 'acct_offers' => 'nullable|string|max:3000',
        ]);
        $save = [];
        foreach (['acct_on', 'acct_reg', 'acct_email_verify', 'acct_wa_on', 'acct_wa_required'] as $k) {
            $save[$k] = $r->boolean($k) ? '1' : '0';
        }
        $save['acct_wa_hook'] = trim((string) ($d['acct_wa_hook'] ?? ''));
        $save['acct_offers'] = trim(strip_tags((string) ($d['acct_offers'] ?? '')));
        if ($r->boolean('acct_wa_secret_clear')) {
            $save['acct_wa_secret'] = '';
        } elseif (filled($d['acct_wa_secret'] ?? null)) {
            $save['acct_wa_secret'] = Payments::lock(trim($d['acct_wa_secret']));
        }
        Cms::saveSettings($save);
        ActivityLog::record('customers.settings', 'Account settings changed');

        return back()->with('ok', 'Account settings saved.');
    }

    public function toggle(Customer $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);
        ActivityLog::record('customers.toggle', $customer->email.' → '.($customer->is_active ? 'on' : 'off'));

        return back()->with('ok', $customer->is_active ? 'Account switched on.' : 'Account switched off. They cannot log in.');
    }

    public function verify(Request $r, Customer $customer)
    {
        $what = $r->input('what') === 'whatsapp' ? 'whatsapp_verified_at' : 'email_verified_at';
        $customer->forceFill([$what => $customer->{$what} ? null : now()])->save();

        return back()->with('ok', 'Updated.');
    }

    public function resend(Customer $customer)
    {
        Accounts::sendVerifyEmail($customer);

        return back()->with('ok', 'Confirmation email sent to '.$customer->email.'.');
    }

    public function destroy(Request $r, Customer $customer)
    {
        abort_unless($r->user()->isSuper(), 403, 'Only a Super Admin can delete customers.');
        \App\Models\FormSubmission::where('customer_id', $customer->id)->update(['customer_id' => null]); // orders stay in the inbox
        \DB::table('customer_codes')->where('customer_id', $customer->id)->delete();
        ActivityLog::record('customers.delete', $customer->email);
        $customer->delete();

        return redirect('/admin/customers')->with('ok', 'Customer deleted. Their orders are still in your inbox.');
    }
}
