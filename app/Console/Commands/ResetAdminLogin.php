<?php

namespace App\Console\Commands;

use App\Support\Cms;
use Illuminate\Console\Command;

/** Emergency way back if the private admin sign-in address is forgotten: php artisan admin:login-reset */
class ResetAdminLogin extends Command
{
    protected $signature = 'admin:login-reset';

    protected $description = 'Forget the private admin sign-in address and use the normal /admin/login again';

    public function handle(): int
    {
        Cms::saveSettings(['admin_login_path' => '']);
        $this->info('Done. The admin sign-in is back at /admin/login.');

        return self::SUCCESS;
    }
}
