<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** FAQs (6.11). They also feed the FAQPage JSON-LD (M11). */
class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'FAQs';

    protected static ?string $recordTitleAttribute = 'number_label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('number_label')->required()->maxLength(5),
                TextInput::make('question')->required()->maxLength(255)->columnSpanFull(),
                RichEditor::make('answer')->required()->toolbarButtons(['bold', 'italic', 'link'])->columnSpanFull(),
                Select::make('group')->options(['home' => 'Home', 'estimator' => 'Estimator', 'general' => 'General'])->required()->default('home'),
                Select::make('column')->options([1 => 'Column 1', 2 => 'Column 2'])->required()->default(1),
                Toggle::make('show_on_home')->default(true),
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
                TextColumn::make('question')->limit(60)->searchable(),
                TextColumn::make('column'),
                IconColumn::make('show_on_home')->boolean(),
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
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
