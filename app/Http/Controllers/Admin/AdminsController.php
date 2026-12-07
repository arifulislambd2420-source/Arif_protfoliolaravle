<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminsController extends Controller
{
    public function index()
    {
        return view('admin.admins.index', ['users' => User::orderBy('id')->get(), 'roles' => config('permissions.roles')]);
    }

    public function create()
    {
        return view('admin.admins.form', ['u' => new User(['role' => 'editor', 'is_active' => true]), 'roles' => config('permissions.roles'), 'abilities' => config('permissions.abilities')]);
    }

    public function edit(User $user)
    {
        return view('admin.admins.form', ['u' => $user, 'roles' => config('permissions.roles'), 'abilities' => config('permissions.abilities')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:users,email',
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))],
            'password' => 'required|string|min:10',
        ], ['password.min' => 'Use at least 10 characters.']);
        $user = User::create($data + ['is_active' => true]);
        ActivityLog::record('admin.create', $user->email, ['role' => $user->role]);

        return redirect('/admin/admins')->with('ok', "Admin {$user->name} created.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))],
            'password' => 'nullable|string|min:10',
        ], ['password.min' => 'Use at least 10 characters.']);
        $data['is_active'] = $request->boolean('is_active');
        if (blank($data['password'])) {
            unset($data['password']);
        }
        if ($this->wouldLoseLastSuper($user, $data['role'], $data['is_active'])) {
            return back()->withErrors(['role' => 'There must be at least one active Super Admin.'])->withInput();
        }
        if ($user->id === $request->user()->id && (! $data['is_active'] || $data['role'] !== $user->role)) {
            return back()->withErrors(['role' => "You can't change your own role or disable yourself."])->withInput();
        }
        $user->fill($data);
        $diff = ActivityLog::changes($user);
        $user->save();
        if ($diff) {
            ActivityLog::record('admin.update', $user->email, $diff);
        }

        return redirect('/admin/admins')->with('ok', 'Admin saved.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('err', "You can't delete yourself.");
        }
        if ($this->wouldLoseLastSuper($user, null, false)) {
            return back()->with('err', 'There must be at least one active Super Admin.');
        }
        ActivityLog::record('admin.delete', $user->email, ['role' => $user->role]);
        $user->delete();

        return redirect('/admin/admins')->with('ok', 'Admin deleted.');
    }

    public function reset2fa(User $user)
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('admin.2fa_reset', $user->email);

        return back()->with('ok', "Two-step verification reset for {$user->name}.");
    }

    /** True if this change would leave no active Super Admin. */
    private function wouldLoseLastSuper(User $user, ?string $newRole, bool $active): bool
    {
        if (! $user->isSuper() || ! $user->is_active) {
            return false;
        }
        if ($newRole === 'super_admin' && $active) {
            return false;
        }

        return User::where('role', 'super_admin')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist();
    }
}
