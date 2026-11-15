<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssistantQuestions;

use App\Filament\Resources\AssistantQuestions\Pages\CreateAssistantQuestion;
use App\Filament\Resources\AssistantQuestions\Pages\EditAssistantQuestion;
use App\Filament\Resources\AssistantQuestions\Pages\ListAssistantQuestions;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\AssistantQuestion;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Table;
use UnitEnum;

/** Project assistant questions (6.11): scripted, English + Roman Urdu, never an LLM. */
class AssistantQuestionResource extends Resource
{
    protected static ?string $model = AssistantQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 14;

    protected static ?string $recordTitleAttribute = 'key';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('key')->required()->alphaDash()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('label')->required()->maxLength(60),
                Textarea::make('question_en')->label('Question (English)')->required()->rows(2),
                Textarea::make('question_ru')->label('Question (Roman Urdu)')->rows(2),
                Repeater::make('chips')->schema([
                    TextInput::make('en')->required(),
                    TextInput::make('ru')->label('Roman Urdu (optional)'),
                ])->columns(2)->reorderable()->defaultItems(0)->columnSpanFull(),
                Toggle::make('is_optional'),
                Toggle::make('is_active'),
                Select::make('input_mode')->options(['chips_text' => 'Chips + text', 'dimensions' => 'Dimensions'])->required(),
                Textarea::make('skip_rule')->label('Skip rule (read-only in v1)')
                    ->formatStateUsing(fn ($state): string => $state === null ? '' : (string) json_encode($state, JSON_UNESCAPED_UNICODE))
                    ->helperText('v1 supports skip_if_answer_in only (see 6.11).')->disabled()->dehydrated(false)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('key'),
                TextColumn::make('question_en')->limit(60),
                IconColumn::make('is_optional')->boolean(),
                IconColumn::make('is_active')->boolean(),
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
            'index' => ListAssistantQuestions::route('/'),
            'create' => CreateAssistantQuestion::route('/create'),
            'edit' => EditAssistantQuestion::route('/{record}/edit'),
        ];
    }
}
