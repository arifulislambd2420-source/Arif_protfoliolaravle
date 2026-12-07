<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use Publishable;

    protected $guarded = ['id'];

    public function getYoutubeIdAttribute(): ?string
    {
        preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', (string) $this->youtube_url, $m);

        return $m[1] ?? null;
    }
}
