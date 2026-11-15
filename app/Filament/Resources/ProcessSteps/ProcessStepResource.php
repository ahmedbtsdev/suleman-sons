<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessSteps;

use App\Filament\Resources\ProcessSteps\Pages\CreateProcessStep;
use App\Filament\Resources\ProcessSteps\Pages\EditProcessStep;
use App\Filament\Resources\ProcessSteps\Pages\ListProcessSteps;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\ConstructionStage;
use App\Models\ProcessStep;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

/** Process steps (6.8), with a soft lint for durations/promises. */
class ProcessStepResource extends Resource
{
    protected static ?string $model = ProcessStep::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'number_label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('number_label')->required()->maxLength(5),
                TextInput::make('name')->required()->maxLength(120),
                Textarea::make('text')->required()->rows(2)->columnSpanFull()->live(onBlur: true)
                    ->helperText(fn ($state): ?string => ProcessStep::lint(is_string($state) ? $state : null)),
                Select::make('construction_stage_id')->label('Construction stage')
                    ->options(fn (): array => DbSchema::hasTable('construction_stages')
                        ? ConstructionStage::query()->orderBy('sort')->get()->mapWithKeys(fn ($s) => [$s->id => $s->getTranslation('name', 'en')])->all()
                        : []),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('number_label')->label('#'),
                TextColumn::make('name'),
                TextColumn::make('text')->limit(60),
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
            'index' => ListProcessSteps::route('/'),
            'create' => CreateProcessStep::route('/create'),
            'edit' => EditProcessStep::route('/{record}/edit'),
        ];
    }
}
