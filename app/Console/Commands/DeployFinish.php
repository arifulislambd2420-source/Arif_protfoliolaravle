<?php

namespace App\Console\Commands;

use App\Services\Deploy;
use Illuminate\Console\Command;

class DeployFinish extends Command
{
    protected $signature = 'deploy:finish';

    protected $description = 'After a deploy: add new database tables, link uploads, clear caches (never deletes data)';

    public function handle(): int
    {
        foreach (Deploy::finish() as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}