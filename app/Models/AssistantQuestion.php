<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasDraftsAndRevisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Scripted project assistant questions (6.11). Not translatable columns: English and
 * Roman Urdu (`_ru`) are part of the assistant data, not the `ur` locale (10.7).
 */
class AssistantQuestion extends Model
{
    use HasDraftsAndRevisions;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['key', 'label', 'question_en', 'question_ru', 'chips', 'is_optional', 'skip_rule', 'input_mode', 'is_active', 'sort'];

    protected function casts(): array
    {
        return [
            'chips' => 'array',
            'skip_rule' => 'array',
            'is_optional' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('content')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
