<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlocklistEntry;
use App\Models\Form;
use App\Models\FormSubmission as Lead;
use App\Models\LeadNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LeadsController extends Controller
{
    private const FILTERS = ['status', 'form', 'q', 'source', 'assigned', 'from', 'to', 'due'];

    // ---------- list / board ----------
    public function index(Request $request)
    {
        $view = $request->query('view') === 'board' ? 'board' : 'list';
        $status = $request->query('status', '');

        $base = $this->filtered($request, false);          // everything except the status filter
        $counts = (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $active = $counts->except('spam')->sum();

        $q = $this->filtered($request, true);
        if ($view === 'board') {
            $cols = [];
            foreach (Lead::STAGES as $key => $meta) {
                $cols[$key] = (clone $q)->where('status', $key)->latest('id')->limit(60)->get();
            }
            $items = null;
        } else {
            $items = $q->latest('id')->paginate(30)->withQueryString();
            $cols = null;
        }

        return view('admin.leads.index', [
            'view' => $view, 'status' => $status, 'items' => $items, 'cols' => $cols,
            'counts' => $counts, 'active' => $active,
            'due' => (clone $base)->active()->whereNotIn('status', ['converted', 'closed', 'unqualified'])->where('follow_up_at', '<=', now())->count(),
            'forms' => Form::orderBy('name')->get(['id', 'name']),
            'admins' => User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']),
            'sources' => Lead::whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
            'f' => $request->only(self::FILTERS),
        ]);
    }

    private function filtered(Request $r, bool $withStatus): Builder
    {
        $q = Lead::query()->with(['form:id,name', 'assignee:id,name']);
        $status = $r->query('status', '');
        if ($withStatus) {
            if ($status === 'spam') {
                $q->where('status', 'spam');
            } elseif ($status !== '' && isset(Lead::STAGES[$status])) {
                $q->where('status', $status);
            } else {
                $q->active();
            }
        }
        if ($f = $r->query('form')) {
            $q->where('form_id', $f);
        }
        if ($s = $r->query('source')) {
            $q->where('source', $s);
        }
        $a = $r->query('assigned');
        if ($a === 'me') {
            $q->where('assigned_to', $r->user()->id);
        } elseif ($a === 'none') {
            $q->whereNull('assigned_to');
        } elseif ($a) {
            $q->where('assigned_to', $a);
        }
        if ($from = $r->query('from')) {
            $q->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to = $r->query('to')) {
            $q->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($r->boolean('due')) {
            $q->whereNotIn('status', ['converted', 'closed', 'unqualified', 'spam'])->where('follow_up_at', '<=', now());
        }
        if ($term = trim((string) $r->query('q', ''))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)
                ->orWhere('service', 'like', $like)->orWhere('data', 'like', $like));
        }

        return $q;
    }

    // ---------- one lead ----------
    public function show(Request $request, Lead $lead)
    {
        if (! $lead->seen_at) {
            $lead->forceFill(['seen_at' => now()])->save();
        }
        $lead->load(['form', 'assignee', 'notes.user']);

        $related = Lead::where('id', '!=', $lead->id)->where(function ($q) use ($lead) {
            $q->whereRaw('1=0');
            if ($lead->email) {
                $q->orWhere('email', $lead->email);
            }
            if ($lead->phone) {
                $q->orWhere('phone', $lead->phone);
            }
        })->latest('id')->limit(5)->with('form:id,name')->get();

        return view('admin.leads.show', [
            'lead' => $lead, 'related' => $related,
            'admins' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'blocked' => [
                'email' => $lead->email && BlocklistEntry::where('type', 'email')->where('value', $lead->email)->exists(),
                'ip' => $lead->ip && BlocklistEntry::where('type', 'ip')->where('value', $lead->ip)->exists(),
            ],
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $d = $request->validate([
            'status' => 'nullable|in:new,contacted,qualified,unqualified,converted,closed,spam',
            'assigned_to' => 'nullable|exists:users,id',
            'follow_up_at' => 'nullable|date',
            'clear_follow_up' => 'nullable|boolean',
        ]);

        if (! empty($d['status']) && $d['status'] !== $lead->status) {
            $this->setStatus($lead, $d['status']);
        }
        if ($request->has('assigned_to') && (int) ($d['assigned_to'] ?? 0) !== (int) $lead->assigned_to) {
            $to = $d['assigned_to'] ? User::find($d['assigned_to']) : null;
            $lead->forceFill(['assigned_to' => $to?->id])->save();
            $this->note($lead, 'system', $to ? "Assigned to {$to->name}" : 'Unassigned');
            ActivityLog::record('lead.assign', $lead->displayName(), ['assigned to' => $to?->name ?? 'nobody']);
        }
        if ($request->boolean('clear_follow_up') || ($request->has('follow_up_at') && empty($d['follow_up_at']))) {
            if ($lead->follow_up_at) {
                $lead->forceFill(['follow_up_at' => null])->save();
                $this->note($lead, 'system', 'Follow-up cleared');
                ActivityLog::record('lead.follow_up', $lead->displayName(), ['follow-up' => 'cleared']);
            }
        } elseif (! empty($d['follow_up_at'])) {
            $at = \Illuminate\Support\Carbon::parse($d['follow_up_at']);
            $lead->forceFill(['follow_up_at' => $at])->save();
            $this->note($lead, 'system', 'Follow-up set for '.$at->format('d M Y, H:i'));
            ActivityLog::record('lead.follow_up', $lead->displayName(), ['follow-up' => $at->format('d M Y, H:i')]);
        }

        return $request->expectsJson() ? response()->json(['ok' => true, 'status' => $lead->status]) : back()->with('ok', 'Saved');
    }

    public function payment(Request $request, Lead $lead)
    {
        $to = (string) $request->input('to');
        abort_unless($lead->payment_status && in_array($to, ['paid', 'pending', 'failed'], true), 422);
        if ($to === 'paid') {
            \App\Services\Payments::markPaid($lead, 'confirmed by '.($request->user()?->name ?: 'admin'), null, null, $request->user()?->id);
        } else {
            \App\Services\Payments::markUnpaid($lead, $to, $request->user()?->id);
        }

        return back()->with('ok', $to === 'paid' ? 'Payment confirmed.' : 'Payment status updated.');
    }

    public function addNote(Request $request, Lead $lead)
    {
        $d = $request->validate(['body' => 'required|string|max:5000']);
        $this->note($lead, 'note', $d['body']);
        ActivityLog::record('lead.note', $lead->displayName(), ['note' => $d['body']]);

        return back()->with('ok', 'Note added');
    }

    public function destroy(Request $request, Lead $lead)
    {
        abort_unless($request->user()->isSuper(), 403, 'Only a Super Admin can delete leads.');
        ActivityLog::record('lead.delete', $lead->displayName(), ['email' => $lead->email, 'form' => $lead->form?->name]);
        $lead->delete();

        return redirect('/admin/leads')->with('ok', 'Lead deleted');
    }

    /** Mark as spam and block the sender's email or IP in one click. */
    public function block(Request $request, Lead $lead)
    {
        $type = $request->validate(['type' => 'required|in:email,ip,domain'])['type'];
        $value = match ($type) {
            'email' => $lead->email,
            'ip' => $lead->ip,
            'domain' => $lead->email ? substr(strrchr($lead->email, '@'), 1) : null,
        };
        if (! $value) {
            return back()->with('err', 'This lead has no '.$type.' to block.');
        }
        BlocklistEntry::firstOrCreate(['type' => $type, 'value' => mb_strtolower($value)], ['note' => 'From lead #'.$lead->id]);
        ActivityLog::record('blocklist.add', "$type: $value", ['from lead' => $lead->id]);
        if ($lead->status !== 'spam') {
            $this->setStatus($lead, 'spam');
        }

        return back()->with('ok', ucfirst($type)." $value blocked, lead moved to spam.");
    }

    // ---------- bulk ----------
    public function bulk(Request $request)
    {
        $d = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'action' => 'required|string|max:40']);
        $leads = Lead::whereIn('id', $d['ids'])->get();
        $act = $d['action'];
        $n = $leads->count();

        if (str_starts_with($act, 'status:')) {
            $st = substr($act, 7);
            abort_unless(isset(Lead::STAGES[$st]) || $st === 'spam', 422);
            foreach ($leads as $l) {
                if ($l->status !== $st) {
                    $this->setStatus($l, $st);
                }
            }
            $msg = "$n lead(s) set to ".(Lead::STAGES[$st]['label'] ?? 'Spam');
        } elseif (str_starts_with($act, 'assign:')) {
            $uid = substr($act, 7);
            $to = $uid === 'none' ? null : User::findOrFail($uid);
            foreach ($leads as $l) {
                $l->forceFill(['assigned_to' => $to?->id])->save();
                $this->note($l, 'system', $to ? "Assigned to {$to->name}" : 'Unassigned');
            }
            ActivityLog::record('lead.bulk', "$n lead(s)", ['assigned to' => $to?->name ?? 'nobody']);
            $msg = $to ? "$n lead(s) assigned to {$to->name}" : "$n lead(s) unassigned";
        } elseif ($act === 'delete') {
            abort_unless($request->user()->isSuper(), 403, 'Only a Super Admin can delete leads.');
            ActivityLog::record('lead.delete', "$n lead(s) (bulk)");
            Lead::whereIn('id', $leads->pluck('id'))->delete();
            $msg = "$n lead(s) deleted";
        } elseif ($act === 'export') {
            return $this->export($request, $leads->pluck('id')->all());
        } else {
            abort(422);
        }

        return back()->with('ok', $msg);
    }

    // ---------- CSV ----------
    public function export(Request $request, ?array $ids = null)
    {
        $q = $ids !== null ? Lead::whereIn('id', $ids)->with(['form', 'assignee']) : $this->filtered($request, true)->with(['form', 'assignee']);
        $q = $q->latest('id');
        $keys = collect();
        (clone $q)->cursor()->each(fn ($l) => $keys->push(...array_keys($l->data ?? [])));
        $keys = $keys->unique()->values();
        ActivityLog::record('lead.export', ($ids !== null ? count($ids).' selected' : 'current filter'));

        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v; // stops spreadsheet formula injection

        return response()->streamDownload(function () use ($q, $keys, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 (Bangla) correctly
            fputcsv($out, ['ID', 'Status', 'Name', 'Email', 'Phone', 'Service', 'Form', 'Source', 'Medium', 'Campaign', 'Assigned to', 'Follow-up', 'Received', 'Page', ...$keys]);
            foreach ($q->cursor() as $l) {
                fputcsv($out, array_map($safe, [
                    $l->id, $l->statusLabel(), $l->name, $l->email, $l->phone, $l->service, $l->form?->name, $l->source, $l->medium, $l->campaign,
                    $l->assignee?->name, $l->follow_up_at?->format('Y-m-d H:i'), $l->created_at->format('Y-m-d H:i'), $l->page_url,
                    ...$keys->map(fn ($k) => is_array($l->data[$k] ?? '') ? implode(', ', $l->data[$k]) : ($l->data[$k] ?? '')),
                ]));
            }
            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---------- bell ----------
    public function bell(Request $request)
    {
        $user = $request->user();
        if (! $user->allows('leads')) {
            return response()->json(['count' => 0, 'due' => 0, 'items' => []]);
        }
        $new = Lead::where('status', 'new')->whereNull('seen_at');

        return response()->json([
            'count' => (clone $new)->count(),
            'due' => Lead::whereNotIn('status', ['converted', 'closed', 'unqualified', 'spam'])->where('follow_up_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $user->id))->count(),
            'latest' => (clone $new)->max('id'),
            'items' => (clone $new)->latest('id')->limit(5)->get()->map(fn ($l) => [
                'id' => $l->id, 'title' => $l->displayName(), 'sub' => ($l->service ?: $l->form?->name ?: 'New lead'), 'when' => $l->created_at->diffForHumans(),
            ]),
        ]);
    }

    // ---------- helpers ----------
    private function setStatus(Lead $lead, string $to): void
    {
        $from = $lead->status;
        $lead->status = $to;
        if ($to === 'contacted' && ! $lead->contacted_at) {
            $lead->contacted_at = now();
        }
        if ($to === 'spam' && ! $lead->spam_reason) {
            $lead->spam_reason = 'Marked as spam by '.auth()->user()?->name;
        }
        if ($from === 'spam' && $to !== 'spam') {
            $lead->spam_reason = null;
        }
        $lead->save();
        \App\Services\Funnel::status($lead, $from, $to); // Meta lead-funnel event for the new stage
        \App\Services\Automation::emit('lead.status', ['lead' => ['id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone, 'whatsapp' => \App\Services\LeadParser::waNumber($lead->phone), 'service' => $lead->service, 'from' => $from, 'status' => $to, 'admin_url' => url('/admin/leads/'.$lead->id)], 'callbacks' => \App\Services\Automation::callbacks($lead->id)]);
        $label = fn ($s) => $s === 'spam' ? 'Spam' : (Lead::STAGES[$s]['label'] ?? $s);
        $this->note($lead, 'status', $label($from).' → '.$label($to));
        ActivityLog::record($to === 'spam' ? 'lead.spam' : ($from === 'spam' ? 'lead.restore' : 'lead.status'), $lead->displayName(), ['status' => ['old' => $label($from), 'new' => $label($to)]]);
    }

    private function note(Lead $lead, string $type, string $body): void
    {
        LeadNote::create(['submission_id' => $lead->id, 'user_id' => auth()->id(), 'type' => $type, 'body' => $body]);
    }
}
