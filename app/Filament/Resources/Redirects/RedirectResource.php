<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Redirect manager (10.4). Slug changes add rows automatically (source "auto"). CSV import/export: ListRedirects (track H). */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'from_path';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('from_path')->label('From path')->required()->maxLength(500)->placeholder('/old-page')
                    ->helperText('Stored normalized: leading slash, no trailing slash, lowercase.')
                    ->rule(fn (?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $hash = hash('sha256', Redirect::normalize((string) $value));
                        if (Redirect::query()->where('from_path_hash', $hash)->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                            $fail('A redirect from this path already exists.');
                        }
                    }),
                TextInput::make('to_url')->label('To (path or full URL)')->required()->maxLength(1000)->placeholder('/new-page')
                    ->rule(fn (Get $get, ?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $problem = Redirect::problem((string) $get('from_path'), (string) $value, $record?->getKey());
                        if ($problem !== null) {
                            $fail($problem);
                        }
                    }),
                Select::make('status_code')->options(array_combine(Redirect::STATUS_CODES, ['301 Moved permanently', '302 Found', '307 Temporary', '308 Permanent', '410 Gone']))->default(301)->required(),
                Select::make('match_type')->options(['exact' => 'Exact path', 'prefix' => 'Path prefix'])->default('exact')->required(),
                Toggle::make('preserve_query')->label('Keep the query string')->default(true),
                Toggle::make('is_active')->label('Active')->default(true),
                TextInput::make('notes')->maxLength(255)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('from_path')->searchable()->limit(50),
                TextColumn::make('to_url')->searchable()->limit(50),
                TextColumn::make('status_code')->label('Code')->badge(),
                TextColumn::make('match_type')->label('Match'),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->since()->sortable(),
                TextColumn::make('source')->badge(),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('source')->options(['manual' => 'Manual', 'auto' => 'Automatic (slug change)', 'import' => 'Import']),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
