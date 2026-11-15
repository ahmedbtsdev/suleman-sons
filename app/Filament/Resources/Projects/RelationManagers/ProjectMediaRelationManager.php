<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\ProjectMediaRole;
use App\Filament\Support\ContentTable;
use App\Filament\Support\TranslatableFormData;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Project gallery (6.9 project_media). */
class ProjectMediaRelationManager extends RelationManager
{
    protected static string $relationship = 'gallery';

    protected static ?string $title = 'Gallery';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            ContentTable::mediaSelect('media_asset_id')->required(),
            Select::make('role')->options(ProjectMediaRole::class)->required()->default('gallery'),
            TextInput::make('caption')->maxLength(255),
            TextInput::make('alt_override')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('asset.title')->label('Image'),
                TextColumn::make('role')->badge(),
                TextColumn::make('caption')->limit(40),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()->mutateRecordDataUsing(fn (array $data, $record): array => TranslatableFormData::forLocale($record, $data)), DeleteAction::make()]);
    }
}
