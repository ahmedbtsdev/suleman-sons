<?php

declare(strict_types=1);

namespace App\Filament\Resources\Commitments;

use App\Filament\Resources\Commitments\Pages\CreateCommitment;
use App\Filament\Resources\Commitments\Pages\EditCommitment;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\Commitment;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Company commitments (6.11). Always labelled as the company's own words, never as reviews. */
class CommitmentResource extends Resource
{
    protected static ?string $model = Commitment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 11;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->description('These are the company\'s own commitments signed "Suleman Sons", not customer reviews.')->schema([
                TextInput::make('title')->required()->maxLength(120),
                Textarea::make('quote')->required()->rows(3),
                TextInput::make('signature')->required()->maxLength(160)->placeholder('Suleman Sons · Clear communication'),
                Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('quote')->limit(60),
                ...ContentTable::statusColumns(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommitments::route('/'),
            'create' => CreateCommitment::route('/create'),
            'edit' => EditCommitment::route('/{record}/edit'),
        ];
    }
}
