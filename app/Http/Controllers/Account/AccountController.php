<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Customer;
use App\Services\Accounts;
use App\Services\EventMap;
use App\Services\Payments;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Customer sign-up, login, verification and the My Account area. Uses the separate "customer" guard. */
class AccountController extends Controller
{
    protected function guard()
    {
        return Auth::guard('customer');
    }

    // ---------------------------------------------------------------- login / register

    public function loginForm(Request $r)
    {
        if ($r->query('next') && str_starts_with((string) $r->query('next'), '/') && ! str_starts_with((string) $r->query('next'), '//')) {
            $r->session()->put('customer_next', $r->query('next'));
        }

        return view('account.login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:200']);
        $c = Customer::where('email', mb_strtolower(trim($data['email'])))->first();
        if (! $c || ! Hash::check($data['password'], $c->password)) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'The email or password is not right.']);
        }
        if (! $c->is_active) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'This account has been switched off. Please contact us.']);
        }
        $this->guard()->login($c, $r->boolean('remember'));
        $r->session()->regenerate();
        $c->forceFill(['last_login_at' => now(), 'last_ip' => $r->ip()])->save();

        $next = $r->session()->pull('customer_next');

        return redirect($next && str_starts_with($next, '/') ? $next : '/account');
    }

    public function registerForm()
    {
        abort_unless(Accounts::registrationOpen(), 404);

        return view('account.register');
    }

    public function register(Request $r)
    {
        abort_unless(Accounts::registrationOpen(), 404);
        if ($r->filled('website_hp')) { // bots fill the hidden field: pretend it worked
            return redirect('/account/login');
        }
        $r->merge([
            'email' => mb_strtolower(trim((string) $r->input('email'))),
            'phone' => Accounts::clean($r->input('phone')),
            'whatsapp' => $r->boolean('wa_same') ? Accounts::clean($r->input('phone')) : Accounts::clean($r->input('whatsapp')),
        ]);
        $data = $r->validate([
            'name' => 'required|string|min:2|max:120',
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('customers', 'email')],
            'phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'whatsapp' => [Accounts::waRequired() ? 'required' : 'nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'password' => 'required|string|min:8|max:100|confirmed',
            'agree' => 'accepted',
        ], [
            'email.unique' => 'There is already an account with this email. Please log in, or use "Forgot password".',
            'phone.regex' => 'Please type a phone number with 10 to 15 digits, for example 01712345678.',
            'whatsapp.regex' => 'Please type a WhatsApp number with 10 to 15 digits, for example 01712345678.',
            'whatsapp.required' => 'Please add your WhatsApp number.',
            'agree.accepted' => 'Please tick the box to accept the Terms and Privacy Policy.',
        ]);

        $c = Customer::create([
            'name' => strip_tags(trim($data['name'])), 'email' => $data['email'], 'phone' => $data['phone'], 'whatsapp' => $data['whatsapp'] ?: null,
            'password' => $data['password'], 'is_active' => true,
        ]);
        $c->forceFill(['last_login_at' => now(), 'last_ip' => $r->ip()])->save();
        $this->guard()->login($c);
        $r->session()->regenerate();

        if (Accounts::emailVerify()) {
            Accounts::sendVerifyEmail($c);
        }

        $flash = ['acct_ok' => 'Welcome, '.$c->firstName().'! Your account is ready.'];
        if ($ev = EventMap::name('register', '/account/register')) {
            $id = Tracking::id();
            Tracking::send($ev, $id, $r, array_filter(['email' => $c->email, 'phone' => $c->phone, 'name' => $c->name]), ['content_name' => 'Customer account'], url('/account/register'));
            $flash['track'] = ['event' => $ev, 'id' => $id];
        }

        return redirect('/account')->with($flash);
    }

    public function logout(Request $r)
    {
        $this->guard()->logout();
        // the admin session (if any) is untouched: only the customer part is cleared
        $r->session()->regenerateToken();

        return redirect('/')->with('form_ok', 'You are logged out.');
    }

    // ---------------------------------------------------------------- verification

    /** Page shown while the email / WhatsApp number is not confirmed yet. */
    public function pending(Request $r)
    {
        $c = $this->guard()->user();
        if (! Accounts::needsVerify($c)) {
            return redirect('/account');
        }

        return view('account.verify', ['c' => $c, 'needEmail' => Accounts::emailVerify() && ! $c->email_verified_at, 'needWa' => Accounts::waVerify() && $c->whatsapp && ! $c->whatsapp_verified_at]);
    }

    /** The link in the email. Signed, so it cannot be forged; the hash ties it to this email address. */
    public function verifyEmail(Request $r, int $id)
    {
        abort_unless($r->hasValidSignature(), 403, 'This link has expired. Log in and ask for a new one.');
        $c = Customer::findOrFail($id);
        abort_unless(hash_equals(sha1($c->email), (string) $r->query('h')), 403);
        if (! $c->email_verified_at) {
            $c->forceFill(['email_verified_at' => now()])->save();
        }
        if (! $this->guard()->check()) {
            $this->guard()->login($c);
            $r->session()->regenerate();
        }

        return redirect('/account')->with('acct_ok', 'Thank you! Your email is confirmed.');
    }

    public function resendEmail(Request $r)
    {
        $c = $this->guard()->user();
        if (Accounts::emailVerify() && ! $c->email_verified_at) {
            Accounts::sendVerifyEmail($c);
        }

        return back()->with('acct_ok', 'We sent a new confirmation email to '.$c->email.'. Please check your inbox (and spam folder).');
    }

    public function sendWhatsApp(Request $r)
    {
        $c = $this->guard()->user();
        abort_unless(Accounts::waVerify() && $c->whatsapp, 404);
        $err = Accounts::sendWhatsAppCode($c);

        return back()->with($err ? ['acct_err' => $err] : ['acct_ok' => 'We sent a 6-digit code to your WhatsApp number '.$c->whatsapp.'.']);
    }

    public function checkWhatsApp(Request $r)
    {
        $c = $this->guard()->user();
        abort_unless(Accounts::waVerify() && $c->whatsapp, 404);
        $r->validate(['code' => 'required|digits:6']);
        if (! Accounts::checkWhatsAppCode($c, (string) $r->input('code'))) {
            return back()->with('acct_err', 'That code is not right or has expired. Ask for a new one.');
        }

        return redirect('/account')->with('acct_ok', 'Your WhatsApp number is confirmed.');
    }

    // ---------------------------------------------------------------- forgot / reset password

    public function forgotForm()
    {
        return view('account.forgot');
    }

    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email|max:190']);
        $c = Customer::where('email', mb_strtolower(trim((string) $r->input('email'))))->where('is_active', true)->first();
        if ($c) {
            Accounts::sendResetEmail($c);
        }

        // the same answer whether the email exists or not
        return back()->with('acct_ok', 'If there is an account with that email, we have sent a link to choose a new password.');
    }

    public function resetForm(Request $r, int $id)
    {
        abort_unless($r->hasValidSignature(), 403, 'This link has expired. Please ask for a new one.');
        $c = Customer::findOrFail($id);
        abort_unless(hash_equals(sha1($c->password), (string) $r->query('h')), 403, 'This link was already used.');

        return view('account.reset', ['c' => $c, 'action' => $r->fullUrl()]);
    }

    public function reset(Request $r, int $id)
    {
        abort_unless($r->hasValidSignature(), 403);
        $c = Customer::findOrFail($id);
        abort_unless(hash_equals(sha1($c->password), (string) $r->query('h')), 403, 'This link was already used.');
        $data = $r->validate(['password' => 'required|string|min:8|max:100|confirmed']);
        $c->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        // a reset by email proves the address belongs to this person
        if (! $c->email_verified_at) {
            $c->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect('/account/login')->with('acct_ok', 'Your password is changed. You can log in now.');
    }

    // ---------------------------------------------------------------- My Account

    public function dashboard(Request $r)
    {
        $c = $this->guard()->user();
        if (Accounts::needsVerify($c)) {
            return redirect('/account/verify');
        }
        $orders = $c->orders()->latest('id')->get();
        $done = $orders->filter(fn ($o) => $o->fulfil_status === 'completed' || $o->payment_status === 'paid');
        $titles = $orders->where('order_kind', 'course')->pluck('service')->filter()->unique();
        $courses = $titles->isEmpty() ? collect() : Course::whereIn('title', $titles)->get()->keyBy('title');
        $owned = $done->where('order_kind', 'course')->pluck('service')->unique();
        $spent = $done->sum(fn ($o) => Payments::orderValue($o));

        return view('account.dashboard', [
            'c' => $c, 'orders' => $orders, 'courses' => $courses, 'owned' => $owned, 'spent' => $spent, 'done' => $done,
            'offers' => Accounts::offers(),
            'latest' => Course::published()->latest('id')->take(3)->get(),
        ]);
    }

    public function profile()
    {
        return view('account.profile', ['c' => $this->guard()->user()]);
    }

    public function saveProfile(Request $r)
    {
        $c = $this->guard()->user();
        $r->merge(['phone' => Accounts::clean($r->input('phone')), 'whatsapp' => Accounts::clean($r->input('whatsapp'))]);
        $d = $r->validate([
            'name' => 'required|string|min:2|max:120',
            'phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'whatsapp' => [Accounts::waRequired() ? 'required' : 'nullable', 'regex:/^\+?[0-9]{10,15}$/'],
        ], ['phone.regex' => 'Please type a phone number with 10 to 15 digits.', 'whatsapp.regex' => 'Please type a WhatsApp number with 10 to 15 digits.']);
        $waChanged = ($d['whatsapp'] ?: null) !== $c->whatsapp;
        $c->forceFill(['name' => strip_tags(trim($d['name'])), 'phone' => $d['phone'], 'whatsapp' => $d['whatsapp'] ?: null]);
        if ($waChanged) {
            $c->whatsapp_verified_at = null; // a new number must be confirmed again
        }
        $c->save();

        return back()->with('acct_ok', 'Your details are saved.');
    }

    public function savePassword(Request $r)
    {
        $c = $this->guard()->user();
        $d = $r->validate(['current' => 'required|string', 'password' => 'required|string|min:8|max:100|confirmed']);
        if (! Hash::check($d['current'], $c->password)) {
            return back()->withErrors(['current' => 'Your current password is not right.']);
        }
        $c->forceFill(['password' => $d['password']])->save();

        return back()->with('acct_ok', 'Your password is changed.');
    }
}
