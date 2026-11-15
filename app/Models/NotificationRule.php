<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\NotificationRuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * 9.4 routing rule, evaluated by App\Services\Notifications\RuleEngine in sort order.
 *
 * conditions (all present keys must match; an empty or missing key matches everything):
 *   {"source": ["estimator"], "project_type": ["Commercial Construction"], "city_contains": "lahore", "status": ["new"]}
 * actions:
 *   {"notify_roles": ["admin"], "notify_users": [3], "notify_emails": ["x@example.com"], "channels": ["mail", "database"],
 *    "assign_to_user_id": 3, "notify_assignee": true, "unassigned_notify_roles": ["admin"],
 *    "include_extra_lead_emails": true}
 *
 * @property array<string, mixed>|null $conditions
 * @property array<string, mixed> $actions
 * @property bool $stop_processing
 * @property bool $is_active
 */
class NotificationRule extends Model
{
    /** @use HasFactory<NotificationRuleFactory> */
    use HasFactory;

    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['name', 'event', 'conditions', 'actions', 'stop_processing', 'is_active', 'sort'];

    /** @var array<string, mixed> */
    protected $attributes = ['stop_processing' => false, 'is_active' => true, 'sort' => 0];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'actions' => 'array',
            'stop_processing' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @param  Builder<NotificationRule>  $query */
    public function scopeForEvent(Builder $query, string $event): void
    {
        $query->where('event', $event)->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
