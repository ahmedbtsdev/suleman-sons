<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * 9.3 email template: subject and Markdown body with {{ variable }} placeholders, per locale. Rendered
 * only by App\Services\Mail\TemplateRenderer (safe replacement, never Blade).
 *
 * @property string $key
 * @property list<array{name: string, description?: string}>|null $variables
 * @property bool $is_active
 */
class EmailTemplate extends Model
{
    use HasTranslations;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['key', 'name', 'description', 'subject', 'body', 'variables', 'is_active', 'updated_by'];

    /** @var list<string> */
    public array $translatable = ['subject', 'body'];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logOnly(['subject', 'body', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
