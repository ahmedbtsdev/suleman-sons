<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Construction material with dated price history (7.7).
class Material extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'materials';

    protected $fillable = [
        'key', 'name', 'unit', 'is_public', 'sort',
    ];

    /** @var list<string> */
    public array $translatable = ['name', 'unit'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return HasMany<MaterialPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(MaterialPrice::class);
    }

    /**
     * @return HasOne<MaterialPrice, $this>
     */
    public function latestPrice(): HasOne
    {
        return $this->hasOne(MaterialPrice::class)->ofMany(['effective_on' => 'max', 'id' => 'max']);
    }
}
