<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Shared behaviour of every CMS content model: translatable public text, drafts/revisions,
 * activity log (dirty attributes only, log name "content") and `ordered()` scope.
 */
trait ContentModel
{
    use HasDraftsAndRevisions;
    use HasTranslations;
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logFillable()
            ->logExcept(['pending_changes'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @param Builder<static> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy($this->getTable().'.sort')->orderBy($this->getTable().'.id');
    }

    /** English (or current-locale) value of a translatable attribute, without fallback surprises. */
    public function t(string $attribute, ?string $locale = null): mixed
    {
        return $this->getTranslation($attribute, $locale ?? app()->getLocale());
    }
}
