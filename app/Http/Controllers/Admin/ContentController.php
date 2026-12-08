<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContentRevision;
use App\Models\Redirect;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Blog posts, courses, videos and forms: list, editor, drafts, scheduling, drag order, history. */
class ContentController extends Controller
{
    protected function res(string $res): array
    {
        abort_unless($r = config("cms.$res"), 404);

        return $r + ['key' => $res];
    }

    /** Columns saved in a revision. */
    protected function tracked(array $r): array
    {
        return array_merge(array_keys($r['fields']), ['is_published'], $r['schedule'] ? ['publish_at'] : []);
    }

    protected function applyStatus($q, string $status, array $r)
    {
        return match ($status) {
            'published' => $r['schedule'] ? $q->live() : $q->where('is_published', true),
            'scheduled' => $r['schedule'] ? $q->scheduled() : $q->whereRaw('1=0'),
            'draft' => $q->where('is_published', false),
            default => $q,
        };
    }

    // ---------- list ----------
    public function index(Request $request, string $res)
    {
        $r = $this->res($res);
        $model = $r['model'];
        $status = in_array($request->query('status'), ['published', 'scheduled', 'draft'], true) ? $request->query('status') : 'all';
        $term = trim((string) $request->query('q', ''));

        $counts = [
            'all' => $model::count(),
            'published' => $this->applyStatus($model::query(), 'published', $r)->count(),
            'scheduled' => $r['schedule'] ? $model::scheduled()->count() : 0,
            'draft' => $model::where('is_published', false)->count(),
        ];

        $q = $this->applyStatus($model::query(), $status, $r)->orderBy('sort')->orderByDesc('id');
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where(fn ($w) => $w->where($r['title'], 'like', $like)->orWhere('slug', 'like', $like));
        }

