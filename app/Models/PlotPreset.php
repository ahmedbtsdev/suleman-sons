<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Plot size preset (7.2). 1 Kanal = 20 marla.
class PlotPreset extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'plot_presets';

    protected $fillable = [
        'label', 'marla_count', 'is_kanal', 'sort', 'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['label'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'marla_count' => 'decimal:2',
            'is_kanal' => 'boolean',
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }
}
