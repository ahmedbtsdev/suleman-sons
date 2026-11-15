<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonInputType;
use App\Enums\AddonStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Estimator add-on / extra (7.2). `supersedes` drives de-duplication (7.5 step 9).
class Addon extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'addons';

    protected $fillable = [
        'key', 'name', 'description', 'input_type', 'step', 'unit_label', 'maps_to_extra',
        'requires_finishing', 'supersedes', 'sort', 'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'input_type' => AddonInputType::class,
            'step' => AddonStep::class,
            'requires_finishing' => 'boolean',
            'supersedes' => 'array',
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return HasMany<AddonRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(AddonRate::class);
    }
}
