<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\Request;

class RedirectsController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $rules = Redirect::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('from_path', 'like', "%$q%")->orWhere('to_url', 'like', "%$q%")->orWhere('note', 'like', "%$q%")))
            ->orderByDesc('id')->limit(500)->get();

        // existing live addresses, used to suggest a destination for a missing page
        $known = $this->knownUrls();
        $missing = NotFoundLog::orderByDesc('hits')->orderByDesc('last_seen_at')->limit(30)->get()
            ->reject(fn ($m) => isset(Redirect::map()[$m->path]))
            ->map(function ($m) use ($known) {
                $m->suggest = $this->suggest($m->path, $known);

                return $m;
            });

        return view('admin.redirects', [
            'rules' => $rules, 'missing' => $missing, 'q' => $q,
            'total' => Redirect::count(), 'hits' => (int) Redirect::sum('hits'),
        ]);
    }

    public function store(Request $request)
    {
        [$from, $to, $err] = $this->check($request);
        if ($err) {
            return back()->withErrors(['from_path' => $err])->withInput();
        }
        $rule = Redirect::create([
            'from_path' => $from, 'to_url' => $to, 'code' => (int) $request->input('code', 301),
            'note' => $request->input('note') ?: null, 'is_active' => true,
        ]);
        NotFoundLog::where('path', $from)->delete();
        ActivityLog::record('redirect.create', "$from → $to", ['type' => $rule->code]); // not "code": the log hides keys ending in "code"

        return redirect('/admin/redirects')->with('ok', "Redirect added: $from → $to");
    }

    public function update(Request $request, Redirect $redirect)
    {
        [$from, $to, $err] = $this->check($request, $redirect);
        if ($err) {
            return back()->withErrors(['from_path' => $err])->withInput();
        }
        $redirect->fill([
            'from_path' => $from, 'to_url' => $to, 'code' => (int) $request->input('code', 301),
            'note' => $request->input('note') ?: null, 'is_active' => $request->boolean('is_active'), 'auto' => false,
        ]);
        $diff = ActivityLog::changes($redirect, ['from_path', 'to_url', 'code', 'is_active', 'note']);
        if (isset($diff['code'])) {
            $diff['type'] = $diff['code']; // "code" would be masked as a secret in the log
            unset($diff['code']);
        }
        $redirect->save();
        if ($diff) {
            ActivityLog::record('redirect.update', "$from → $to", $diff);
        }

        return back()->with('ok', 'Redirect saved');
    }

    public function destroy(Redirect $redirect)
    {
        ActivityLog::record('redirect.delete', $redirect->from_path.' → '.$redirect->to_url);
        $redirect->delete();

        return back()->with('ok', 'Redirect deleted');
    }

    /** Forget a missing page (e.g. a bot probe) without making a redirect. */
    public function dismiss(NotFoundLog $missing)
    {
        $missing->delete();

        return back()->with('ok', 'Removed from the list');
    }

    public function clearMissing()
    {
        $n = NotFoundLog::query()->delete();
        ActivityLog::record('redirect.clear', "$n missing page(s) cleared");

        return back()->with('ok', "$n missing page(s) cleared");
    }

    /** @return array{0:string,1:string,2:?string} normalised from, destination, error */
    protected function check(Request $request, ?Redirect $self = null): array
    {
        $request->validate([
            'from_path' => 'required|string|max:190', 'to_url' => 'required|string|max:500',
            'code' => 'nullable|in:301,302', 'note' => 'nullable|string|max:190',
        ]);
        $from = Redirect::normalize($request->input('from_path'));
        $to = trim($request->input('to_url'));

        if ($from === '/') {
            return [$from, $to, 'The home page cannot be redirected — it would lock visitors out.'];
        }
        if (str_starts_with($from, '/admin')) {
            return [$from, $to, 'Admin addresses cannot be redirected.'];
        }
        if (preg_match('/[*?\s]/', $from)) {
            return [$from, $to, 'Use one exact address without spaces, "*" or "?" (query strings are ignored).'];
        }
        if (! preg_match('#^(/|https?://)#i', $to)) {
            return [$from, $to, 'The destination must start with "/" (a page on this site) or "https://" (another site).'];
        }
        if (preg_match('/[\s<>"\']/', $to) || str_starts_with($to, '//')) {
            return [$from, $to, 'The destination contains characters that are not allowed.'];
        }
        if (Redirect::normalize($to) === $from && str_starts_with($to, '/')) {
            return [$from, $to, 'The destination is the same page — that would loop forever.'];
        }
        if (Redirect::where('from_path', $from)->when($self, fn ($w) => $w->where('id', '!=', $self->id))->exists()) {
            return [$from, $to, "There is already a redirect for $from."];
        }
        // would the new rule create a loop with the existing ones?
        $map = Redirect::map();
        unset($map[$from]);
        $map[$from] = ['id' => 0, 'to' => $to, 'code' => 301];
        $r = Redirect::resolve($from, $map);
        if ($r && $r['loop']) {
            return [$from, $to, 'That would make a redirect loop with another rule.'];
        }

        return [$from, $to, null];
    }

    /** @return array<string,string> path => title of every live address on the site */
    protected function knownUrls(): array
    {
        $out = [];
        foreach (['/about', '/services', '/projects', '/case-studies', '/products', '/reviews', '/blog', '/courses', '/videos'] as $p) {
            $out[$p] = ltrim($p, '/');
        }
        foreach (['posts', 'courses'] as $res) {
            $tpl = config("cms.$res.url");
            foreach (config("cms.$res.model")::live()->get(['slug', 'title']) as $it) {
                $out[str_replace('{slug}', $it->slug, $tpl)] = $it->title;
            }
        }

        return $out;
    }

    protected function suggest(string $path, array $known): ?string
    {
        $best = null;
        $bestScore = 0;
        $tail = basename($path);
        foreach ($known as $url => $title) {
            similar_text($tail, basename($url), $pct);
            if ($pct > $bestScore) {
                [$best, $bestScore] = [$url, $pct];
            }
        }

        return $bestScore >= 55 ? $best : null;
    }
}
