<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Snapshot written on every publish (6.2). data = ['attributes' => [...], 'relations' => [...]].
 *
 * @property int $version
 * @property string $event
 * @property array<string, mixed> $data
 */
class ContentRevision extends Model
{
    public const UPDATED_AT = null;

    public const KEEP = 50;

    /** @var list<string> */
    protected $fillable = ['revisionable_type', 'revisionable_id', 'version', 'event', 'data', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer'];
    }

    /** @return MorphTo<Model, $this> */
    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
