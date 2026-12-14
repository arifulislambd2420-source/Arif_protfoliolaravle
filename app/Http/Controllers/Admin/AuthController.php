<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** The private sign-in address chosen in Settings → General (empty = the normal /admin/login). */
    public static function customPath(): string
    {
        return strtolower(trim((string) setting('admin_login_path', '')));
    }

    /** Where the admin sign-in page lives right now. */
    public static function loginUrl(): string
    {
        $p = self::customPath();

        return $p !== '' ? '/'.$p : '/admin/login';
    }

    /** With a private address saved, the old /admin/login answers 404 so nobody can find the door by guessing. */
    private function hideDefault(Request $request): void
    {
        abort_if(self::customPath() !== '' && $request->is('admin/login'), 404);
    }

    /** Only the exact saved address opens the page; any other single-word address stays a normal 404. */
    private function onlyCustom(string $loginPath): void
    {
        $p = self::customPath();
        abort_unless($p !== '' && hash_equals($p, strtolower($loginPath)), 404);
    }

    public function customShow(Request $request, string $loginPath)
    {
        $this->onlyCustom($loginPath);

        return $this->show($request);
    }

    public function customLogin(Request $request, string $loginPath)
    {
        $this->onlyCustom($loginPath);

        return $this->login($request);
    }

    public function show(Request $request)
    {
        $this->hideDefault($request);

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $this->hideDefault($request);
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $cred['email'])->first();

        if (! $user || ! Hash::check($cred['password'], $user->password)) {
            ActivityLog::record('auth.failed', $cred['email'], ['reason' => 'wrong password']);

            return back()->withErrors(['email' => 'Wrong email or password'])->onlyInput('email');
        }
        if (! $user->is_active) {
            ActivityLog::record('auth.blocked', $user->email, ['reason' => 'account disabled'], $user);

            return back()->withErrors(['email' => 'This account is disabled. Ask a Super Admin.'])->onlyInput('email');
        }

        if ($user->hasTwoFactor()) {
            $request->session()->put('2fa', ['id' => $user->id, 'at' => time(), 'remember' => $request->boolean('remember', true)]);

            return redirect('/admin/2fa');
        }

        return $this->finish($request, $user, $request->boolean('remember', true));
    }

    public function challenge(Request $request)
    {
        if ($this->pending($request)) {
            return view('admin.two-factor');
        }
        // with a private sign-in address, a stranger opening /admin/2fa must not be pointed to it
        abort_if(self::customPath() !== '', 404);

        return redirect()->route('login');
    }

    public function verify(Request $request)
    {
        $p = $this->pending($request);
        if (! $p) {
            return redirect(self::loginUrl())->withErrors(['email' => 'Your sign-in timed out. Please start again.']);
        }
        $user = User::find($p['id']);
        $code = trim((string) $request->input('code'));
        $ok = false;
        $used = null;

        if ($user && $code !== '') {
            if (preg_match('/^\d{3}\s?\d{3}$/', $code)) {
                $ok = Totp::verify($user->two_factor_secret, $code, $user->id);
            } else {
                $codes = $user->two_factor_recovery ?? [];
                $norm = strtolower(str_replace(' ', '', $code));
                if (($i = array_search($norm, $codes, true)) !== false) {
                    unset($codes[$i]);
                    $user->forceFill(['two_factor_recovery' => array_values($codes)])->save();
                    $ok = true;
                    $used = 'recovery code';
                }
            }
        }
        if (! $ok) {
            ActivityLog::record('auth.2fa_failed', $user?->email, [], $user);

            return back()->withErrors(['code' => 'That code is not valid. Try the newest code from your app, or a recovery code.']);
        }
        $request->session()->forget('2fa');

        return $this->finish($request, $user, $p['remember'], $used);
    }

    public function logout(Request $request)
    {
        ActivityLog::record('auth.logout', auth()->user()?->email);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function finish(Request $request, User $user, bool $remember, ?string $via = null)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        ActivityLog::record('auth.login', $user->email, array_filter(['via' => $via, '2fa' => $user->hasTwoFactor() ? 'yes' : 'no']), $user);

        return redirect()->intended('/admin')->with($via ? ['ok' => 'You used a recovery code. Generate new ones in My account.'] : []);
    }

    /** A pending 2FA sign-in is valid for 5 minutes. */
    private function pending(Request $request): ?array
    {
        $p = $request->session()->get('2fa');

        return $p && (time() - $p['at']) < 300 ? $p : null;
    }
}
