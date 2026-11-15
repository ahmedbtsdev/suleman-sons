<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Quality tier (7.2). Custom is on_site and never auto-priced.
class QualityTier extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'quality_tiers';

    protected $fillable = [
        'key', 'name', 'description', 'price_mode', 'swatches', 'sort', 'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'price_mode' => PriceMode::class,
            'swatches' => 'array',
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
