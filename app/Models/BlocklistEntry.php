<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlocklistEntry extends Model
{
    protected $table = 'blocklist';

    protected $guarded = ['id'];

    public const TYPES = [
        'email' => 'Email address',
        'domain' => 'Email domain',
        'ip' => 'IP address',
        'keyword' => 'Keyword / phrase',
    ];
}
