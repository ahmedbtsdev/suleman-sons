<?php

declare(strict_types=1);

namespace App\Filament\Resources\Services;

use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Support\ContentTable;
use App\Filament\Support\SeoTab;
use App\Models\ConstructionStage;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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
use Illuminate\Support\Str;
use UnitEnum;

/** Services (6.5). Nav/mega/footer links use the service's position (data-service). */
class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Service')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Service $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->maxLength(120)->alphaDash()->unique(ignoreRecord: true),
                TextInput::make('number_label')->required()->maxLength(10),
                TextInput::make('enquiry_type')->required()->maxLength(80)->helperText('Value pre-filled into the enquiry form "Project type".'),
                Textarea::make('short_description')->required()->rows(2)->columnSpanFull(),
                Repeater::make('scope_items')->simple(TextInput::make('item')->required())->reorderable()->defaultItems(0)->columnSpanFull(),
                TextInput::make('enquire_button_label')->placeholder('Enquire about {name}')->helperText('Empty = "Enquire about" + name.'),
                Select::make('stage_ids')->label('Construction stages')->multiple()
                    ->options(fn (): array => DbSchema::hasTable('construction_stages')
                        ? ConstructionStage::query()->orderBy('sort')->get()->mapWithKeys(fn ($s) => [$s->id => $s->getTranslation('name', 'en')])->all()
                        : []),
            ]),
            Section::make('Media')->columns(2)->schema([
                ContentTable::mediaSelect('media_asset_id', 'Panel image'),
                TextInput::make('media_alt_override')->label('Alt text here (override)'),
                Select::make('media_class')->options(array_combine(Service::MEDIA_CLASSES, Service::MEDIA_CLASSES))->label('Image treatment (CSS class)'),
                Select::make('drawing_key')->options(Service::DRAWINGS)->label('Inline drawing (fixed SVG)'),
                ContentTable::mediaSelect('inset_media_asset_id', 'Inset image'),
                TextInput::make('inset_alt_override')->label('Inset alt text'),
            ]),
            Section::make('Service page (future /services/{slug})')->collapsed()->schema([
                Textarea::make('body')->rows(8)->helperText('HTML allowed: p, strong, em, a, ul, ol, li, h3, h4 (sanitized on output).'),
            ]),
            SeoTab::make(sitemapDefault: false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('number_label')->label('#'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('enquiry_type')->toggleable(),
                ...ContentTable::statusColumns(),
            ])
            ->filters([ContentTable::statusFilter()])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
