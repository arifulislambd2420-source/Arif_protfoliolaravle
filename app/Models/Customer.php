<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A website customer / subscriber. Separate table and login guard ("customer") from the admin team,
 * so there is no role to get wrong: a customer can only ever open the My Account area.
 */
#[Fillable(['name', 'email', 'phone', 'whatsapp', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'is_active' => 'boolean',
            'email_verified_at' => 'datetime', 'whatsapp_verified_at' => 'datetime', 'last_login_at' => 'datetime',
        ];
    }

    public function firstName(): string
    {
        return explode(' ', trim((string) $this->name))[0] ?: 'there';
    }

    public function initials(): string
    {
        $p = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1).(isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
    }

    /**
     * Everything this person ordered: orders placed while signed in, plus earlier orders made with the
     * same email address — but only once that email is verified, so nobody can claim another person's orders.
     */
    public function orders()
    {
        return FormSubmission::query()->whereNotNull('fulfil_status')->where('status', '!=', 'spam')
            ->where(function ($q) {
                $q->where('customer_id', $this->id);
                if ($this->email_verified_at) {
                    $q->orWhere(fn ($w) => $w->whereNull('customer_id')->where('email', mb_strtolower($this->email)));
                }
            });
    }

    /** Has this customer a finished (paid or completed) enrollment in the course? Used to open its lessons. */
    public function ownsCourse(Course $course): bool
    {
        return $this->orders()->where('order_kind', 'course')->where('service', $course->title)
            ->where(fn ($q) => $q->where('fulfil_status', 'completed')->orWhere('payment_status', 'paid'))->exists();
    }
}
