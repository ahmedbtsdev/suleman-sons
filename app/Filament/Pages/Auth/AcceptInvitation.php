<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Actions\Users\AcceptInvitation as AcceptInvitationAction;
use App\Models\UserInvitation;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;

/**
 * Invitation acceptance (5.4): outside the auth middleware, validates the token,
 * sets the password, verifies the email, logs the user in and hands over to the
 * panel (which forces MFA enrolment because MFA is required).
 *
 * @property-read Schema $form
 */
class AcceptInvitation extends SimplePage
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public bool $valid = false;

    #[Locked]
    public ?string $email = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(string $token): void
    {
        $this->token = $token;
        $invitation = UserInvitation::findByToken($token);
        $this->valid = $invitation !== null && $invitation->isUsable();
        $this->email = $this->valid ? $invitation->email : null;

        $this->form->fill(['email' => $this->email]);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Accept invitation';
    }

    public function getHeading(): string|Htmlable|null
    {
        return $this->valid ? 'Set your password' : 'Invitation not valid';
    }

    public function form(Schema $schema): Schema
    {
        if (! $this->valid) {
            return $schema->components([
                Text::make('This invitation link is invalid, has expired or has already been used. Ask an administrator to send a new one.'),
            ]);
        }

        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('email')->label('Email')->disabled()->dehydrated(false),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->rule(Password::default())
                    ->same('passwordConfirmation')
                    ->autocomplete('new-password'),
                TextInput::make('passwordConfirmation')
                    ->label('Confirm password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->dehydrated(false),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('accept')
                ->footer([
                    Actions::make([
                        Action::make('accept')->label('Set password and sign in')->submit('accept'),
                    ])->fullWidth()->visible(fn (): bool => $this->valid),
                ]),
        ]);
    }

    public function accept(): mixed
    {
        $invitation = UserInvitation::findByToken($this->token);

        if ($invitation === null || ! $invitation->isUsable()) {
            $this->valid = false;

            return null;
        }

        $data = $this->form->getState();
        $user = app(AcceptInvitationAction::class)->handle($invitation, (string) $data['password']);

        Filament::auth()->login($user);
        session()->regenerate();

        return redirect()->to(Filament::getUrl());
    }
}
