<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\RateVersions;

use App\Enums\AddonPricingType;
use App\Enums\RateVersionStatus;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\CreateRateVersion;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\EditRateVersion;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\ListRateVersions;
use App\Filament\Clusters\Estimator\Support\RateMatrix;
use App\Models\Addon;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Models\RateVersion;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Effective-dated rate versions (BACKEND-PLAN 7.6). Only drafts are editable; use Clone to change an
 * active version. Tabs: General · Stage rates (matrix) · Add-on rates · Factors · Material indexing · Notes.
 */
class RateVersionResource extends Resource
{
    protected static ?string $model = RateVersion::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Rate versions';

    protected static ?string $modelLabel = 'rate version';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make('PLACEHOLDER rates: not verified by client')
                ->description('These figures are invented for testing. Prices stay hidden on the public site until the client verifies this version and "Show prices" is on.')
                ->danger()
                ->visible(fn (?RateVersion $record): bool => $record === null || ! $record->is_verified)
                ->columnSpanFull(),
            Callout::make('Read-only')
                ->description('Active and archived versions cannot be edited. Use "Clone" to create an editable draft copy.')
                ->warning()
                ->visible(fn (?RateVersion $record): bool => $record !== null && ! $record->isEditable())
                ->columnSpanFull(),
            Tabs::make('Rate version')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('General')->columns(2)->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('code')->required()->maxLength(30)->unique(ignoreRecord: true)
                        ->helperText('e.g. RV-2026-11'),
                    DatePicker::make('effective_from')->required()->native(false)
                        ->default(now()->addDay())
                        ->helperText('Takes effect on this date (Asia/Karachi). The previous version is end-dated the day before when this one is activated.'),
                    DatePicker::make('effective_to')->disabled()->dehydrated(false)
                        ->helperText('Set automatically when a later version is activated.'),
                    TextInput::make('currency')->default('PKR')->maxLength(3)->required(),
                    Toggle::make('is_placeholder')->label('PLACEHOLDER figures')
                        ->helperText('Shows the red PLACEHOLDER badge in the admin.'),
                    Text::make(fn (?RateVersion $record): string => $record === null
                        ? 'Status: draft (new).'
                        : 'Status: '.$record->status->getLabel()
                            .($record->is_verified ? ' · Verified '.($record->verified_at?->format('Y-m-d') ?? '').' – '.$record->verification_note : ' · Not verified by client')
                            .($record->activated_at ? ' · Activated '.$record->activated_at->format('Y-m-d H:i') : ''))
                        ->columnSpanFull(),
                ]),
                Tab::make('Stage rates')->schema([
                    Text::make('Stages are rows, quality tiers are columns. Every package × auto tier × stage needs a line with 0 < min ≤ max before the version can be activated. The Custom tier is never auto-priced.'),
                    ...RateMatrix::rateComponents(),
                ]),
                Tab::make('Add-on rates')->schema([
                    Repeater::make('addonRates')->relationship()->hiddenLabel()->defaultItems(0)
                        ->columns(4)
                        ->itemLabel(fn (array $state): ?string => Addon::query()->find($state['addon_id'] ?? 0)?->getTranslation('name', 'en'))
                        ->collapsible()
                        ->schema([
                            Select::make('addon_id')->label('Add-on')->required()
                                ->options(fn (): array => Addon::query()->orderBy('sort')->get()->mapWithKeys(fn (Addon $a) => [$a->id => $a->getTranslation('name', 'en').' ('.$a->key.')'])->all())
                                ->searchable(),
                            Select::make('quality_tier_id')->label('Tier')->placeholder('All tiers')
                                ->options(fn (): array => QualityTier::query()->orderBy('sort')->get()->mapWithKeys(fn (QualityTier $t) => [$t->id => $t->getTranslation('name', 'en')])->all()),
                            Select::make('pricing_type')->options(AddonPricingType::class)->required()->default(AddonPricingType::LumpSum->value),
                            Toggle::make('applies_location')->default(true)->inline(false),
                            TextInput::make('rate_min')->numeric()->minValue(0)->step('0.01')
                                ->helperText('Empty = "Assessed on site" (never silently 0).'),
                            TextInput::make('rate_max')->numeric()->minValue(0)->step('0.01')->gte('rate_min'),
                            Select::make('included_in_packages')->multiple()->columnSpan(2)
                                ->options(fn (): array => ProjectPackage::query()->orderBy('sort')->pluck('key', 'key')->all())
                                ->helperText('Packages that already include this add-on (cost 0).'),
                            TextInput::make('notes')->maxLength(255)->columnSpanFull(),
                        ]),
                ]),
                Tab::make('Factors')->columns(3)->schema([
                    KeyValue::make('storey_factors')->keyLabel('Floors')->valueLabel('Factor')->columnSpanFull()
                        ->default(['1' => '1.00', '2' => '1.00', '3' => '1.05', '4' => '1.08'])
                        ->helperText('Missing floor counts use the highest defined key.'),
                    TextInput::make('mumty_factor')->numeric()->default('1.00')->step('0.01')->minValue(0)->maxValue(10)->required(),
                    TextInput::make('contingency_pct')->label('Contingency %')->numeric()->default('5.00')->step('0.01')->minValue(0)->maxValue(100)->required(),
                    TextInput::make('min_spread_pct')->label('Minimum spread %')->numeric()->default('5.00')->step('0.01')->minValue(0)->maxValue(100)->required(),
                    Toggle::make('tax_enabled')->inline(false),
                    TextInput::make('tax_pct')->label('Tax %')->numeric()->default('0')->step('0.01')->minValue(0)->maxValue(100),
                    TextInput::make('tax_label')->maxLength(60),
                    TextInput::make('rounding_step_pkr')->label('Total rounding step (PKR)')->numeric()->integer()->default(50000)->minValue(1)->required(),
                    TextInput::make('per_sqft_rounding')->label('Per sq ft rounding')->numeric()->integer()->default(10)->minValue(1)->required(),
                ]),
                Tab::make('Material indexing')->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('material_indexing_enabled')->live()
                            ->default(false)
                            ->helperText('Off by default, and kept off in production until the client approves indexing. When on, stage costs move with material prices versus the baseline.'),
                        TextInput::make('index_cap')->numeric()->default('0.25')->step('0.01')->minValue(0)->maxValue(1)
                            ->live(onBlur: true)
                            ->helperText('k is clamped to [1 − cap, 1 + cap].'),
                    ]),
                    ...RateMatrix::weightComponents(),
                    // Phase 2 (track I): baseline vs today's prices and the k per stage (replaces the plain baseline text).
                    RateMatrix::indexPreview(),
                ]),
                Tab::make('Notes')->schema([
                    Textarea::make('notes')->rows(6),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('effective_from', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->weight('bold'),
                TextColumn::make('name')->searchable()->limit(40),
                TextColumn::make('status')->badge(),
                TextColumn::make('effective_from')->date(),
                TextColumn::make('effective_to')->date()->placeholder('open'),
                IconColumn::make('is_verified')->label('Verified')->boolean(),
                TextColumn::make('is_placeholder')->label('')
                    ->state(fn (RateVersion $record): ?string => $record->is_placeholder && ! $record->is_verified ? 'PLACEHOLDER' : null)
                    ->badge()->color('danger'),
                TextColumn::make('rate_lines_count')->counts('rateLines')->label('Lines'),
            ])
            ->filters([
                SelectFilter::make('status')->options(RateVersionStatus::class),
            ])
            ->recordActions([
                EditAction::make()->label(fn (RateVersion $record): string => $record->isEditable() ? 'Edit' : 'View'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRateVersions::route('/'),
            'create' => CreateRateVersion::route('/create'),
            'edit' => EditRateVersion::route('/{record}/edit'),
        ];
    }
}
