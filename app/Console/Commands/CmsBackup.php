<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class CmsBackup extends Command
{
    protected $signature = 'cms:backup {--keep=10 : how many regular backups to keep} {--no-leads : leave leads out} {--no-media : leave uploaded files out} {--secrets : include API tokens and passwords}';

    protected $description = 'Save a backup of the site (content, settings, uploads) in storage/app/backups';

    public function handle(): int
    {
        $name = BackupService::create(! $this->option('no-leads'), ! $this->option('no-media'), (bool) $this->option('secrets'));
        $gone = BackupService::prune(max(1, (int) $this->option('keep')));
        $this->info("Backup saved: storage/app/backups/$name".($gone ? " ($gone old removed)" : ''));

        return self::SUCCESS;
    }
}
