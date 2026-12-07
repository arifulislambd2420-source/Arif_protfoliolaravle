<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    /** Keys whose values must never be written to the log. */
    protected const SECRET = '/token|secret|password|api_key|code$|recovery/i';

    /**
     * Record an admin action.
     *
     * @param  string  $action  "area.verb", e.g. auth.login, content.update, lead.status
     */
    public static function record(string $action, ?string $subject = null, array $details = [], ?User $user = null): void
    {
        try {
            $user ??= auth()->user();
            $req = request();
            static::create([
                'user_id' => $user?->id, 'user_name' => $user?->name,
                'action' => $action, 'subject' => $subject ? mb_substr($subject, 0, 250) : null,
                'details' => $details ? static::clean($details) : null,
                'ip' => $req?->ip(), 'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
            ]);
            if (random_int(1, 100) === 1) {
                static::where('created_at', '<', now()->subDays(180))->delete(); // keep 180 days
            }
        } catch (\Throwable $e) {
            report($e); // logging must never break the request
        }
    }

    /** Before/after list for a model's changed attributes. */
    public static function changes(Model $model, array $only = []): array
    {
        $out = [];
        foreach (array_keys($model->getDirty()) as $k) {
            if (($only && ! in_array($k, $only, true)) || in_array($k, ['password', 'remember_token', 'updated_at'], true)) {
                if ($k === 'password') {
                    $out[$k] = ['old' => '••••••', 'new' => '••••••'];
                }

                continue;
            }
            $out[$k] = ['old' => $model->getOriginal($k), 'new' => $model->getAttribute($k)];
        }

        return $out;
    }

    /** @param bool $mask true once we are inside a secret-looking key (so {old,new} pairs are hidden too) */
    protected static function clean($v, bool $mask = false)
    {
        if (is_array($v)) {
            $o = [];
            foreach ($v as $k => $x) {
                $o[$k] = static::clean($x, $mask || (bool) preg_match(static::SECRET, (string) $k));
            }

            return $o;
        }
        if ($mask && is_scalar($v)) {
            return (string) $v === '' ? '' : '••••••';
        }
        if (is_string($v)) {
            return mb_strlen($v) > 200 ? mb_substr($v, 0, 200).'…' : $v;
        }

        return $v;
    }

    public function category(): string
    {
        return explode('.', $this->action)[0];
    }
}
