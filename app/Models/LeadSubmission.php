<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Raw API submission (8.5), with its own public reference. Never edited by staff. */
class LeadSubmission extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'reference', 'lead_id', 'form', 'payload', 'assistant_answers', 'estimate_id', 'honeypot_tripped', 'too_fast',
        'captcha_passed', 'ip_hash', 'user_agent', 'utm',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'assistant_answers' => 'array',
            'utm' => 'array',
            'honeypot_tripped' => 'boolean',
            'too_fast' => 'boolean',
            'captcha_passed' => 'boolean',
        ];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    /** @return BelongsTo<Estimate, $this> */
    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }
}
