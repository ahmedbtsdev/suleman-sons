<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Marla standard in sq ft per marla (4, 7.2).
class MarlaStandard extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'marla_standards';

    protected $fillable = [
        'sqft_per_marla', 'label', 'is_default', 'sort', 'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['label'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sqft_per_marla' => 'decimal:2',
            'is_default' => 'boolean',
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }
}
