<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 10.4 / 14.3: one row per normalized 404 path (deduplicated by path_hash), with a hit counter and the
 * last-seen time, referrer and user agent. Rows are written by App\Services\Seo\NotFoundLogger only.
 */
class NotFoundLog extends Model
{
    /** @var list<string> */
    protected $fillable = ['is_ignored', 'redirect_id'];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_ignored' => 'boolean',
        ];
    }

    /** @return BelongsTo<Redirect, $this> */
    public function redirect(): BelongsTo
    {
        return $this->belongsTo(Redirect::class);
    }

    /** @param Builder<self> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_ignored', false)->whereNull('redirect_id');
    }
}
