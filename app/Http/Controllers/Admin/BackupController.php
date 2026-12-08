<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Services\BackupService;
use Illuminate\Http\Request;

/** Backup & restore. Super Admin only (any /admin/ path that is not listed in AdminAccess::MAP is). */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backup.index', [
            'backups' => BackupService::all(),
            'leads' => FormSubmission::count(), 'media' => Media::count(),
            'uploadMax' => ini_get('upload_max_filesize'),
        ]);
    }

    public function create(Request $request)
    {
        $name = BackupService::create($request->boolean('leads'), $request->boolean('media'), $request->boolean('secrets'));
        $gone = BackupService::prune(15);
        ActivityLog::record('backup.create', $name, ['leads' => $request->boolean('leads'), 'media' => $request->boolean('media'), 'with tokens' => $request->boolean('secrets')]);

        return redirect('/admin/backup')->with('ok', "Backup created: $name".($gone ? " ($gone old backup(s) removed)" : ''));
    }

    /** The same steps as php artisan deploy:finish — for after a deploy (Super Admin only). */
    public function finishDeploy()
    {
        $lines = \App\Services\Deploy::finish();
        ActivityLog::record('deploy.finish', 'Run after deploy (admin button)');

        return redirect('/admin/backup')->with('ok', implode('  ', $lines));
    }

    public function download(string $name)
    {
        $path = BackupService::path($name);
        ActivityLog::record('backup.download', $name);

        return response()->download($path, $name);
    }

    public function destroy(string $name)
    {
        @unlink(BackupService::path($name));
        ActivityLog::record('backup.delete', $name);

        return redirect('/admin/backup')->with('ok', 'Backup deleted');
    }

    /** A backup zip from another computer or site: keep it, then ask for confirmation before anything is replaced. */
    public function upload(Request $request)
    {
        $request->validate(['backup' => 'required|file|max:2097152'], ['backup.required' => 'Choose a backup .zip file.']);
        $f = $request->file('backup');
        if (strtolower($f->getClientOriginalExtension()) !== 'zip') {
            return back()->with('err', 'Only .zip backups can be uploaded.');
        }
        $name = 'uploaded-'.now()->format('Ymd-His').'.zip';
        $f->move(BackupService::dir(), $name);
        try {
            BackupService::inspect(BackupService::dir().'/'.$name);
        } catch (\InvalidArgumentException $e) {
            @unlink(BackupService::dir().'/'.$name);

            return back()->with('err', $e->getMessage());
        }
        ActivityLog::record('backup.upload', $name);

        return redirect('/admin/backup/restore/'.$name);
    }

    public function restoreForm(string $name)
    {
        $path = BackupService::path($name);
        try {
            $m = BackupService::inspect($path);
        } catch (\InvalidArgumentException $e) {
            return redirect('/admin/backup')->with('err', $e->getMessage());
        }

        return view('admin.backup.restore', ['name' => $name, 'm' => $m, 'size' => filesize($path)]);
    }

    public function restore(Request $request, string $name)
    {
        $path = BackupService::path($name);
        if (trim((string) $request->input('confirm')) !== 'RESTORE') {
            return back()->with('err', 'Type RESTORE (in capital letters) to confirm.');
        }
        set_time_limit(0);
        try {
            $r = BackupService::restore($path, $request->boolean('leads'), $request->boolean('files'));
        } catch (\Throwable $e) {
            report($e);

            return redirect('/admin/backup')->with('err', 'The restore failed and nothing was changed: '.\Illuminate\Support\Str::limit($e->getMessage(), 200));
        }
        ActivityLog::record('backup.restore', $name, ['tables' => $r['tables'], 'files' => $r['files'], 'safety copy' => $r['safety']]);

        return redirect('/admin/backup')->with('ok', 'Restored from '.$name.'. A copy of the site as it was just before is saved as '.$r['safety'].'.');
    }
}
