<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadNoteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Lead note / activity (8.4). */
class LeadNote extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['lead_id', 'user_id', 'type', 'body', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'type' => LeadNoteType::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('leads')->logOnly(['type', 'occurred_at'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
