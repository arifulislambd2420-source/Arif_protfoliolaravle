<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $setup = null;
        if ($secret = $request->session()->get('2fa_setup')) {
            $uri = Totp::uri($secret, $user->email, setting('site_name', 'Ariful CMS'));
            $setup = ['secret' => $secret, 'svg' => Totp::qrSvg($uri, 190)];
        }

        return view('admin.account', [
            'user' => $user, 'setup' => $setup,
            'recovery' => $request->session()->get('recovery'),
            'recent' => \App\Models\ActivityLog::where('user_id', $user->id)->where('action', 'like', 'auth.%')->latest('id')->limit(6)->get(),
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->fill($data);
        $diff = ActivityLog::changes($user);
        $user->save();
        if ($diff) {
            ActivityLog::record('account.profile', $user->email, $diff);
        }

        return back()->with('ok', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:10|confirmed',
        ], ['password.min' => 'Use at least 10 characters.']);
        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is wrong.']);
        }
        $user->forceFill(['password' => $request->input('password')])->save();
        ActivityLog::record('account.password', $user->email);

        return back()->with('ok', 'Password changed.');
    }

    public function twoFactorStart(Request $request)
    {
        abort_if($request->user()->hasTwoFactor(), 422);
        $request->session()->put('2fa_setup', Totp::newSecret());

        return redirect('/admin/account#2fa');
    }

    public function twoFactorCancel(Request $request)
    {
        $request->session()->forget('2fa_setup');

        return redirect('/admin/account#2fa');
    }

    public function twoFactorConfirm(Request $request)
    {
        $secret = $request->session()->get('2fa_setup');
        abort_unless($secret, 422);
        $request->validate(['code' => 'required']);
        if (! Totp::verify($secret, (string) $request->input('code'), $request->user()->id)) {
            return back()->withErrors(['code' => 'That code did not match. Check the time on your phone and try the newest code.']);
        }
        $codes = Totp::recoveryCodes();
        $request->user()->forceFill([
            'two_factor_secret' => $secret, 'two_factor_recovery' => $codes, 'two_factor_confirmed_at' => now(),
        ])->save();
        $request->session()->forget('2fa_setup');
        ActivityLog::record('account.2fa_on', $request->user()->email);

        return redirect('/admin/account#2fa')->with('recovery', $codes)->with('ok', 'Two-step verification is on.');
    }

    public function twoFactorDisable(Request $request)
    {
        $user = $request->user();
        $request->validate(['password' => 'required']);
        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Password is wrong.']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('account.2fa_off', $user->email);

        return redirect('/admin/account#2fa')->with('ok', 'Two-step verification is off.');
    }

    public function recoveryCodes(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 422);
        $request->validate(['password' => 'required']);
        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Password is wrong.']);
        }
        $codes = Totp::recoveryCodes();
        $user->forceFill(['two_factor_recovery' => $codes])->save();
        ActivityLog::record('account.2fa_codes', $user->email);

        return redirect('/admin/account#2fa')->with('recovery', $codes)->with('ok', 'New recovery codes created. The old ones no longer work.');
    }
}
