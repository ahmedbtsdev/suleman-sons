<?php

declare(strict_types=1);

namespace App\Filament\Resources\FollowUps;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Filament\Resources\FollowUps\Pages\ManageFollowUps;
use App\Filament\Resources\Leads\LeadActions;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** 8.4 follow-ups. Sales users see only their own (5.2 step 4). */
class FollowUpResource extends Resource
{
    protected static ?string $model = FollowUp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Follow-ups';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['lead', 'assignee']);
        $user = Auth::user();

        if ($user instanceof User && Lead::isRowScoped($user)) {
            $query->where('assigned_to', $user->getKey());
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $user = Auth::user();
        $scoped = $user instanceof User && Lead::isRowScoped($user);

        return $schema->components([
            Select::make('lead_id')->label('Lead')->required()->searchable()
                ->relationship('lead', 'name', fn (Builder $query) => $query->visibleTo($user instanceof User ? $user : null)->open())
                ->getOptionLabelFromRecordUsing(fn (Lead $l): string => "{$l->reference} · {$l->name}")
                ->disabledOn('edit'),
            DateTimePicker::make('due_at')->required()->seconds(false),
            Select::make('type')->options(FollowUpType::class)->required()->default(FollowUpType::Call->value),
            Select::make('assigned_to')->label('Assigned to')->options(fn (): array => LeadActions::assigneeOptions())
                ->default(fn () => Auth::id())->disabled($scoped)->dehydrated(! $scoped),
            Textarea::make('note')->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('due_at')->dateTime('d M Y H:i')->sortable()
                    ->color(fn (FollowUp $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (FollowUp $record): ?string => $record->isOverdue() ? 'Overdue' : null),
                TextColumn::make('lead.reference')->label('Lead')
                    ->url(fn (FollowUp $record): ?string => $record->lead ? LeadResource::getUrl('view', ['record' => $record->lead]) : null),
                TextColumn::make('lead.name')->label('Customer')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextColumn::make('note')->limit(60)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->options(FollowUpStatus::class)->default(FollowUpStatus::Pending->value),
                Filter::make('overdue')->label('Overdue only')->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('status', 'pending')->where('due_at', '<', now())),
                Filter::make('today')->label('Due today')->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()])),
                Filter::make('unassigned')->label('Unassigned')->toggle()->query(fn (Builder $query): Builder => $query->whereNull('assigned_to')),
                SelectFilter::make('assigned_to')->label('Assigned to')->relationship('assignee', 'name'),
            ])
            ->recordActions(self::rowActions());
    }

    /** @return list<Action|ActionGroup> */
    public static function rowActions(): array
    {
        return [
            Action::make('complete')
                ->label('Done')
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->authorize(fn (FollowUp $record): bool => Auth::user()?->can('update', $record) ?? false)
                ->visible(fn (FollowUp $record): bool => $record->status === FollowUpStatus::Pending)
                ->schema([Textarea::make('outcome_note')->label('Outcome')->maxLength(500)])
                ->action(function (FollowUp $record, array $data): void {
                    $record->update([
                        'status' => FollowUpStatus::Done->value,
                        'completed_at' => now(),
                        'completed_by' => Auth::id(),
                        'outcome_note' => $data['outcome_note'] ?? null,
                    ]);
                    Notification::make()->success()->title('Follow-up done')->send();
                }),
            ActionGroup::make([
                Action::make('reschedule')
                    ->label('Reschedule')
                    ->icon(Heroicon::OutlinedClock)
                    ->authorize(fn (FollowUp $record): bool => Auth::user()?->can('update', $record) ?? false)
                    ->visible(fn (FollowUp $record): bool => $record->status === FollowUpStatus::Pending)
                    ->schema([DateTimePicker::make('due_at')->seconds(false)->required()])
                    ->fillForm(fn (FollowUp $record): array => ['due_at' => $record->due_at])
                    ->action(fn (FollowUp $record, array $data) => $record->update(['due_at' => $data['due_at'], 'reminder_sent_at' => null])),
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->authorize(fn (FollowUp $record): bool => Auth::user()?->can('update', $record) ?? false)
                    ->visible(fn (FollowUp $record): bool => $record->status === FollowUpStatus::Pending)
                    ->action(fn (FollowUp $record) => $record->update(['status' => FollowUpStatus::Cancelled->value, 'completed_at' => now(), 'completed_by' => Auth::id()])),
                EditAction::make(),
                DeleteAction::make(),
            ]),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManageFollowUps::route('/')];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = static::getEloquentQuery()->where('status', 'pending')->where('due_at', '<', now())->count();
        } catch (\Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
