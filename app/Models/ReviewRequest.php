<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 6.12: a review request for a won lead. Only the sha256 of the token is stored; the plain token exists
 * only in the link sent to the customer (/review/{token}). Valid for 30 days and usable once.
 *
 * @property Carbon $sent_at
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
class ReviewRequest extends Model
{
    public const VALID_DAYS = 30;

    /** @var list<string> */
    protected $fillable = ['lead_id', 'token_hash', 'sent_by', 'sent_via', 'sent_at', 'expires_at', 'used_at', 'review_id'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** The request for a plain token, when it exists (expired / used requests included). */
    public static function findByToken(string $token): ?self
    {
        if ($token === '' || strlen($token) > 128) {
            return null;
        }

        return self::query()->with('lead')->where('token_hash', self::hashToken($token))->first();
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture() && $this->lead !== null;
    }

    /** @param Builder<self> $query */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('used_at')->where('expires_at', '>', now());
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** @return BelongsTo<Review, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
