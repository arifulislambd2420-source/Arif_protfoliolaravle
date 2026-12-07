<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type', 'all');
        $q = trim((string) $request->query('q', ''));

        $all = Media::get(['id', 'url', 'type', 'size']);
        $usage = MediaService::usage($all);
        $unusedIds = collect($usage)->filter(fn ($u) => ! $u)->keys();

        $query = Media::search($q)->latest('id');
        if (in_array($type, ['photo', 'video', 'logo'], true)) {
            $query->where('type', $type);
        } elseif ($type === 'unused') {
            $query->whereIn('id', $unusedIds);
        }
        $items = $query->paginate(36)->withQueryString();

        return view('admin.media', [
            'items' => $items,
            'usage' => MediaService::usage($items->getCollection()),
            'type' => $type, 'q' => $q,
            'stats' => [
                'photo' => $all->where('type', 'photo')->count(),
                'video' => $all->where('type', 'video')->count(),
                'logo' => $all->where('type', 'logo')->count(),
                'unused' => $unusedIds->count(),
                'used' => $all->count() - $unusedIds->count(),
                'size' => $all->sum('size'),
                'total' => $all->count(),
            ],
        ]);
    }

    /** JSON for the picker modal. */
    public function list(Request $request)
    {
        $type = $request->query('type');
        $paged = Media::search(trim((string) $request->query('q', '')))
            ->when($type === 'image', fn ($q) => $q->whereIn('type', ['photo', 'logo']))
            ->when(in_array($type, ['photo', 'video', 'logo'], true), fn ($q) => $q->where('type', $type))
            ->latest('id')->paginate(30);

        return response()->json(['data' => $paged->getCollection()->map->toCard()->values(), 'next' => $paged->hasMorePages() ? $paged->currentPage() + 1 : null]);
    }

    public function upload(Request $request)
    {
        $request->validate(['files' => 'required|array|max:20', 'files.*' => 'file']);
        $done = [];
        $errors = [];
        foreach ($request->file('files') as $file) {
            try {
                $done[] = MediaService::upload($file, $request->boolean('as_logo') ? 'logo' : null)->toCard();
            } catch (\InvalidArgumentException $e) {
                $errors[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }
        if ($done) {
            ActivityLog::record('media.upload', count($done).' file(s)', ['files' => collect($done)->pluck('name')->take(10)->implode(', ')]);
        }
        if ($request->expectsJson()) {
            return response()->json(['uploaded' => $done, 'errors' => $errors], $done || ! $errors ? 200 : 422);
        }

        return back()->with($errors ? 'err' : 'ok', $errors ? implode(' · ', $errors) : count($done).' file(s) uploaded');
    }

    public function link(Request $request)
    {
        $d = $request->validate(['url' => 'required|string|max:1000', 'name' => 'nullable|string|max:120', 'type' => 'nullable|in:photo,video,logo']);
        try {
            $m = MediaService::addLink($d['url'], $d['name'] ?? null, $d['type'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return $request->expectsJson() ? response()->json(['error' => $e->getMessage()], 422) : back()->with('err', $e->getMessage());
        }

        ActivityLog::record('media.link', $m->name, ['url' => $m->url]);

        return $request->expectsJson() ? response()->json($m->toCard()) : back()->with('ok', 'Link added');
    }

    public function scan()
    {
        $n = MediaService::scan();
        ActivityLog::record('media.scan', "$n file(s) added");

        return back()->with('ok', $n ? "$n file(s) added from the uploads folder" : 'Nothing new found in the uploads folder');
    }

    public function update(Request $request, Media $media)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'alt' => 'nullable|string|max:255', 'type' => 'required|in:photo,video,logo']);
        $media->fill($d);
        $diff = ActivityLog::changes($media);
        $media->save();
        if ($diff) {
            ActivityLog::record('media.update', $media->name, $diff);
        }

        return $request->expectsJson() ? response()->json($media->toCard()) : back()->with('ok', 'Saved');
    }

    public function usageOf(Media $media)
    {
        return response()->json(MediaService::usage(collect([$media]))[$media->id] ?? []);
    }

    public function destroy(Request $request, Media $media)
    {
        ActivityLog::record('media.delete', $media->name, ['url' => $media->url]);
        MediaService::remove($media);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('ok', 'Deleted');
    }

    public function bulkDelete(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if ($request->boolean('unused')) {
            $all = Media::get(['id', 'url']);
            $ids = collect(MediaService::usage($all))->filter(fn ($u) => ! $u)->keys()->all();
        }
        $n = 0;
        foreach (Media::whereIn('id', $ids)->get() as $m) {
            MediaService::remove($m);
            $n++;
        }
        ActivityLog::record('media.delete', "$n file(s) (bulk)");

        return back()->with('ok', "$n item(s) deleted");
    }
}
