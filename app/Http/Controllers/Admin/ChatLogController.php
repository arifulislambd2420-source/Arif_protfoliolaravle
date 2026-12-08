<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Automation;
use App\Services\ChatLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Every website chat: who wrote what, your own replies, and delete. History is removed automatically after a few days. */
class ChatLogController extends Controller
{
    public function index(Request $request)
    {
        ChatLog::prune();
        $tab = in_array($request->query('s'), ['unread', 'needs'], true) ? $request->query('s') : 'all';
        $term = trim((string) $request->query('q', ''));

        $base = DB::table('chat_messages')->selectRaw("session_id, count(*) n, min(created_at) started, max(created_at) last_at, max(id) last_id, sum(case when role = 'user' and seen_at is null then 1 else 0 end) unread, max(case when needs_human = 1 then id end) nh, max(case when role = 'admin' then id end) ad")->groupBy('session_id');
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $base->whereIn('session_id', fn ($s) => $s->select('session_id')->from('chat_messages')->where('content', 'like', $like));
        }
        $count = fn (string $having = '1=1') => DB::query()->fromSub(clone $base, 't')->whereRaw($having)->count();
        $counts = ['all' => $count(), 'unread' => $count('unread > 0'), 'needs' => $count('nh is not null and (ad is null or nh > ad)')];

        $q = clone $base;
        if ($tab === 'unread') {
            $q->havingRaw('sum(case when role = \'user\' and seen_at is null then 1 else 0 end) > 0');
        } elseif ($tab === 'needs') {
            $q->havingRaw("max(case when needs_human = 1 then id end) is not null and (max(case when role = 'admin' then id end) is null or max(case when needs_human = 1 then id end) > max(case when role = 'admin' then id end))");
        }
        $rows = $q->orderByDesc('last_id')->paginate(25)->withQueryString();

        $ids = $rows->pluck('session_id')->all();
        $firstUser = DB::table('chat_messages')->whereIn('session_id', $ids)->where('role', 'user')->orderBy('id')->get(['session_id', 'content', 'page_url', 'ip'])->groupBy('session_id')->map->first();
        $last = DB::table('chat_messages')->whereIn('id', $rows->pluck('last_id')->all())->get(['id', 'role', 'content'])->keyBy('id');

        return view('admin.chats.index', ['rows' => $rows, 'tab' => $tab, 'q' => $term, 'counts' => $counts, 'firstUser' => $firstUser, 'last' => $last, 'days' => ChatLog::days()]);
    }

    public function show(Request $request, string $session)
    {
        $msgs = DB::table('chat_messages')->where('session_id', $session)->orderBy('id')->get();
        abort_if($msgs->isEmpty(), 404, 'This conversation was deleted (chats are removed after '.ChatLog::days().' days).');
        DB::table('chat_messages')->where('session_id', $session)->where('role', 'user')->whereNull('seen_at')->update(['seen_at' => now()]);
        $fu = $msgs->firstWhere('role', 'user');

        return view('admin.chats.show', ['session' => $session, 'msgs' => $msgs, 'ip' => $fu->ip ?? null, 'page' => $fu->page_url ?? null, 'days' => ChatLog::days(),
            'expires' => \Illuminate\Support\Carbon::parse($msgs->max('created_at'))->addDays(ChatLog::days())]);
    }

    /** New messages for the open conversation (the page refreshes itself). */
    public function poll(Request $request)
    {
        $d = $request->validate(['session' => ['required', 'regex:/^[A-Za-z0-9_-]{8,64}$/'], 'after' => 'nullable|integer|min:0']);
        $rows = DB::table('chat_messages')->where('session_id', $d['session'])->where('id', '>', (int) ($d['after'] ?? 0))->orderBy('id')->limit(100)->get();
        if ($rows->isNotEmpty()) {
            DB::table('chat_messages')->whereIn('id', $rows->where('role', 'user')->pluck('id'))->whereNull('seen_at')->update(['seen_at' => now()]);
        }

        return response()->json(['messages' => $rows->map(fn ($r) => ['id' => $r->id, 'role' => $r->role, 'content' => $r->content, 'who' => $r->admin_name, 'at' => \Illuminate\Support\Carbon::parse($r->created_at)->format('d M, H:i')])->all()]);
    }

    public function reply(Request $request, string $session)
    {
        $d = $request->validate(['message' => 'required|string|max:2000']);
        abort_unless(DB::table('chat_messages')->where('session_id', $session)->exists(), 404);
        $text = trim(strip_tags($d['message']));
        abort_if($text === '', 422);
        $user = $request->user();
        $id = DB::table('chat_messages')->insertGetId(['session_id' => $session, 'role' => 'admin', 'content' => $text, 'admin_name' => $user->name, 'created_at' => now(), 'seen_at' => now()]);
        DB::table('chat_messages')->where('session_id', $session)->where('role', 'user')->whereNull('seen_at')->update(['seen_at' => now()]);
        ActivityLog::record('chat.reply', 'chat '.substr($session, 0, 8), ['reply' => $text]);
        Automation::emit('chat.reply', ['chat' => ['session_id' => $session, 'reply' => $text, 'by' => $user->name]]);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => ['id' => $id, 'role' => 'admin', 'content' => $text, 'who' => $user->name, 'at' => now()->format('d M, H:i')]])
            : back()->with('ok', 'Reply sent.');
    }

    public function destroy(Request $request, string $session)
    {
        $n = DB::table('chat_messages')->where('session_id', $session)->delete();
        ActivityLog::record('chat.delete', 'chat '.substr($session, 0, 8), ['messages' => $n]);

        return redirect('/admin/chats')->with('ok', "Conversation deleted ($n messages).");
    }

    public function clear(Request $request)
    {
        abort_unless($request->user()->isSuper(), 403, 'Only a Super Admin can delete all chats.');
        $n = DB::table('chat_messages')->delete();
        ActivityLog::record('chat.clear', 'all chats', ['messages' => $n]);

        return redirect('/admin/chats')->with('ok', "All chat history deleted ($n messages).");
    }
}
