<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Actions\Users\InviteUser;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Policies\UserPolicy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Staff accounts (5.1–5.4). Users are invited, never created with a password by an admin. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('email')->email()->required()->maxLength(191)->unique(ignoreRecord: true),
                TextInput::make('phone')->tel()->maxLength(20),
                Select::make('role')
                    ->label('Role')
                    ->options(fn (): array => self::roleOptions())
                    ->required()
                    ->afterStateHydrated(fn (Select $component, ?User $record) => $component->state($record?->roles->first()?->name))
                    ->disabled(fn (?User $record): bool => $record !== null && ! (auth()->user()?->can('demote', [User::class, $record]) ?? false))
                    ->dehydrated(fn (?User $record): bool => $record === null || (auth()->user()?->can('demote', [User::class, $record]) ?? false)),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Inactive users cannot sign in, and their sessions are ended.')
                    ->disabled(fn (?User $record): bool => $record !== null && UserPolicy::isLastSuperAdmin($record)),
                Toggle::make('accepts_leads')->label('Receives lead assignments'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->label('Role')->badge()
                    ->formatStateUsing(fn (string $state): string => UserRole::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state): string => UserRole::tryFrom($state)?->getColor() ?? 'gray'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (User $record): string => $record->password === null ? 'Invited' : 'Active account')
                    ->color(fn (string $state): string => $state === 'Invited' ? 'warning' : 'success'),
                IconColumn::make('app_authentication_secret')->label('MFA')->boolean()
                    ->state(fn (User $record): bool => filled($record->app_authentication_secret) || $record->has_email_authentication),
                TextColumn::make('last_login_at')->label('Last login')->dateTime()->sortable()->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('role')->relationship('roles', 'name')->label('Role'),
                TernaryFilter::make('is_active')->label('Active'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resendInvitation')
                    ->label('Resend invitation')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->visible(fn (User $record): bool => $record->password === null && (auth()->user()?->can('invite_user') ?? false))
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->update(['is_active' => true]);
                        app(InviteUser::class)->resend($record, auth()->user());

                        Notification::make()->title('Invitation sent again')->success()->send();
                    }),
                Action::make('revokeInvitation')
                    ->label('Revoke invitation')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (User $record): bool => $record->password === null && $record->invitations()->pending()->exists() && (auth()->user()?->can('invite_user') ?? false))
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->invitations()->pending()->delete();
                        $record->update(['is_active' => false]);
                        Notification::make()->title('Invitation revoked')->success()->send();
                    }),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        $user = auth()->user();
        $roles = $user instanceof User ? UserPolicy::assignableRoles($user) : [];

        return collect($roles)->mapWithKeys(fn (string $r): array => [$r => UserRole::from($r)->getLabel()])->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
