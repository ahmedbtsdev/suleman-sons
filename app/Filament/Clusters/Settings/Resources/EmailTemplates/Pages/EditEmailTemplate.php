<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Resources\EmailTemplates\Pages;

use App\Filament\Clusters\Settings\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\EmailTemplate;
use App\Services\Mail\EmailTemplateDefaults;
use App\Services\Mail\TemplateTester;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/** 9.3: edit copy, "Send test to me" (the current, unsaved copy) and "Reset to default copy". */
class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label('Send test to me')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([
                    TextInput::make('to')->label('Recipient')->email()->required()->default(fn (): ?string => auth()->user()?->email),
                ])
                ->action(function (array $data): void {
                    [$subject, $body] = $this->currentCopy();
                    $error = app(TemplateTester::class)->send($this->record()->key, $subject, $body, (string) $data['to']);

                    if ($error === null) {
                        Notification::make()->success()->title('Test email sent to '.$data['to'])->send();
                    } else {
                        Notification::make()->danger()->title('The test email failed')->body($error)->persistent()->send();
                    }
                }),
            Action::make('resetDefault')
                ->label('Reset to default copy')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Replaces the subject and body in the form with the original copy. Nothing is saved until you press Save.')
                ->visible(fn (): bool => EmailTemplateDefaults::get($this->record()->key) !== null)
                ->action(function (): void {
                    $default = EmailTemplateDefaults::get($this->record()->key);
                    $l = EmailTemplateResource::locale();
                    $this->data['subject'][$l] = $default['subject'] ?? '';
                    $this->data['body'][$l] = $default['body'] ?? '';
                }),
        ];
    }

    /** @return array{0: string, 1: string} */
    public function currentCopy(): array
    {
        $l = EmailTemplateResource::locale();

        return [(string) ($this->data['subject'][$l] ?? ''), (string) ($this->data['body'][$l] ?? '')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();
        if (! (auth()->user()?->can('toggle', EmailTemplate::class) ?? false)) {
            unset($data['is_active']);
        }

        return $data;
    }

    private function record(): EmailTemplate
    {
        /** @var EmailTemplate $record */
        $record = $this->getRecord();

        return $record;
    }
}
