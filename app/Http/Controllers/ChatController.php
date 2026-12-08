<?php

namespace App\Http\Controllers;

use App\Models\Form;
use App\Models\LeadNote;
use App\Services\Automation;
use App\Services\ChatBot;
use App\Services\ChatLog;
use App\Services\LeadNotifier;
use App\Services\LeadParser;
use App\Services\SpamFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /** Only our own pages may talk to the bot (blocks other sites using up your AI credit). */
    protected function sameSite(Request $request): void
    {
        $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');
        if ($origin && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
            abort(403);
        }
    }

    public function message(Request $request)
    {
        abort_unless(ChatBot::on(), 404);
        $this->sameSite($request);
        $d = $request->validate(['session' => ['required', 'regex:/^[A-Za-z0-9_-]{8,64}$/'], 'message' => 'required|string|max:1000', 'page' => 'nullable|string|max:300']);
        $msg = trim(strip_tags($d['message']));
        abort_if($msg === '', 422);

        // a daily cap protects your AI bill from floods
        $cap = max(10, (int) setting('chat_daily_limit', 300));
        if (DB::table('chat_messages')->where('role', 'user')->where('created_at', '>=', now()->startOfDay())->count() >= $cap) {
            return response()->json(['reply' => 'I am getting a lot of questions today. Please message on WhatsApp for a faster answer: https://wa.me/'.preg_replace('/\D/', '', (string) setting('whatsapp', '8801874783819'))]);
        }

        $now = now();
        $userId = DB::table('chat_messages')->insertGetId(['session_id' => $d['session'], 'role' => 'user', 'content' => $msg, 'page_url' => $d['page'] ?? null, 'ip' => $request->ip(), 'created_at' => $now]);
        if (random_int(1, 20) === 1) {
            ChatLog::prune(); // keeps only the last few days (Settings > Chatbot), even without a server cron
        }

        // You answered this visitor yourself a moment ago: the bot stays quiet so the two of you do not talk over each other.
        $human = DB::table('chat_messages')->where('session_id', $d['session'])->where('role', 'admin')->where('created_at', '>=', now()->subMinutes(ChatLog::humanMinutes()))->exists();
        if ($human) {
            Automation::emit('chat.message', ['chat' => ['session_id' => $d['session'], 'question' => $msg, 'answer' => '', 'page_url' => $d['page'] ?? null]]);

            return response()->json(['reply' => null, 'waiting' => true, 'options' => []]);
        }

        $history = DB::table('chat_messages')->where('session_id', $d['session'])->where('id', '<', $userId)->whereIn('role', ['user', 'bot', 'admin'])->orderByDesc('id')->limit(10)->get(['role', 'content'])
            ->reverse()->map(fn ($r) => ['role' => $r->role === 'user' ? 'user' : 'bot', 'content' => $r->content])->values()->all();

        $ans = ChatBot::answer($d['session'], $msg, $history, $d['page'] ?? null);
        $reply = $ans['reply'];

        DB::table('chat_messages')->insert(['session_id' => $d['session'], 'role' => 'bot', 'content' => $reply, 'page_url' => $d['page'] ?? null, 'ip' => null, 'created_at' => $now, 'needs_human' => ! empty($ans['needs_human'])]);
        Automation::emit('chat.message', ['chat' => ['session_id' => $d['session'], 'question' => $msg, 'answer' => $reply, 'page_url' => $d['page'] ?? null]]);

        return response()->json(['reply' => $reply, 'options' => $ans['options'] ?? []]);
    }

    /** The widget asks for your replies (and, when a visitor comes back, the earlier conversation). */
    public function poll(Request $request)
    {
        abort_unless(ChatBot::on(), 404);
        $this->sameSite($request);
        $d = $request->validate(['session' => ['required', 'regex:/^[A-Za-z0-9_-]{8,64}$/'], 'after' => 'nullable|integer|min:0', 'full' => 'nullable|boolean']);
        $q = DB::table('chat_messages')->where('session_id', $d['session'])->where('created_at', '>=', now()->subDays(ChatLog::days()));
        if (! $request->boolean('full')) {
            $q->where('role', 'admin')->where('id', '>', (int) ($d['after'] ?? 0));
        }
        $rows = $q->orderBy('id')->limit(100)->get(['id', 'role', 'content']);

        return response()->json([
            'messages' => $rows->map(fn ($r) => ['id' => $r->id, 'role' => $r->role, 'content' => $r->content])->all(),
            'admin_last' => (int) ($rows->where('role', 'admin')->max('id') ?? 0),
        ]);
    }
    /** The visitor leaves a phone / email in the chat → a normal lead (inbox, email, n8n auto reply). */
    public function lead(Request $request)
    {
        abort_unless(ChatBot::on(), 404);
        $this->sameSite($request);
        $d = $request->validate([
            'session' => ['required', 'regex:/^[A-Za-z0-9_-]{8,64}$/'], 'name' => 'nullable|string|max:120',
            'contact' => 'required|string|max:150', 'page' => 'nullable|string|max:300', 'website_hp' => 'nullable|string|max:5',
        ]);
        if (! empty($d['website_hp'])) {
            return response()->json(['ok' => true]); // bots
        }
        $contact = trim($d['contact']);
        $isMail = filter_var($contact, FILTER_VALIDATE_EMAIL);
        if (! $isMail && strlen(preg_replace('/\D/', '', $contact)) < 7) {
            return response()->json(['ok' => false, 'error' => 'Please type a valid phone / WhatsApp number or email.'], 422);
        }
        $form = Form::where('slug', 'contact')->first() ?: Form::orderBy('id')->first();
        abort_unless($form, 422);

        $talk = DB::table('chat_messages')->where('session_id', $d['session'])->where('role', 'user')->orderBy('id')->limit(5)->pluck('content')->implode(' / ');
        $data = array_filter(['name' => $d['name'] ?? null, $isMail ? 'email' : 'phone' => $contact, 'message' => 'From the website chatbot: '.($talk ?: '(no question asked)')]);
        $meta = LeadParser::extract($data);
        if ($first = SpamFilter::duplicateOf($form, $meta)) {
            $first->increment('duplicates');
            LeadNote::create(['submission_id' => $first->id, 'type' => 'system', 'body' => 'Left details in the chatbot again: '.$talk]);

            return response()->json(['ok' => true]);
        }
        $attr = (array) $request->session()->get('attr', []);
        $lead = $form->submissions()->create([
            'data' => $data, 'ip' => $request->ip(), 'user_agent' => $request->userAgent(), 'page_url' => $d['page'] ?? null, 'status' => 'new', 'fbp' => $request->cookie('_fbp'), 'fbc' => $request->cookie('_fbc'),
            'source' => $attr['source'] ?? 'chatbot', 'medium' => $attr['medium'] ?? 'chat', 'campaign' => $attr['campaign'] ?? null, 'referrer' => $attr['referrer'] ?? null,
        ] + $meta);
        LeadNote::create(['submission_id' => $lead->id, 'type' => 'system', 'body' => 'Came from the website chatbot.']);
        LeadNotifier::newLead($lead, $form); // email + webhook + n8n (source = chatbot)

        // server-side Lead event (Meta CAPI + GA4); the browser fires the same event id so it is counted once
        $eventId = \App\Services\Tracking::id();
        $user = array_filter(['email' => $lead->email, 'phone' => $lead->phone, 'name' => $lead->name]);
        $evName = \App\Services\EventMap::name('chat_lead', (string) parse_url((string) ($d['page'] ?? ''), PHP_URL_PATH));
        if ($evName) {
            \App\Services\Tracking::send($evName, $eventId, $request, $user, ['content_name' => 'Chatbot'], $d['page'] ?? null);
        }

        return response()->json(['ok' => true, 'event_id' => $eventId, 'event' => $evName]);
    }
}
