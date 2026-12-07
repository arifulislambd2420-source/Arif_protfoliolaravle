<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /** Human wording for log actions. Unknown actions fall back to the raw key. */
    public const LABELS = [
        'auth.login' => 'Signed in', 'auth.logout' => 'Signed out', 'auth.failed' => 'Failed sign-in', 'auth.blocked' => 'Blocked sign-in (disabled account)',
        'auth.2fa_failed' => 'Wrong 2-step code',
        'account.profile' => 'Changed own profile', 'account.password' => 'Changed own password',
        'account.2fa_on' => 'Turned on 2-step verification', 'account.2fa_off' => 'Turned off 2-step verification', 'account.2fa_codes' => 'Made new recovery codes',
        'admin.create' => 'Added an admin', 'admin.update' => 'Edited an admin', 'admin.delete' => 'Deleted an admin', 'admin.2fa_reset' => 'Reset an admin’s 2-step',
        'lead.status' => 'Changed lead status', 'lead.note' => 'Added a lead note', 'lead.assign' => 'Assigned a lead', 'lead.follow_up' => 'Set a follow-up',
        'lead.delete' => 'Deleted lead(s)', 'lead.bulk' => 'Bulk action on leads', 'lead.export' => 'Exported leads', 'lead.spam' => 'Marked as spam', 'lead.restore' => 'Restored from spam',
        'inbox.settings' => 'Changed inbox settings', 'blocklist.add' => 'Added to blocklist', 'blocklist.remove' => 'Removed from blocklist',
        'content.create' => 'Created content', 'content.update' => 'Edited content', 'content.delete' => 'Deleted content',
        'settings.update' => 'Changed settings', 'editor.save' => 'Saved in visual editor', 'text.update' => 'Edited page text', 'text.reset' => 'Reset page text',
        'media.upload' => 'Uploaded media', 'media.delete' => 'Deleted media', 'media.update' => 'Edited media', 'media.link' => 'Added media link', 'media.scan' => 'Scanned uploads folder',
        'form.create' => 'Created a form', 'form.update' => 'Edited a form', 'form.delete' => 'Deleted a form',
        'editor.restore' => 'Restored an older design version',
        'redirect.create' => 'Added a redirect', 'redirect.update' => 'Edited a redirect', 'redirect.delete' => 'Deleted a redirect', 'redirect.clear' => 'Cleared the missing-pages list',
        'tracking.test' => 'Sent a tracking test',
        'backup.create' => 'Made a backup', 'backup.download' => 'Downloaded a backup', 'backup.delete' => 'Deleted a backup', 'backup.upload' => 'Uploaded a backup file', 'backup.restore' => 'Restored the site from a backup',
        'import.run' => 'Imported from a file',
    ];

    public const GROUPS = [
        'auth' => 'Sign-ins', 'account' => 'Own account', 'admin' => 'Admins', 'lead' => 'Leads', 'inbox' => 'Inbox settings', 'blocklist' => 'Blocklist',
        'content' => 'Content', 'settings' => 'Settings', 'editor' => 'Visual editor', 'text' => 'Page texts', 'media' => 'Media', 'form' => 'Forms',
        'redirect' => 'Redirects', 'tracking' => 'Tracking', 'backup' => 'Backup & restore', 'import' => 'Import',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action));
    }

    public function index(Request $request)
    {
        $q = ActivityLog::query()->latest('id');
        if ($u = $request->input('user')) {
            $q->where('user_id', $u);
        }
        if ($g = $request->input('group')) {
            $q->where('action', 'like', $g.'.%');
        }
        if ($from = $request->input('from')) {
            $q->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to = $request->input('to')) {
            $q->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($term = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('subject', 'like', "%$term%")->orWhere('action', 'like', "%$term%")->orWhere('ip', 'like', "%$term%")->orWhere('user_name', 'like', "%$term%"));
        }

        return view('admin.activity', [
            'items' => $q->paginate(40)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'groups' => self::GROUPS,
            'f' => $request->only('user', 'group', 'from', 'to', 'q'),
        ]);
    }
}