        return view('admin.content.index', [
            'r' => $r, 'items' => $q->limit(500)->get(), 'counts' => $counts, 'status' => $status, 'term' => $term,
            'sortable' => $status === 'all' && $term === '',
        ]);
    }


    /** Course modules → lessons (video / document / text / link). Files are stored in public storage. */
    protected function cleanCurriculum(Request $request, string $name): array
    {
        $okExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'txt', 'csv', 'png', 'jpg', 'jpeg', 'webp', 'mp3', 'mp4'];
        $out = [];
        foreach ((array) $request->input($name, []) as $mi => $m) {
            $lessons = [];
            foreach ((array) ($m['lessons'] ?? []) as $li => $l) {
                $title = trim((string) ($l['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $type = in_array($l['type'] ?? '', ['video', 'document', 'text', 'link'], true) ? $l['type'] : 'video';
                $url = trim((string) ($l['url'] ?? ''));
                $file = $request->file("lesson_file.$mi.$li");
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    if (! in_array($ext, $okExt, true) || $file->getSize() > 25 * 1024 * 1024) {
                        throw \Illuminate\Validation\ValidationException::withMessages([$name => '“'.$title.'”: use PDF, Word, Excel, PowerPoint, ZIP, TXT, an image, MP3 or MP4 up to 25 MB.']);
                    }
                    $stored = $file->storeAs('course-files', Str::lower(Str::random(6)).'-'.(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file').'.'.$ext, 'public');
                    $url = '/storage/'.$stored;
                }
                if ($url !== '' && ! preg_match('~^(https?://|/)~i', $url)) {
                    $url = ''; // never keep javascript: or other odd schemes
                }
                $lessons[] = [
                    'title' => mb_substr($title, 0, 190), 'type' => $type, 'url' => mb_substr($url, 0, 500),
                    'body' => mb_substr(trim((string) ($l['body'] ?? '')), 0, 20000), 'duration' => mb_substr(trim((string) ($l['duration'] ?? '')), 0, 20),
                    'free' => ! empty($l['free']),
                ];
            }
            $mt = trim((string) ($m['title'] ?? ''));
            if ($mt === '' && ! $lessons) {
                continue;
            }
            $out[] = ['title' => mb_substr($mt ?: 'Module '.(count($out) + 1), 0, 190), 'description' => mb_substr(trim((string) ($m['description'] ?? '')), 0, 500), 'lessons' => $lessons];
        }

        return $out;
    }
    // ---------- editor ----------
    public function edit(string $res, $id = null)
    {
        $r = $this->res($res);
        $item = $id ? $r['model']::findOrFail($id) : new $r['model'];

        return view('admin.content.edit', [
            'r' => $r, 'item' => $item,
            'revisions' => $item->exists ? ContentRevision::where('type', $res)->where('item_id', $item->id)->orderByDesc('id')->limit(10)->get() : collect(),
        ]);
    }

    public function save(Request $request, string $res, $id = null)
    {
        $r = $this->res($res);
        $item = $id ? $r['model']::findOrFail($id) : new $r['model'];
        $isNew = ! $item->exists;
        $titleCol = $r['title'];

        $request->validate([
            $titleCol => 'required|string|max:255',
            'status' => 'nullable|in:draft,published,scheduled',
            'publish_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:255',
        ], [$titleCol.'.required' => 'Please give it a title.']);

        // work out the publish state
        $status = $request->input('status', $isNew ? 'draft' : $this->stateOf($item, $r));
        $publishAt = null;
        if ($status === 'scheduled') {
            if (! $r['schedule'] || ! $request->filled('publish_at')) {
                return back()->withErrors(['publish_at' => 'Pick the date and time to publish.'])->withInput();
            }
            $publishAt = Carbon::parse($request->input('publish_at'), config('app.timezone'));
            if ($publishAt->isPast()) {
                return back()->withErrors(['publish_at' => 'That time has already passed. Pick a future time, or choose Published.'])->withInput();
            }
        }
        $oldStatus = $isNew ? null : $this->stateOf($item, $r);
        if (! $isNew) {
            ContentRevision::snapshot($res, $item, $this->tracked($r));
        }

        foreach ($r['fields'] as $name => $type) {
            if ($type === 'image') {
                if ($request->hasFile($name)) {
                    try {
                        $item->$name = MediaService::upload($request->file($name))->url;
                    } catch (\InvalidArgumentException $e) {
                        return back()->withErrors([$name => $e->getMessage()])->withInput();
                    }
                } elseif ($request->has($name.'_url')) {
                    $item->$name = $request->input($name.'_url');
                }
            } elseif ($type === 'fields') {
                $item->$name = collect($request->input($name, []))->filter(fn ($f) => ! empty($f['label']))->map(fn ($f) => [
                    'label' => $f['label'], 'name' => Str::snake($f['name'] ?: $f['label']), 'type' => $f['type'] ?? 'text',
                    'required' => ! empty($f['required']), 'options' => $f['options'] ?? '', 'placeholder' => $f['placeholder'] ?? '',
                ])->values()->all();
            } elseif ($type === 'curriculum') {
                $item->$name = $this->cleanCurriculum($request, $name);
            } elseif ($type === 'number') {
                $item->$name = $name === 'rating' ? max(1, min(5, (int) ($request->input($name) ?: 5))) : (int) $request->input($name);
            } elseif ($type === 'bool') {
                $item->$name = $request->boolean($name);
            } elseif (in_array($name, ['category', 'tags', 'price', 'sale_price', 'client', 'role', 'link_label'], true)) {
                $item->$name = mb_substr(trim((string) $request->input($name)), 0, 300) ?: null;
            } elseif ($name === 'link_url') {
                $u = trim((string) $request->input($name));
                $item->$name = preg_match('~^(https?://|/|tel:|mailto:)~i', $u) ? mb_substr($u, 0, 500) : null; // never keep javascript: links
            } elseif ($name !== 'slug') {
                $item->$name = $request->input($name);
            }
        }
        $item->is_published = $status !== 'draft';
        if ($r['schedule']) {
            $item->publish_at = $publishAt;
        }
        $oldSlug = $isNew ? null : $item->slug;
        if (array_key_exists('slug', $r['fields'])) {
            $item->slug = $this->uniqueSlug($r['model'], (string) ($request->input('slug') ?: $item->$titleCol), $item);
        }

        $diff = $isNew ? [] : ActivityLog::changes($item, array_diff(array_keys($r['fields']), ['sort']));
        $item->save();

        // a live page changed address → keep the old link working
        if ($oldSlug && $oldStatus === 'published' && $item->slug !== $oldSlug) {
            $this->keepOldAddress($r, $oldSlug, $item->slug);
        }

        $newStatus = $item->is_published ? ($r['schedule'] && $item->publish_at?->isFuture() ? 'scheduled' : 'published') : 'draft';
        if ($oldStatus !== null && $oldStatus !== $newStatus) {
            $diff['status'] = ['old' => $oldStatus, 'new' => $newStatus.($newStatus === 'scheduled' ? ' for '.$item->publish_at->format('d M Y H:i') : '')];
        }
        if ($isNew || $diff) {
            ActivityLog::record(($res === 'forms' ? 'form' : 'content').($isNew ? '.create' : '.update'), $r['label'].': '.$item->$titleCol, $isNew ? ['type' => $res, 'status' => $newStatus] : $diff);
        }

        $msg = match ($newStatus) {
            'published' => $isNew || $oldStatus !== 'published' ? 'Published.' : 'Saved.',
            'scheduled' => 'Scheduled for '.$item->publish_at->format('d M Y, H:i').'.',
            default => 'Saved as draft.',
        };

        return ($request->boolean('_stay') ? redirect("/admin/$res/{$item->id}/edit") : redirect("/admin/$res"))->with('ok', $msg);
    }

    /** Old public address → new one (301), and no rule may point at the old address or away from the new one. */
    protected function keepOldAddress(array $r, string $old, string $new): void
    {
        $tpl = $r['url'] ?? null;
        if (! $tpl || ! str_contains($tpl, '{slug}')) {
            return;
        }
        $oldUrl = str_replace('{slug}', $old, $tpl);
        $newUrl = str_replace('{slug}', $new, $tpl);
        $from = Redirect::normalize($oldUrl);

        Redirect::where('from_path', Redirect::normalize($newUrl))->get()->each->delete(); // the new address is a real page again
        Redirect::where('to_url', $oldUrl)->get()->each(fn ($x) => $x->update(['to_url' => $newUrl])); // no chains
        Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $newUrl, 'code' => 301, 'is_active' => true, 'auto' => true, 'note' => 'Address changed']);
        ActivityLog::record('redirect.create', "$from → $newUrl", ['automatic' => 'the address of a live page changed']);
    }

    /** draft | scheduled | published — forms have no schedule, so they are only draft or published. */
    protected function stateOf($item, array $r): string
    {
        if (! $item->is_published) {
            return 'draft';
        }

        return $r['schedule'] && $item->publish_at?->isFuture() ? 'scheduled' : 'published';
    }

    protected function uniqueSlug(string $model, string $source, $item): string
    {
        $base = Str::slug($source) ?: Str::lower(Str::random(6));
        $slug = $base;
        $n = 2;
        while ($model::where('slug', $slug)->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    // ---------- actions ----------
    public function destroy(string $res, $id)
    {
        $r = $this->res($res);
        $item = $r['model']::findOrFail($id);
        ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.delete', $r['label'].': '.$item->{$r['title']});
        $item->delete();

        return back()->with('ok', 'Deleted.');
    }

    public function duplicate(string $res, $id)
    {
        $r = $this->res($res);
        $item = $r['model']::findOrFail($id);
        $copy = $item->replicate();
        $copy->{$r['title']} = $item->{$r['title']}.' (copy)';
        $copy->is_published = false;
        if ($r['schedule']) {
            $copy->publish_at = null;
        }
        if (array_key_exists('slug', $r['fields'])) {
            $copy->slug = $this->uniqueSlug($r['model'], $item->slug.'-copy', $copy);
        }
        $copy->sort = ($item->sort ?? 0) + 1;
        $copy->save();
        ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.create', $r['label'].': '.$copy->{$r['title']}, ['copied from' => $item->{$r['title']}]);

        return redirect("/admin/$res/{$copy->id}/edit")->with('ok', 'Copied. This one is a draft.');
    }

    public function bulk(Request $request, string $res)
    {
        $r = $this->res($res);
        $d = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'action' => 'required|in:publish,unpublish,delete,home_on,home_off']);
        $q = $r['model']::whereIn('id', $d['ids']);
        $n = $q->count();
        if (str_starts_with($d['action'], 'home_')) {
            abort_unless(isset($r['fields']['show_home']), 404);
            $q->update(['show_home' => $d['action'] === 'home_on']);
            ActivityLog::record('content.update', "$n {$r['label']} (bulk)", ['show on home page' => ['old' => '—', 'new' => $d['action'] === 'home_on' ? 'yes' : 'no']]);

            return back()->with('ok', $n.' item(s) '.($d['action'] === 'home_on' ? 'will show on the home page.' : 'removed from the home page.'));
        }
        if ($d['action'] === 'delete') {
            ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.delete', "$n {$r['label']} (bulk)");
            $q->delete();
        } else {
            $upd = ['is_published' => $d['action'] === 'publish'];
            if ($r['schedule']) {
                $upd['publish_at'] = null;
            }
            $q->update($upd);
            ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.update', "$n {$r['label']} (bulk)", ['status' => ['old' => '—', 'new' => $d['action'] === 'publish' ? 'published' : 'draft']]);
        }

        return back()->with('ok', $n.' item(s) '.['publish' => 'published', 'unpublish' => 'moved to drafts', 'delete' => 'deleted'][$d['action']].'.');
    }

    /** Drag & drop order: the ids arrive in their new order. */
    public function reorder(Request $request, string $res)
    {
        $r = $this->res($res);
        $ids = array_values(array_filter((array) $request->input('ids', []), 'is_numeric'));
        foreach ($ids as $i => $id) {
            $r['model']::whereKey($id)->update(['sort' => ($i + 1) * 10]);
        }
        ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.update', $r['label'].': new order', ['items' => count($ids)]);

        return response()->json(['ok' => true]);
    }

    public function restore(string $res, $id, ContentRevision $rev)
    {
        $r = $this->res($res);
        abort_unless($rev->type === $res && (int) $rev->item_id === (int) $id, 404);
        $item = $r['model']::findOrFail($id);
        ContentRevision::snapshot($res, $item, $this->tracked($r)); // so the restore itself can be undone
        foreach ($rev->data as $col => $val) {
            if (($r['fields'][$col] ?? null) === 'fields' && is_string($val)) {
                $val = json_decode($val, true);
            }
            if ($col === 'slug' && $val !== $item->slug) {
                $val = $this->uniqueSlug($r['model'], (string) $val, $item);
            }
            $item->setAttribute($col, $val);
        }
        $item->save();
        ActivityLog::record(($res === 'forms' ? 'form' : 'content').'.update', $r['label'].': '.$item->{$r['title']}, ['restored version from' => $rev->created_at->format('d M Y H:i')]);

        return redirect("/admin/$res/$id/edit")->with('ok', 'Restored the version from '.$rev->created_at->format('d M, H:i').'.');
    }
}
