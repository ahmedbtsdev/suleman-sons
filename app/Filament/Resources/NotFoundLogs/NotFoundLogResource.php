<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotFoundLogs;

use App\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * 10.4 NotFoundLogResource: the public 404s, most hits first. "Create redirect" (pre-filled from),
 * "Ignore" / "Un-ignore" and bulk ignore. Rows are written only by the 404 logger (no create form).
 */
class NotFoundLogResource extends Resource
{
    protected static ?string $model = NotFoundLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = '404 log';

    protected static ?string $modelLabel = '404 entry';

    protected static ?string $pluralModelLabel = '404 log';

    protected static ?string $recordTitleAttribute = 'path';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('hits', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('redirect'))
            ->columns([
                TextColumn::make('path')->searchable()->limit(70)->tooltip(fn (NotFoundLog $record): string => $record->path)->copyable(),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_seen_at')->label('Last seen')->since()->sortable(),
                TextColumn::make('first_seen_at')->label('First seen')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_referrer')->label('Last referrer')->limit(40)->placeholder('–')->toggleable(),
                TextColumn::make('last_user_agent')->label('Last user agent')->limit(40)->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('redirect.to_url')->label('Redirects to')->placeholder('–')->limit(40),
                TextColumn::make('is_ignored')->label('State')->badge()
                    ->state(fn (NotFoundLog $record): string => $record->is_ignored ? 'Ignored' : ($record->redirect_id !== null ? 'Redirected' : 'Open'))
                    ->color(fn (string $state): string => match ($state) {
                        'Ignored' => 'gray',
                        'Redirected' => 'success',
                        default => 'warning',
                    }),
            ])
            ->filters([
                TernaryFilter::make('is_ignored')->label('Ignored')->default(false),
                TernaryFilter::make('redirect_id')->label('Has redirect')->nullable(),
            ])
            ->recordActions([
                self::createRedirectAction(),
                Action::make('ignore')
                    ->label('Ignore')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('gray')
                    ->visible(fn (NotFoundLog $record): bool => ! $record->is_ignored)
                    ->authorize(fn (NotFoundLog $record): bool => self::user()?->can('update', $record) ?? false)
                    ->action(fn (NotFoundLog $record) => $record->update(['is_ignored' => true])),
                Action::make('unignore')
                    ->label('Un-ignore')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (NotFoundLog $record): bool => $record->is_ignored)
                    ->authorize(fn (NotFoundLog $record): bool => self::user()?->can('update', $record) ?? false)
                    ->action(fn (NotFoundLog $record) => $record->update(['is_ignored' => false])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ignoreSelected')
                        ->label('Ignore selected')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->authorize(fn (): bool => self::user()?->can('update', new NotFoundLog) ?? false)
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => NotFoundLog::query()->whereKey($records->modelKeys())->update(['is_ignored' => true])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** "Create redirect": from = the logged path (fixed), to = chosen target; validated like the redirect form. */
    public static function createRedirectAction(): Action
    {
        return Action::make('createRedirect')
            ->label('Create redirect')
            ->icon(Heroicon::OutlinedArrowUturnRight)
            ->visible(fn (NotFoundLog $record): bool => $record->redirect_id === null)
            ->authorize(fn (): bool => (self::user()?->can('create', Redirect::class) ?? false))
            ->fillForm(fn (NotFoundLog $record): array => ['from_path' => $record->path, 'status_code' => 301])
            ->schema(fn (NotFoundLog $record): array => [
                TextInput::make('from_path')->label('From path')->disabled()->dehydrated(false),
                TextInput::make('to_url')->label('To (path or full URL)')->required()->maxLength(1000)->placeholder('/new-page')
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (Redirect::query()->where('from_path_hash', hash('sha256', Redirect::normalize($record->path)))->exists()) {
                            $fail('A redirect from this path already exists.');

                            return;
                        }
                        $problem = Redirect::problem($record->path, (string) $value);
                        if ($problem !== null) {
                            $fail($problem);
                        }
                    }),
                Select::make('status_code')->options(array_combine(Redirect::STATUS_CODES, ['301 Moved permanently', '302 Found', '307 Temporary', '308 Permanent', '410 Gone']))->required(),
            ])
            ->action(function (NotFoundLog $record, array $data): void {
                $redirect = Redirect::query()->create([
                    'from_path' => $record->path,
                    'to_url' => (string) $data['to_url'],
                    'status_code' => (int) $data['status_code'],
                    'match_type' => 'exact',
                    'source' => 'manual',
                    'notes' => 'Created from the 404 log',
                    'created_by' => Auth::id(),
                ]);
                $record->update(['redirect_id' => $redirect->getKey()]);

                Notification::make()->success()->title('Redirect created')
                    ->body($redirect->from_path.' → '.$redirect->to_url)
                    ->actions([Action::make('open')->label('Open redirects')->url(RedirectResource::getUrl('index'))])
                    ->send();
            });
    }

    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotFoundLogs::route('/'),
        ];
    }
}
