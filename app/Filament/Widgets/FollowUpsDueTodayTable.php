<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\FollowUpStatus;
use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\FollowUp;
use App\Models\User;
use App\Support\Permissions as P;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * BACKEND-PLAN 11: my follow-ups (all, for admins) due today plus overdue ones (red), with Done and
 * Snooze. Live, not cached: the actions change the rows.
 */
class FollowUpsDueTodayTable extends TableWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'FollowUp'));
    }

    /** @return Builder<FollowUp> */
    public static function dueQuery(?User $user): Builder
    {
        $query = FollowUp::query()
            ->with(['lead', 'assignee'])
            ->where('status', FollowUpStatus::Pending->value)
            ->where('due_at', '<=', now()->endOfDay())
            ->whereHas('lead');

        if ($user === null || ! $user->hasAnyRole(['super_admin', 'admin'])) {
            $query->where('assigned_to', $user?->getKey() ?? 0);
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        $admin = self::currentUser()?->hasAnyRole(['super_admin', 'admin']) ?? false;

        return $table
            ->heading($admin ? 'Follow-ups due today and overdue (all staff)' : 'My follow-ups due today and overdue')
            ->query(fn (): Builder => self::dueQuery(self::currentUser()))
            ->defaultSort('due_at')
            ->paginated([10, 25])
            ->emptyStateHeading('Nothing due today')
            ->columns([
                TextColumn::make('due_at')->label('Due')->dateTime('d M H:i')->sortable()
                    ->color(fn (FollowUp $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (FollowUp $record): ?string => $record->isOverdue() ? 'Overdue' : null),
                TextColumn::make('lead.reference')->label('Lead')
                    ->url(fn (FollowUp $record): ?string => $record->lead ? LeadResource::getUrl('view', ['record' => $record->lead]) : null),
                TextColumn::make('lead.name')->label('Customer')->limit(30),
                TextColumn::make('type')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned')->visible($admin),
                TextColumn::make('note')->limit(50)->wrap(),
            ])
            ->recordActions([
                FollowUpResource::rowActions()[0],
                Action::make('snooze')
                    ->label('Snooze')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('gray')
                    ->authorize(fn (FollowUp $record): bool => Auth::user()?->can('update', $record) ?? false)
                    ->schema([
                        Select::make('for')->label('Snooze for')->required()->default('1h')->live()
                            ->options(['1h' => '1 hour', '3h' => '3 hours', 'tomorrow' => 'Tomorrow 10:00', 'custom' => 'Pick a time']),
                        DateTimePicker::make('until')->seconds(false)->minDate(now())
                            ->visible(fn (Get $get): bool => $get('for') === 'custom')->required(fn (Get $get): bool => $get('for') === 'custom'),
                    ])
                    ->action(function (FollowUp $record, array $data): void {
                        $until = match ($data['for']) {
                            '3h' => now()->addHours(3),
                            'tomorrow' => now()->addDay()->setTime(10, 0),
                            'custom' => Carbon::parse((string) $data['until']),
                            default => now()->addHour(),
                        };
                        $record->update(['due_at' => $until, 'reminder_sent_at' => null]);
                        Notification::make()->success()->title('Snoozed until '.$until->format('d M H:i'))->send();
                    }),
            ]);
    }
}
