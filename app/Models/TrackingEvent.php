<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Click / funnel event from POST /api/v1/track (8.1). */
class TrackingEvent extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['event', 'target', 'page_path', 'session_id', 'lead_id', 'utm', 'referrer', 'ip_hash', 'user_agent'];

    protected function casts(): array
    {
        return ['utm' => 'array'];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
