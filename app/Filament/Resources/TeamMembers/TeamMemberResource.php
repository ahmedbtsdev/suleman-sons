<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\ContentTable;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Actions\EditAction;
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

/** Team members (6.11). None seeded; not shown on the page yet (API only). */
class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 13;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('role_title')->required()->maxLength(120),
                TextInput::make('experience_years')->label('Years of experience')->numeric()->minValue(0)->maxValue(80),
                TextInput::make('phone_e164')->label('Public phone (E.164, e.g. +923001234567)')->rules(['nullable', 'regex:/^\+[1-9]\d{7,14}$/'])
                    ->helperText('Optional. Shown on the team card as Call / WhatsApp buttons and in search engine data. Leave empty to hide.'),
                Toggle::make('phone_is_whatsapp')->label('This number is on WhatsApp')->default(true),
                TextInput::make('sort')->label('Order (1 = featured, e.g. CEO)')->numeric()->default(0),
                Textarea::make('bio')->rows(5)->columnSpanFull(),
                ContentTable::mediaSelect('photo_media_asset_id', 'Photo (portrait, 4:5)'),
                Toggle::make('show_on_site')->helperText('Shown in the "Our team" section on the home page.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('role_title'),
                IconColumn::make('show_on_site')->boolean(),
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
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
