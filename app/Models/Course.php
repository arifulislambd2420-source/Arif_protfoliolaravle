<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use Publishable;

    protected $guarded = ['id'];

    protected $casts = ['curriculum' => 'array'];

    /**
     * Where "Enroll now" goes. By default our own order form (the enrollment lands in Admin > Service requests,
     * where you confirm it). Turn that off in Settings > Payments to use each course's own Buy link.
     */
    public function enrollUrl(): ?string
    {
        $price = trim((string) ($this->sale_price ?: $this->price));
        if ((int) setting('enroll_via_form', 1) === 1 && ($price !== '' || $this->buy_url)) {
            $num = preg_replace('/[^0-9.]/', '', str_replace(',', '', $price));

            return '/f/order?'.http_build_query(array_filter(['kind' => 'course', 'package' => $this->title, 'price' => $num]));
        }

        return $this->buy_url ?: null;
    }
}
