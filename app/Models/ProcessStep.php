<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Process steps (6.8). */
class ProcessStep extends Model
{
    use ContentModel;

    /** @var list<string> */
    public array $translatable = ['name', 'text'];

    /** @var list<string> */
    protected $fillable = ['number_label', 'name', 'text', 'construction_stage_id', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    /** @return BelongsTo<ConstructionStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'construction_stage_id');
    }

    /** Soft lint (6.8): durations or promises in process copy. */
    public static function lint(?string $text): ?string
    {
        if ($text !== null && preg_match('/\b(days?|weeks?|months?|guarantee[ds]?)\b/i', $text)) {
            return 'Avoid durations or promises (days, weeks, guarantee): the section says "Illustrative process".';
        }

        return null;
    }
}
