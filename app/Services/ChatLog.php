<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Chat history: how long it is kept, and the automatic clean-up. */
class ChatLog
{
    /** Days a conversation is kept (Settings > Chatbot). Default 7. */
    public static function days(): int
    {
        return max(1, min(365, (int) setting('chat_keep_days', 7) ?: 7));
    }

    /** Delete conversations older than the keep time. Returns how many messages were removed. */
    public static function prune(): int
    {
        return DB::table('chat_messages')->where('created_at', '<', now()->subDays(self::days()))->delete();
    }

    /** Minutes the bot stays quiet after you answered a visitor yourself. */
    public static function humanMinutes(): int
    {
        return max(1, min(240, (int) setting('chat_human_mins', 10) ?: 10));
    }
}
