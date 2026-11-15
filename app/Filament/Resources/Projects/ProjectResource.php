<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects;

use App\Enums\ProjectWorkStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\RelationManagers\ProjectMediaRelationManager;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Filament\Support\SeoTab;
use App\Models\Project;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Portfolio projects (6.9). Seeded cards are stock samples and carry a red SAMPLE badge. */
class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Project')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(150)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Project $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->maxLength(150)->alphaDash()->unique(ignoreRecord: true),
                Select::make('project_category_id')->relationship('category', 'key')->required()
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslation('name', 'en')),
                TextInput::make('type_label')->required()->maxLength(80)->label('Type (card spec)'),
                Textarea::make('scope')->rows(2)->label('Scope (card spec, optional)'),
                Textarea::make('summary')->rows(2),
                Toggle::make('is_sample')->label('SAMPLE (stock image, not our project)')
                    ->helperText('Keep on while the card uses stock photography. Turn off only for a real project.'),
                Toggle::make('show_on_home'),
                Toggle::make('is_featured'),
            ]),
            Section::make('Facts (leave empty unless known: never invent)')->columns(3)->collapsed()->schema([
                TextInput::make('city')->maxLength(80),
                TextInput::make('area_locality')->maxLength(120),
                TextInput::make('plot_size_text')->maxLength(60),
                TextInput::make('covered_area_sqft')->numeric(),
                TextInput::make('floors')->numeric()->minValue(1)->maxValue(20),
                Select::make('work_status')->options(ProjectWorkStatus::class),
                DatePicker::make('started_on'),
                DatePicker::make('completed_on'),
            ]),
            Section::make('Cover')->columns(2)->schema([
                ContentTable::mediaSelect('cover_media_asset_id', 'Cover image'),
                TextInput::make('cover_alt_override')->label('Alt text here'),
                Select::make('cover_class')->options(array_combine(Service::MEDIA_CLASSES, Service::MEDIA_CLASSES)),
                Select::make('drawing_key')->options(['facade_drawing' => 'Facade line drawing (no photo)']),
                Select::make('overlay_key')->options(['renovation_overlay' => 'Renovation traced overlay']),
            ]),
            Section::make('Project page (/projects/{slug})')->collapsed()->schema([
                Textarea::make('body')->rows(8)->helperText('HTML allowed: p, strong, em, a, ul, ol, li, h3, h4 (sanitized on output).'),
            ]),
            SeoTab::make(sitemapDefault: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('category.key')->label('Category'),
                TextColumn::make('is_sample')->label('Sample')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'SAMPLE (stock image, not our project)' : 'Real project')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                IconColumn::make('show_on_home')->boolean(),
                ...ContentTable::statusColumns(),
            ])
            ->filters([ContentTable::statusFilter(), TernaryFilter::make('is_sample')])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ProjectMediaRelationManager::class, RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
