<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Services\Mail\MailConfigurator;
use App\Settings\MailSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** SMTP settings with "Send test email" (9.2). */
class ManageMailSettings extends BaseSettingsPage
{
    protected static string $settings = MailSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Mail (SMTP)';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return parent::canAccess() && (auth()->user()?->checkPermissionTo('manage_mail_settings') ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Transport')->columns(2)->schema([
                Toggle::make('use_admin_settings')->label('Use these settings instead of .env')->columnSpanFull(),
                Select::make('mailer')->options(['smtp' => 'SMTP', 'log' => 'Log (development)'])->required(),
                TextInput::make('host')->maxLength(191),
                TextInput::make('port')->numeric()->minValue(1)->maxValue(65535),
                Select::make('encryption')->options(['tls' => 'TLS', 'ssl' => 'SSL'])->placeholder('None'),
                TextInput::make('username')->maxLength(191)->autocomplete('off'),
                TextInput::make('password')->password()->revealable()->autocomplete('new-password'),
                TextInput::make('timeout')->numeric()->minValue(1)->maxValue(120)->required(),
            ]),
            Section::make('Sender')->columns(2)->schema([
                TextInput::make('from_address')->email(),
                TextInput::make('from_name'),
                TextInput::make('reply_to')->email(),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label('Send test email')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([
                    TextInput::make('recipient')->email()->required()->default(fn (): ?string => auth()->user()?->email),
                ])
                ->action(function (array $data): void {
                    // Uses the saved settings, sent synchronously so the result is immediate.
                    $error = app(MailConfigurator::class)->sendTest($data['recipient'], app(MailSettings::class));

                    if ($error === null) {
                        Notification::make()->success()->title('Test email sent to '.$data['recipient'])->send();
                    } else {
                        Notification::make()->danger()->title('Test email failed')->body($error)->persistent()->send();
                    }
                }),
        ];
    }
}
