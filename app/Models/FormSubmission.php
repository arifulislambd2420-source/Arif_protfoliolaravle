<?php

namespace App\Models;

use App\Services\LeadParser;
use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    /** Pipeline stages, in order. 'spam' lives in its own folder. */
    public const STAGES = [
        'new' => ['label' => 'New', 'color' => 'info'],
        'contacted' => ['label' => 'Contacted', 'color' => 'warn'],
        'qualified' => ['label' => 'Qualified', 'color' => 'warn'],
        'converted' => ['label' => 'Converted', 'color' => 'ok'],
        'closed' => ['label' => 'Closed', 'color' => ''],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array', 'follow_up_at' => 'datetime', 'contacted_at' => 'datetime', 'seen_at' => 'datetime',
    ];

    public function form()
    {
        return $this->belongsTo(Form::class);
    }

    public function notes()
    {
        return $this->hasMany(LeadNote::class, 'submission_id')->latest('id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeActive($q)
    {
        return $q->where('status', '!=', 'spam');
    }

    public function displayName(): string
    {
        return $this->name ?: ($this->email ?: ($this->phone ?: 'Lead #'.$this->id));
    }

    public function waUrl(?string $text = null): ?string
    {
        $n = LeadParser::waNumber($this->phone);

        return $n ? 'https://wa.me/'.$n.($text ? '?text='.rawurlencode($text) : '') : null;
    }

    public function statusLabel(): string
    {
        return $this->status === 'spam' ? 'Spam' : (self::STAGES[$this->status]['label'] ?? ucfirst($this->status));
    }

    public function statusColor(): string
    {
        return $this->status === 'spam' ? 'err' : (self::STAGES[$this->status]['color'] ?? '');
    }

    /** Fill name/email/phone/service from the raw form data (used on submit and for old rows). */
    public function fillContact(): static
    {
        return $this->fill(LeadParser::extract($this->data ?? []));
    }
}
