<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\Lead;
use App\Models\User;
use App\Support\Dashboard\Period;
use App\Support\Permissions as P;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/**
 * BACKEND-PLAN 11: the last 20 activity-log entries of the period (content publishes, status changes,
 * settings changes, ...). 5.2 ActivityLogResource: super_admin and admin read everything, a
 * content_editor reads content logs only, sales and viewers see nothing. Authentication entries are
 * never listed here (they carry e-mail addresses and are not business activity). Only the log name,
 * description, subject and causer are shown, never the logged attribute values.
 */
class RecentActivityTable extends TableWidget
{
    use UsesDashboardPeriod;

    public const LIMIT = 20;

    /** Log names a content_editor may read ("content logs only"). */
    public const CONTENT_LOGS = ['content', 'media', 'seo'];

    /** Never on the dashboard. */
    public const HIDDEN_LOGS = ['auth'];

    protected static ?int $sort = 45;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Activity'));
    }

    /** @return Builder<Activity> */
    public static function activityQuery(?User $user, Period $period): Builder
    {
        $query = Activity::query()
            ->with(['causer'])
            ->whereNotIn('log_name', self::HIDDEN_LOGS)
            ->whereBetween('created_at', [$period->from, $period->to])
            ->latest('created_at')->latest('id')
            ->limit(self::LIMIT);

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if (! $user->hasAnyRole(['super_admin', 'admin'])) {
            $query->whereIn('log_name', self::CONTENT_LOGS);
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent activity · '.$this->period()->label())
            ->query(fn (): Builder => self::activityQuery(self::currentUser(), $this->period()))
            ->paginated(false)
            ->emptyStateHeading('No activity in this period')
            ->columns([
                TextColumn::make('created_at')->label('When')->since()->tooltip(fn (Activity $record): ?string => $record->created_at?->format('Y-m-d H:i')),
                TextColumn::make('log_name')->label('Area')->badge()->color('gray'),
                TextColumn::make('description')->limit(60),
                TextColumn::make('subject')->label('Record')->placeholder('–')
                    ->state(fn (Activity $record): ?string => self::subjectLabel($record)),
                TextColumn::make('causer.name')->label('By')->placeholder('System'),
            ]);
    }

    /** "Lead SS-L-2026-00012", "Service #3"; never a name, phone or e-mail. */
    public static function subjectLabel(Activity $activity): ?string
    {
        if ($activity->subject_type === null) {
            return null;
        }

        $type = class_basename((string) $activity->subject_type);
        if ($activity->subject_type === Lead::class || $activity->subject_type === (new Lead)->getMorphClass()) {
            $reference = Lead::withTrashed()->whereKey($activity->subject_id)->value('reference');
            if ($reference !== null) {
                return 'Lead '.$reference;
            }
        }

        return $type.' #'.$activity->subject_id;
    }
}
