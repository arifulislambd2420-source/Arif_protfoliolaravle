<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Services\MediaService;
use App\Support\Cms;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $start = now()->subDays(29)->startOfDay();
        $perDay = FormSubmission::active()->where('created_at', '>=', $start)->get(['created_at'])
            ->groupBy(fn ($s) => $s->created_at->format('Y-m-d'))->map->count();
        $series = collect(range(29, 0))->map(function ($i) use ($perDay) {
            $d = now()->subDays($i)->startOfDay();

            return ['date' => $d, 'count' => $perDay[$d->format('Y-m-d')] ?? 0];
        });
        $total = $series->sum('count');
        $prev = FormSubmission::active()->where('created_at', '>=', now()->subDays(59)->startOfDay())->where('created_at', '<', $start)->count();
        $today = $series->last()['count'];

        $byForm = Form::withCount(['submissions' => fn ($q) => $q->active()->where('created_at', '>=', $start)])->get()
            ->sortByDesc('submissions_count')->values();

        // lead pipeline (only computed for roles that may see leads)
        $leads = null;
        if (auth()->user()->allows('leads')) {
            $window = FormSubmission::where('created_at', '>=', $start);
            $byStatus = (clone $window)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
            $responded = (clone $window)->active()->whereNotNull('contacted_at')->get(['created_at', 'contacted_at']);
            $leads = [
                'funnel' => collect(FormSubmission::STAGES)->map(fn ($m, $k) => ['label' => $m['label'], 'count' => (int) ($byStatus[$k] ?? 0)])->values(),
                'spam' => (int) ($byStatus['spam'] ?? 0),
                'unseen' => FormSubmission::where('status', 'new')->whereNull('seen_at')->count(),
                'due' => FormSubmission::active()->whereNotIn('status', ['converted', 'closed', 'unqualified'])->where('follow_up_at', '<=', now())->orderBy('follow_up_at')->limit(5)->get(),
                'sources' => (clone $window)->active()->selectRaw("coalesce(source,'unknown') s, count(*) c")->groupBy('s')->orderByDesc('c')->limit(5)->pluck('c', 's'),
                'response' => $responded->count() ? (int) round($responded->avg(fn ($l) => $l->created_at->diffInMinutes($l->contacted_at))) : null,
                'converted' => (int) ($byStatus['converted'] ?? 0),
            ];
        }

        $content = collect(['services' => 'Services', 'projects' => 'Projects', 'cases' => 'Case studies', 'reviews' => 'Reviews', 'products' => 'Products', 'posts' => 'Blog posts', 'courses' => 'Courses', 'videos' => 'Videos'])->map(fn ($label, $k) => [
            'label' => $label, 'published' => config("cms.$k.model")::live()->count(),
            'drafts' => config("cms.$k.model")::draft()->count(), 'scheduled' => config("cms.$k.model")::scheduled()->count(), 'href' => "/admin/$k",
        ]);
        $drafts = $content->sum('drafts');

        $media = Media::get(['id', 'url', 'size']);
        $unused = collect(MediaService::usage($media))->filter(fn ($u) => ! $u)->count();

        $health = [];
        $add = function ($level, $text, $href = null) use (&$health) {
            $health[] = compact('level', 'text', 'href');
        };
        if (setting('seo_noindex')) {
            $add('warn', 'Search engines are told to ignore the whole site — turn this off before launch', '/admin/settings?tab=seo');
        }
        setting('site_name') ? $add('ok', 'Site name is set') : $add('warn', 'Add your site name', '/admin/settings?tab=general');
        setting('site_description') ? $add('ok', 'Meta description is set') : $add('warn', 'Add a site description for Google', '/admin/settings?tab=general');
        setting('favicon') ? $add('ok', 'Favicon is set') : $add('warn', 'Upload a favicon', '/admin/settings?tab=general');
        (setting('meta_pixel_id') || setting('ga4_id') || setting('gtm_id')) ? $add('ok', 'Tracking is connected') : $add('warn', 'No tracking connected (Pixel / GA4 / GTM)', '/admin/settings?tab=tracking');
        if (setting('meta_pixel_id') && ! setting('meta_capi_token')) {
            $add('warn', 'Meta Pixel is set but the Conversions API token is missing', '/admin/settings?tab=tracking');
        }
        Form::where('is_published', true)->exists() ? $add('ok', 'A published form is ready to collect leads') : $add('warn', 'No published form yet', '/admin/forms');
        if ($drafts) {
            $add('info', "$drafts draft item(s) are not published", '/admin/posts');
        }
        if ($unused) {
            $add('info', "$unused unused file(s) in the media library", '/admin/media?type=unused');
        }
        if (\Illuminate\Support\Facades\Hash::check('change-me-now', (string) auth()->user()->password)) {
            $add('warn', 'The admin password is still the default â€” change it', null);
        }
        if (! auth()->user()->hasTwoFactor()) {
            $add('warn', 'Turn on two-step verification for your account', '/admin/account#2fa');
        }
        if (auth()->user()->allows('inbox_settings') && ! setting('notify_email') && ! setting('notify_webhook')) {
            $add('info', 'Set up email or webhook alerts for new leads', '/admin/inbox-settings');
        }
        if (config('app.debug')) {
            $add('info', 'Debug mode is ON â€” turn APP_DEBUG off before going live', null);
        }

        return view('admin.dashboard', [
            'series' => $series, 'total' => $total, 'prev' => $prev, 'today' => $today, 'byForm' => $byForm,
            'content' => $content, 'media' => ['count' => $media->count(), 'size' => $media->sum('size'), 'unused' => $unused],
            'health' => $health,
            'leads' => $leads,
            'latest' => $leads ? FormSubmission::active()->with('form')->latest()->take(8)->get() : collect(),
            'edits' => Content::orderByDesc('updated_at')->take(6)->get(),
        ]);
    }

    /** Command palette search (Ctrl+K). */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $out = [];
        $me = $request->user();
        if ($me->allows('leads')) {
            foreach (FormSubmission::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))->latest('id')->limit(5)->get() as $l) {
                $out[] = ['group' => 'Leads', 'title' => $l->displayName().($l->email ? ' Â· '.$l->email : ''), 'href' => '/admin/leads/'.$l->id];
            }
        }
        foreach (['services' => 'title', 'projects' => 'title', 'cases' => 'title', 'reviews' => 'title', 'products' => 'title', 'posts' => 'title', 'courses' => 'title', 'videos' => 'title', 'forms' => 'name'] as $res => $col) {
            if (! \App\Http\Middleware\AdminAccess::permits($me, "admin/$res")) {
                continue;
            }
            foreach (config("cms.$res.model")::where($col, 'like', $like)->limit(5)->get() as $it) {
                $out[] = ['group' => config("cms.$res.label"), 'title' => $it->$col, 'href' => "/admin/$res/{$it->id}/edit"];
            }
        }
        if ($me->allows('media')) {
            foreach (Media::search($q)->limit(5)->get() as $m) {
                $out[] = ['group' => 'Media', 'title' => $m->name, 'href' => '/admin/media?q='.urlencode($m->name)];
            }
        }
        if ($me->allows('editor')) {
            foreach (Content::where('value', 'like', $like)->limit(5)->get() as $c) {
                $out[] = ['group' => 'Page text', 'title' => \Illuminate\Support\Str::limit(strip_tags((string) $c->value), 70), 'href' => '/admin/contents'];
            }
        }

        return response()->json($out);
    }

    // ---------- inline editing ----------
    public function inline(Request $request)
    {
        $d = $request->validate(['key' => 'required|string|max:120', 'value' => 'nullable|string|max:200000']);
        $old = Cms::get($d['key'], '');
        Cms::put($d['key'], $d['value']);
        if ((string) $old !== (string) $d['value']) {
            ActivityLog::record('text.update', $d['key'], ['text' => ['old' => $old, 'new' => $d['value']]]);
        }

        return response()->json(['ok' => true]);
    }

    public function inlineImage(Request $request)
    {
        $request->validate(['key' => 'required|string|max:120', 'file' => 'required|file']);
        try {
            $url = MediaService::upload($request->file('file'))->url;
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        Cms::put($request->key, $url);
        ActivityLog::record('text.update', $request->key, ['image' => $url]);

        return response()->json(['ok' => true, 'url' => $url]);
    }

    public function contents()
    {
        return view('admin.contents', ['items' => Content::orderBy('key')->paginate(50)]);
    }

    public function resetContent(Content $content)
    {
        ActivityLog::record('text.reset', $content->key);
        $content->delete();
        Cms::flush();

        return back()->with('ok', 'Reset to design default');
    }

    // ---------- submissions ----------
    public function submissions(Form $form)
    {
        return view('admin.submissions', ['form' => $form, 'items' => $form->submissions()->latest()->paginate(50)]);
    }

    public function export(Form $form)
    {
        $cols = collect($form->fields)->pluck('name');

        return response()->streamDownload(function () use ($form, $cols) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [...$cols, 'date', 'ip', 'page']);
            foreach ($form->submissions()->cursor() as $s) {
                fputcsv($out, [...$cols->map(fn ($c) => is_array($s->data[$c] ?? '') ? implode(', ', $s->data[$c]) : ($s->data[$c] ?? '')), $s->created_at, $s->ip, $s->page_url]);
            }
            fclose($out);
        }, $form->slug.'-submissions.csv');
    }
}
