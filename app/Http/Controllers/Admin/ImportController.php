<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Form;
use App\Services\ImportService as I;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Import from an old site's CSV/JSON export. Super Admin only (any /admin/ path that is not in AdminAccess::MAP is). */
class ImportController extends Controller
{
    protected function dir(): string
    {
        $d = storage_path('app/imports');
        if (! is_dir($d)) {
            mkdir($d, 0775, true);
        }

        return $d;
    }

    /** Parsed uploads wait here between "check" and "import"; old ones are swept away. */
    protected function file(string $token): ?string
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $f = $this->dir().'/'.$token.'.json';

        return is_file($f) ? $f : null;
    }

    protected function sweep(): void
    {
        foreach (glob($this->dir().'/*.json') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }

    public function index()
    {
        return view('admin.import.index', ['types' => I::TYPES, 'max' => ini_get('upload_max_filesize')]);
    }

    public function sample(string $type)
    {
        abort_unless(isset(I::TYPES[$type]), 404);

        return response(I::sample($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sample-'.$type.'.csv"',
        ]);
    }

    /** Step 1: read the file, show the first rows, let the admin match columns. */
    public function check(Request $request)
    {
        $request->validate([
            'type' => 'required|in:'.implode(',', array_keys(I::TYPES)),
            'file' => 'required|file|max:10240',
        ], ['file.required' => 'Choose a .csv or .json file.', 'file.max' => 'The file is bigger than 10 MB.']);
        $f = $request->file('file');
        if (! in_array(strtolower($f->getClientOriginalExtension()), ['csv', 'json', 'txt', 'tsv'], true)) {
            return back()->with('err', 'Use a .csv or .json file.')->withInput();
        }

        try {
            $parsed = I::parse($f->getRealPath(), $f->getClientOriginalName());
        } catch (InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage())->withInput();
        }

        $this->sweep();
        $token = bin2hex(random_bytes(16));
        file_put_contents($this->dir().'/'.$token.'.json', json_encode([
            'type' => $request->input('type'), 'name' => $f->getClientOriginalName(), 'headers' => $parsed['headers'], 'rows' => $parsed['rows'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return view('admin.import.map', [
            'token' => $token, 'type' => $request->input('type'), 'def' => I::TYPES[$request->input('type')],
            'name' => $f->getClientOriginalName(), 'headers' => $parsed['headers'], 'rows' => $parsed['rows'],
            'map' => I::autoMap($request->input('type'), $parsed['headers']),
            'forms' => Form::orderBy('sort')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    /** Step 2: do it. */
    public function run(Request $request)
    {
        $path = $this->file((string) $request->input('token'));
        if (! $path) {
            return redirect('/admin/import')->with('err', 'That upload has expired. Please upload the file again.');
        }
        $saved = json_decode((string) file_get_contents($path), true);
        $type = $saved['type'] ?? '';
        abort_unless(isset(I::TYPES[$type]), 404);

        $map = [];
        foreach (I::TYPES[$type]['fields'] as $field => [, $required]) {
            $col = (string) $request->input("map.$field", '');
            if ($col !== '' && in_array($col, $saved['headers'], true)) {
                $map[$field] = $col;
            } elseif ($required) {
                return back()->with('err', 'Choose which column holds the "'.I::TYPES[$type]['fields'][$field][0].'".')->withInput();
            }
        }
        if ($type === 'leads' && ! array_intersect_key($map, array_flip(['name', 'email', 'phone']))) {
            return back()->with('err', 'Match at least one of Name, Email or Phone so leads can be told apart.')->withInput();
        }

        try {
            $res = I::run($type, $saved['rows'], $map, [
                'status' => $request->input('status', 'draft'),
                'skip_existing' => $request->boolean('skip_existing'),
                'form_id' => (int) $request->input('form_id'),
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage())->withInput();
        }
        @unlink($path);

        ActivityLog::record('import.run', I::TYPES[$type]['label'].' from '.Str::limit($saved['name'] ?? 'file', 60), [
            'rows' => $res['total'], 'created' => $res['created'], 'skipped' => $res['skipped'], 'failed' => $res['failed'],
        ]);

        return redirect('/admin/import')->with('ok', 'Import finished.')->with('result', $res + ['type' => $type, 'label' => I::TYPES[$type]['label'], 'file' => $saved['name'] ?? '', 'draft' => ($request->input('status', 'draft') === 'draft' && $type !== 'leads')]);
    }
}
