<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\ProjectPackages;

use App\Enums\PriceMode;
use App\Enums\StageDisplay;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\ProjectPackages\Pages\ManageProjectPackages;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\ConstructionStage;
use App\Models\ProjectPackage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Project types / packages and their stage map (BACKEND-PLAN 7.2, 7.3). */
class ProjectPackageResource extends Resource
{
    protected static ?string $model = ProjectPackage::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?string $navigationLabel = 'Packages';

    protected static ?string $modelLabel = 'package';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Package')->columns(2)->schema([
                TextInput::make('key')->required()->maxLength(40)->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit')
                    ->helperText('Used by the estimator API. Cannot be changed after creation.'),
                TextInput::make('name.en')->label('Name')->required()->maxLength(120),
                TextInput::make('enquiry_type')->required()->maxLength(80)
                    ->helperText('What the enquiry form receives, e.g. Renovation → "Renovation & Remodeling".'),
                TextInput::make('construction_type_label')->maxLength(60)
                    ->helperText('Enquiry "Construction type": Red structure / Grey structure / Complete construction / empty.'),
            ]),
            Section::make('Pricing')->columns(2)->schema([
                Select::make('price_mode')->options(PriceMode::class)->default(PriceMode::Auto->value)->required()
                    ->helperText('"Assessed on site" packages are never auto-priced.'),
                TextInput::make('rate_multiplier')->numeric()->minValue(0)->maxValue(99)->step('0.0001')->default('1.0000')
                    ->helperText('Multiplies every stage cost. The commercial 1.1000 is a PLACEHOLDER: client to verify.'),
                Toggle::make('excludes_foundation')->helperText('Additional Floor: no foundation line.'),
                Select::make('finishing_display')->options(StageDisplay::class)->required(),
                Select::make('grey_display')->options([
                    StageDisplay::Included->value => StageDisplay::Included->getLabel(),
                    StageDisplay::ArrangedSeparately->value => StageDisplay::ArrangedSeparately->getLabel(),
                ])->default(StageDisplay::Included->value)->required(),
                CheckboxList::make('stages')->label('Stages priced')
                    ->relationship('stages', 'key', fn ($query) => $query->orderBy('sort'))
                    ->getOptionLabelFromRecordUsing(fn (ConstructionStage $record): string => (string) $record->getTranslation('name', 'en'))
                    ->columns(2)->columnSpanFull(),
            ]),
            Section::make('Display')->columns(2)->schema([
                TextInput::make('sort')->numeric()->minValue(0)->default(0),
                Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('stages'))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('key')->searchable()->fontFamily('mono')->size('xs'),
                EstimatorForm::translated('name'),
                TextColumn::make('price_mode')->badge(),
                TextColumn::make('rate_multiplier')->label('Multiplier'),
                TextColumn::make('stages_list')->label('Stages')
                    ->state(fn (ProjectPackage $record): string => $record->stages->map(fn ($s) => $s->getTranslation('name', 'en'))->implode(' · ') ?: '–'),
                TextColumn::make('finishing_display')->badge(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (ProjectPackage $record): ?string => $record->key === 'renovation' || in_array($record->key, ['new_house', 'red_structure', 'grey_structure', 'complete_construction', 'commercial_construction', 'additional_floor'], true)
                    ? 'Seeded packages are used by the site; deactivate it instead.'
                    : null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProjectPackages::route('/')];
    }
}
