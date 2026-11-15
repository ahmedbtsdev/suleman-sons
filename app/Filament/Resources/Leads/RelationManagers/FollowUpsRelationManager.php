<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Models\FollowUp;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Follow-ups of this lead (add one with the "Add follow-up" header action). */
class FollowUpsRelationManager extends RelationManager
{
    protected static string $relationship = 'followUps';

    protected static ?string $title = 'Follow-ups';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', FollowUp::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('due_at')->dateTime('d M Y H:i')->sortable()
                    ->color(fn (FollowUp $record): ?string => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextColumn::make('note')->wrap()->limit(120),
                TextColumn::make('outcome_note')->wrap()->limit(120)->toggleable(),
            ])
            ->recordActions(FollowUpResource::rowActions());
    }
}
