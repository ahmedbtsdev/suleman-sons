<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Users\InviteUser;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label('Invite user')
                ->icon(Heroicon::OutlinedUserPlus)
                ->visible(fn (): bool => auth()->user()?->can('invite_user') ?? false)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(191)->unique('users', 'email'),
                    Select::make('role')->options(fn (): array => UserResource::roleOptions())->required(),
                ])
                ->action(function (array $data): void {
                    app(InviteUser::class)->handle($data['name'], $data['email'], $data['role'], auth()->user());
                    Notification::make()->title('Invitation sent to '.$data['email'])->success()->send();
                }),
        ];
    }
}
