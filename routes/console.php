<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('cms:backup')->weekly()->runInBackground(); // only runs if the server's scheduler is on

Schedule::command('chat:prune')->hourly(); // chat history is kept for N days (Settings > Chatbot, default 7)

Artisan::command('chat:prune', function () {
    $n = \App\Services\ChatLog::prune();
    $this->info("Deleted $n chat message(s) older than ".\App\Services\ChatLog::days().' days.');
})->purpose('Delete old chatbot conversations');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
