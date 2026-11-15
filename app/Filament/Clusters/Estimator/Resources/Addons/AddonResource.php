<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Addons;

use App\Enums\AddonInputType;
use App\Enums\AddonStep;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\Addons\Pages\ManageAddons;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\Addon;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Building toggles and extras (BACKEND-PLAN 7.2). Prices live on the rate version (add-on rates). */
class AddonResource extends Resource
{
    protected static ?string $model = Addon::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $navigationLabel = 'Add-ons';

    protected static ?string $modelLabel = 'add-on';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('key')->required()->maxLength(40)->alphaDash()->unique(ignoreRecord: true)->disabledOn('edit'),
                TextInput::make('name.en')->label('Name')->required()->maxLength(80),
                Textarea::make('description.en')->label('Description')->rows(2)->columnSpanFull(),
                Select::make('input_type')->options(AddonInputType::class)->required(),
                Select::make('step')->options(AddonStep::class)->required(),
                TextInput::make('unit_label')->maxLength(30)->helperText('e.g. "sq ft", "kW".'),
                TextInput::make('maps_to_extra')->maxLength(80)->helperText('The label written into the enquiry details.'),
                Toggle::make('requires_finishing')
                    ->helperText('On a package without finishing it shows "Not part of {package}: priced separately" and is never added.'),
                Select::make('supersedes')->multiple()
                    ->options(fn (?Addon $record): array => Addon::query()->when($record, fn ($q) => $q->whereKeyNot($record->id))->orderBy('sort')->pluck('key', 'key')->all())
                    ->helperText('Add-ons dropped from pricing when this one is selected (de-duplication).'),
                TextInput::make('sort')->numeric()->minValue(0)->default(0),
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
                TextColumn::make('key')->fontFamily('mono')->size('xs')->searchable(),
                EstimatorForm::translated('name'),
                TextColumn::make('input_type')->badge(),
                TextColumn::make('step')->badge()->color('gray'),
                IconColumn::make('requires_finishing')->boolean(),
                TextColumn::make('supersedes')->badge()->placeholder('–'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                SelectFilter::make('step')->options(AddonStep::class),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (Addon $record): ?string => $record->rates()->exists()
                    ? 'Rate versions price this add-on. Deactivate it instead.'
                    : null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAddons::route('/')];
    }
}
