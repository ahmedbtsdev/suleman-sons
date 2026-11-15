<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\RelationManagers;

use App\Filament\Resources\PageSections\PageSectionResource;
use App\Filament\Support\ContentTable;
use App\Models\PageSection;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Sections of a page (6.3): reorderable, visibility toggle, edit in the section editor. No create/delete. */
class PageSectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static ?string $title = 'Sections';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')->label('#'),
                TextColumn::make('sheet_label')->label('Sheet')->placeholder('Cover'),
                TextColumn::make('anchor_id')->label('Anchor')->prefix('#'),
                TextColumn::make('type')->badge(),
                ToggleColumn::make('is_visible')->label('Visible')
                    ->disabled(fn (): bool => ! (auth()->user()?->checkPermissionTo('publish_content') ?? false))
                    ->afterStateUpdated(fn () => ContentTable::afterLiveChange()),
                ...ContentTable::statusColumns(),
            ])
            ->recordActions([
                Action::make('editSection')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (PageSection $record): string => PageSectionResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
